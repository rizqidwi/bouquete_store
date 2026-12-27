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
