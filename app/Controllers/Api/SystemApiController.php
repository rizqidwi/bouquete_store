<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\SchemaMigrator;
use App\Services\SystemControlService;

final class SystemApiController extends Controller
{
    public function overview(Request $request): void
    {
        $this->json([
            'ok'   => true,
            'data' => SystemControlService::getOverview(),
        ]);
    }

    public function checkUpdate(Request $request): void
    {
        $res = SystemControlService::checkGithubUpdate();
        $this->json($res, $res['ok'] ? 200 : 502);
    }

    public function applyUpdate(Request $request): void
    {
        $user = Auth::user();
        $actor = (string)($user['username'] ?? 'admin');
        $pdo = Database::pdo();

        $res = SystemControlService::applyGithubUpdate($pdo, $actor);
        $this->json($res, $res['ok'] ? 200 : 500);
    }

    public function toggleMaintenance(Request $request): void
    {
        $enable = (bool)$request->input('enabled', false);
        $message = (string)$request->input('message', '');
        $user = Auth::user();
        $actor = (string)($user['username'] ?? 'admin');

        $state = SystemControlService::setMaintenanceMode($enable, $message, $actor);
        $this->json([
            'ok'          => true,
            'message'     => $state['enabled']
                ? 'Mode Pemeliharaan diaktifkan (Storefront menampilkan halaman perawatan).'
                : 'Mode Pemeliharaan dinonaktifkan (Storefront kembali normal).',
            'maintenance' => $state,
        ]);
    }

    public function runMigrations(Request $request): void
    {
        $pdo = Database::pdo();
        $added = SchemaMigrator::ensureUpToDate($pdo, true);
        $this->json([
            'ok'      => true,
            'added'   => $added,
            'message' => empty($added)
                ? 'Skema database sudah sinkron (tidak ada kolom baru).'
                : 'Skema database diperbarui (' . count($added) . ' perubahan diterapkan).',
        ]);
    }

    public function clearCache(Request $request): void
    {
        $res = SystemControlService::clearRuntimeCaches();
        $this->json([
            'ok'      => true,
            'result'  => $res,
            'message' => sprintf(
                'Pembersihan selesai: %d file rate-limit & %d sesi lama dihapus%s.',
                $res['ratelimit_removed'],
                $res['sessions_removed'],
                $res['opcache_reset'] ? ', OPcache di-reset' : ''
            ),
        ]);
    }
}
