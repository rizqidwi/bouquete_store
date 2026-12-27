<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class CustomGroupModel extends Model
{
    protected string $table = 'custom_groups';

    public function allWithItems(bool $onlyActive = false): array
    {
        $sql = $onlyActive
            ? 'SELECT * FROM custom_groups WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
            : 'SELECT * FROM custom_groups ORDER BY sort_order ASC, id ASC';
        $groups = $this->fetchAll($sql);

        foreach ($groups as &$g) {
            $itemSql = $onlyActive
                ? 'SELECT * FROM custom_items WHERE group_id = :gid AND in_stock = 1 ORDER BY sort_order ASC, id ASC'
                : 'SELECT * FROM custom_items WHERE group_id = :gid ORDER BY sort_order ASC, id ASC';
            $items = $this->fetchAll($itemSql, ['gid' => $g['id']]);
            foreach ($items as &$it) {
                if ($it['pricing_mode'] === 'BY_SIZE') {
                    $prices = $this->fetchAll(
                        'SELECT size_item_code, price FROM custom_item_size_prices WHERE custom_item_id = :cid',
                        ['cid' => $it['id']]
                    );
                    $it['price_by_size'] = array_column($prices, 'price', 'size_item_code');
                }
            }
            $g['items'] = $items;
        }
        return $groups;
    }
}
