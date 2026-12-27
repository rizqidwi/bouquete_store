<?php
declare(strict_types=1);

namespace App\Middlewares;

use App\Core\AppUrl;
use App\Core\Request;
use App\Core\Response;
use App\Services\InstallService;

final class InstallGuardMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (InstallService::isInstalled()) {
            $target = AppUrl::isAdminHost($request)
                ? (AppUrl::adminBaseUrl($request) ?: '/')
                : (AppUrl::baseUrl() . '/');
            Response::redirect($target);
            return false;
        }
        return $next($request);
    }
}
