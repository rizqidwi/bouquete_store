<?php
declare(strict_types=1);

use App\Controllers\Admin\AccountingController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\BotsController;
use App\Controllers\Admin\CrmController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\DpController;
use App\Controllers\Admin\MasterController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\SetupController;
use App\Controllers\Admin\StockController;
use App\Controllers\Admin\SystemController;
use App\Controllers\Api\BootstrapApiController;
use App\Controllers\Api\BotsApiController;
use App\Controllers\Api\CartApiController;
use App\Controllers\Api\CrmApiController;
use App\Controllers\Api\OrderApiController;
use App\Controllers\Api\ProductApiController;
use App\Controllers\Api\StateSyncApiController;
use App\Controllers\Api\StockApiController;
use App\Controllers\Api\SystemApiController;
use App\Controllers\InstallController;
use App\Controllers\StorefrontController;
use App\Core\AppUrl;
use App\Core\Request;
use App\Core\Router;
use App\Middlewares\AdminAuthMiddleware;
use App\Middlewares\CsrfMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\InstallGuardMiddleware;
use App\Middlewares\PayloadGuardMiddleware;
use App\Middlewares\RateLimitMiddleware;
use App\Middlewares\SecurityHeadersMiddleware;

return static function (Router $router, ?Request $request = null): void {
    // Global security middlewares applied to every request
    $router->use(SecurityHeadersMiddleware::class);
    $router->use(PayloadGuardMiddleware::class);
    $router->use([RateLimitMiddleware::class, 'web_global', 120, 60]);

    // First-Time Setup Wizard (Auto-locked once storage/installed.lock exists)
    $router->group('/install', [
        InstallGuardMiddleware::class,
        [RateLimitMiddleware::class, 'installer', 30, 60],
        CsrfMiddleware::class,
    ], static function (Router $r): void {
        $r->get('/', [InstallController::class, 'index']);
        $r->post('/step-1', [InstallController::class, 'checkServices']);
        $r->post('/step-2', [InstallController::class, 'setupDatabase']);
        $r->post('/step-3', [InstallController::class, 'saveStore']);
        $r->post('/step-4', [InstallController::class, 'createAdmin']);
    });

    // Public Storefront Routes & Public API (blocked on dedicated admin DNS when admin_host is configured)
    if (AppUrl::allowsStorefrontRoutes($request)) {
        $router->get('/', [StorefrontController::class, 'index']);
        $router->get('/custom-bouquet', [StorefrontController::class, 'customBouquet']);
        $router->get('/checkout', [StorefrontController::class, 'checkout']);

        $router->group('/api/v1', [[RateLimitMiddleware::class, 'api_public', 60, 60]], static function (Router $r): void {
            $r->get('/bootstrap', [BootstrapApiController::class, 'index']);
            $r->post('/cart', [CartApiController::class, 'sync'], [CsrfMiddleware::class]);
            $r->post('/vouchers/validate', [CrmApiController::class, 'validateVoucher'], [
                [RateLimitMiddleware::class, 'api_voucher', 20, 60],
            ]);
            $r->post('/orders', [OrderApiController::class, 'store'], [
                [RateLimitMiddleware::class, 'api_orders_create', 10, 60],
                CsrfMiddleware::class,
            ]);
        });
    }

    // Admin Routes & Admin API (uses separate DNS admin_host if configured, or custom admin_path e.g. /portal-admin)
    if (AppUrl::allowsAdminRoutes($request)) {
        $adminPrefix = AppUrl::adminPrefix($request);

        $router->get($adminPrefix . '/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
        $router->post($adminPrefix . '/login', [AuthController::class, 'login'], [
            GuestMiddleware::class,
            [RateLimitMiddleware::class, 'auth_login', 5, 60],
            CsrfMiddleware::class,
        ]);
        $router->get($adminPrefix . '/logout', [AuthController::class, 'logout'], [AdminAuthMiddleware::class]);

        $router->group($adminPrefix, [
            AdminAuthMiddleware::class,
            [RateLimitMiddleware::class, 'admin_area', 90, 60],
            CsrfMiddleware::class,
        ], static function (Router $r): void {
            $r->get('/', [DashboardController::class, 'index']);
            $r->get('/orders', [OrderController::class, 'index']);
            $r->get('/stock', [StockController::class, 'index']);
            $r->get('/master', [MasterController::class, 'index']);
            $r->get('/accounting', [AccountingController::class, 'index']);
            $r->get('/crm', [CrmController::class, 'index']);
            $r->get('/setup', [SetupController::class, 'show']);
            $r->get('/dp', [DpController::class, 'index']);
            $r->get('/bots', [BotsController::class, 'index']);
            $r->get('/system', [SystemController::class, 'index']);
        });

        $router->group('/api/v1', [
            AdminAuthMiddleware::class,
            [RateLimitMiddleware::class, 'api_admin', 90, 60],
            CsrfMiddleware::class,
        ], static function (Router $r): void {
            $r->post('/admin/sync', [StateSyncApiController::class, 'sync']);
            $r->post('/products/upload-image', [ProductApiController::class, 'uploadImage']);
            $r->get('/orders', [OrderApiController::class, 'index']);
            $r->post('/orders/{code}/verify-dp', [OrderApiController::class, 'verifyDp']);
            $r->post('/orders/{code}/cancel', [OrderApiController::class, 'cancel']);

            $r->get('/stock', [StockApiController::class, 'index']);
            $r->post('/stock', [StockApiController::class, 'store']);
            $r->post('/stock/{id}/adjust', [StockApiController::class, 'adjust']);

            $r->get('/customers', [CrmApiController::class, 'customers']);
            $r->get('/vouchers', [CrmApiController::class, 'vouchers']);
            $r->post('/vouchers', [CrmApiController::class, 'storeVoucher']);

            $r->get('/bots', [BotsApiController::class, 'index']);
            $r->post('/bots', [BotsApiController::class, 'store']);
            $r->post('/bots/check-all', [BotsApiController::class, 'checkAll']);
            $r->post('/bots/discover-chats', [BotsApiController::class, 'discoverChats']);
            $r->post('/bots/{id}/check', [BotsApiController::class, 'checkHealth']);
            $r->post('/bots/{id}/run', [BotsApiController::class, 'runNow']);
            $r->post('/bots/{id}/delete', [BotsApiController::class, 'destroy']);

            $r->get('/system/overview', [SystemApiController::class, 'overview']);
            $r->post('/system/check-update', [SystemApiController::class, 'checkUpdate']);
            $r->post('/system/apply-update', [SystemApiController::class, 'applyUpdate']);
            $r->post('/system/maintenance', [SystemApiController::class, 'toggleMaintenance']);
            $r->post('/system/migrate', [SystemApiController::class, 'runMigrations']);
            $r->post('/system/clear-cache', [SystemApiController::class, 'clearCache']);
        });
    }
};
