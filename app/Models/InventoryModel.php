<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class InventoryModel extends Model
{
    protected string $table = 'inventory_items';

    public function allItems(?string $type = null, ?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $where = ['1=1'];
        $params = [];
        if ($type === 'BAHAN' || $type === 'BARANG') {
            $where[] = 'item_type = :type';
            $params['type'] = $type;
        } elseif ($type === 'LOW') {
            $where[] = 'stock <= min_stock';
        }
        if ($search !== null && trim($search) !== '') {
            $where[] = "(name LIKE :q1 ESCAPE '\\' OR sku LIKE :q2 ESCAPE '\\')";
            $like = $this->escapeLike($search);
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        $w = implode(' AND ', $where);
        return $this->paginate(
            "SELECT * FROM inventory_items WHERE {$w} ORDER BY id DESC",
            "SELECT COUNT(*) AS total FROM inventory_items WHERE {$w}",
            $params,
            $page,
            $perPage
        );
    }

    public function recentMovements(int $page = 1, int $perPage = 10): array
    {
        return $this->paginate(
            'SELECT m.*, i.name AS item_name, i.sku, i.unit
             FROM inventory_movements m
             JOIN inventory_items i ON i.id = m.inventory_item_id
             ORDER BY m.id DESC',
            'SELECT COUNT(*) AS total FROM inventory_movements',
            [],
            $page,
            $perPage
        );
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM inventory_items WHERE id = :id', ['id' => $id]);
    }

    public function findByLink(string $linkedType, string $groupCode, string $itemCode): ?array
    {
        if ($linkedType === 'CUSTOM_ITEM') {
            return $this->fetchOne(
                'SELECT * FROM inventory_items WHERE linked_type = :lt AND linked_group_code = :gc AND linked_item_code = :ic LIMIT 1',
                ['lt' => $linkedType, 'gc' => $groupCode, 'ic' => $itemCode]
            );
        }
        if ($linkedType === 'CATALOG_PRODUCT') {
            return $this->fetchOne(
                'SELECT * FROM inventory_items WHERE linked_type = :lt AND linked_item_code = :ic LIMIT 1',
                ['lt' => $linkedType, 'ic' => $itemCode]
            );
        }
        return null;
    }

    public function createItem(array $data): int
    {
        $this->execute(
            'INSERT INTO inventory_items (sku, name, item_type, unit, stock, min_stock, unit_cost, linked_type, linked_group_code, linked_item_code)
             VALUES (:sku, :name, :item_type, :unit, :stock, :min_stock, :unit_cost, :linked_type, :linked_group_code, :linked_item_code)',
            [
                'sku'               => strtoupper(trim((string)$data['sku'])),
                'name'              => trim((string)$data['name']),
                'item_type'         => $data['item_type'] ?? 'BAHAN',
                'unit'              => $data['unit'] ?? 'pcs',
                'stock'             => max(0, (int)($data['stock'] ?? 0)),
                'min_stock'         => max(0, (int)($data['min_stock'] ?? 5)),
                'unit_cost'         => max(0, (float)($data['unit_cost'] ?? 0)),
                'linked_type'       => $data['linked_type'] ?? 'NONE',
                'linked_group_code' => !empty($data['linked_group_code']) ? (string)$data['linked_group_code'] : null,
                'linked_item_code'  => !empty($data['linked_item_code']) ? (string)$data['linked_item_code'] : null,
            ]
        );
        return (int)$this->db->lastInsertId();
    }

    public function adjustStock(int $id, int $delta, string $reason, string $refCode = 'MANUAL'): ?array
    {
        $item = $this->findById($id);
        if (!$item) {
            return null;
        }
        $nextStock = max(0, (int)$item['stock'] + $delta);
        $this->execute('UPDATE inventory_items SET stock = :stock WHERE id = :id', [
            'stock' => $nextStock,
            'id'    => $id,
        ]);

        $this->execute(
            'INSERT INTO inventory_movements (inventory_item_id, delta, balance_after, reason, ref_code)
             VALUES (:item_id, :delta, :balance_after, :reason, :ref_code)',
            [
                'item_id'       => $id,
                'delta'         => $delta,
                'balance_after' => $nextStock,
                'reason'        => $reason,
                'ref_code'      => $refCode,
            ]
        );

        // Sync in_stock on custom_items when linked
        if ($item['linked_type'] === 'CUSTOM_ITEM' && !empty($item['linked_item_code'])) {
            $this->execute(
                'UPDATE custom_items SET in_stock = :in_stock WHERE code = :code',
                ['in_stock' => $nextStock > 0 ? 1 : 0, 'code' => $item['linked_item_code']]
            );
        }

        $item['stock'] = $nextStock;
        return $item;
    }

    public function getNegativeMovementsByRef(string $refCode): array
    {
        return $this->fetchAll(
            'SELECT inventory_item_id, SUM(ABS(delta)) AS qty
             FROM inventory_movements
             WHERE ref_code = :ref AND delta < 0
             GROUP BY inventory_item_id',
            ['ref' => $refCode]
        );
    }
}
