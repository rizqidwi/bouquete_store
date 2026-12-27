<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Models\InventoryModel;

final class StockApiController extends Controller
{
    public function index(Request $request): void
    {
        $type = $request->query('type');
        $search = $request->query('q');
        $page = (int)$request->query('page', 1);
        $perPage = (int)$request->query('per_page', 10);

        $model = new InventoryModel();
        $this->json([
            'ok'        => true,
            'items'     => $model->allItems($type ? (string)$type : null, $search ? (string)$search : null, $page, $perPage),
            'movements' => $model->recentMovements(1, 10),
        ]);
    }

    public function store(Request $request): void
    {
        $sku = trim((string)$request->input('sku', ''));
        $name = trim((string)$request->input('name', ''));
        if ($sku === '' || $name === '') {
            $this->json(['ok' => false, 'message' => 'SKU dan nama barang/bahan wajib diisi.'], 422);
            return;
        }

        $model = new InventoryModel();
        $id = $model->createItem($request->all());
        $this->json(['ok' => true, 'id' => $id], 201);
    }

    public function adjust(Request $request): void
    {
        $id = (int)$request->param('id', 0);
        $delta = (int)$request->input('delta', 0);
        $reason = trim((string)$request->input('reason', 'Penyesuaian Manual'));
        $ref = trim((string)$request->input('ref_code', 'MANUAL'));

        $updated = (new InventoryModel())->adjustStock($id, $delta, $reason, $ref);
        if ($updated === null) {
            $this->json(['ok' => false, 'message' => 'Item stok tidak ditemukan.'], 404);
            return;
        }
        $this->json(['ok' => true, 'item' => $updated]);
    }
}
