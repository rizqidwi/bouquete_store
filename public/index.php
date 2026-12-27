<?php
declare(strict_types=1);

use App\Core\AppUrl;
use App\Core\Auth;
use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Services\InstallService;
use App\Services\SchemaMigrator;
use App\Services\SystemControlService;

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Autoloader.php';
Autoloader::register($rootDir);

$appConfig = require $rootDir . '/config/app.php';
date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Jakarta');

if (empty($appConfig['debug'])) {
    ini_set('display_errors', '0');
}

Auth::startSession();

$dbConfig = require $rootDir . '/config/database.php';

$request = new Request();
$router = new Router();
$registerRoutes = require $rootDir . '/routes/web.php';
$registerRoutes($router, $request);

$path = $request->path();
$isInstallRoute = $path === '/install' || str_starts_with($path, '/install/');

try {
    if ($isInstallRoute) {
        $router->dispatch($request);
        return;
    }

    $pdo = Database::connect($dbConfig);
    if (!InstallService::isDatabaseReady($pdo)) {
        if (!InstallService::isInstalled() && !str_starts_with($path, '/api/')) {
            Response::redirect(AppUrl::baseUrl() . '/install');
            return;
        }
        throw new RuntimeException('Database tabel belum lengkap.');
    }
    SchemaMigrator::ensureUpToDate($pdo);

    $isStorefrontPage = !AppUrl::isAdminHost($request) && in_array($path, ['/', '/custom-bouquet', '/checkout'], true);
    $isStorefrontApi = $path === '/api/v1/bootstrap'
        || $path === '/api/v1/cart'
        || $path === '/api/v1/vouchers/validate'
        || ($path === '/api/v1/orders' && $request->method() === 'POST');

    if (($isStorefrontPage || $isStorefrontApi) && SystemControlService::isMaintenanceActive()) {
        $maint = SystemControlService::getMaintenanceState();
        if ($isStorefrontApi) {
            Response::json(['ok' => false, 'maintenance' => true, 'message' => $maint['message']], 503);
        } else {
            $safeMsg = htmlspecialchars((string)$maint['message'], ENT_QUOTES, 'UTF-8');
            Response::html(
                '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
                . '<title>Pemeliharaan Sistem</title></head>'
                . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#FAF7F2;font-family:sans-serif;color:#211915;padding:24px;">'
                . '<div style="max-width:460px;background:#FFFDFB;border:1px solid #e7e5e4;border-radius:20px;padding:32px;text-align:center;box-shadow:0 10px 25px rgba(0,0,0,0.06);">'
                . '<div style="font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#B05063;">Pemeliharaan Sistem</div>'
                . '<h1 style="margin:10px 0 12px;font-size:22px;">Toko Sedang Dalam Perawatan</h1>'
                . '<p style="margin:0;font-size:14px;line-height:1.6;color:#57534e;">' . $safeMsg . '</p>'
                . '</div></body></html>',
                503
            );
        }
        return;
    }

    $router->dispatch($request);
} catch (Throwable $e) {
    $isApi = str_starts_with($path, '/api/');
    if (!InstallService::isInstalled() && !$isApi && !$isInstallRoute) {
        Response::redirect(AppUrl::baseUrl() . '/install');
        return;
    }

    $status = 503;
    $msg = !empty($appConfig['debug']) ? $e->getMessage() : 'Service Unavailable';
    if ($isApi) {
        Response::json(['ok' => false, 'message' => $msg], $status);
    } else {
        Response::html(
            '<h1>503 Service Unavailable</h1><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>',
            $status
        );
    }
}
