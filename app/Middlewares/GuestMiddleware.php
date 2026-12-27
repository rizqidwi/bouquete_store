<?php
declare(strict_types=1);

namespace App\Middlewares;

use App\Core\AppUrl;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class GuestMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        if (Auth::check()) {
            Response::redirect(AppUrl::adminBaseUrl($request) ?: '/');
            return false;
        }
        return $next($request);
    }
}
