<?php
declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): mixed
    {
        $method = $request->method();
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $token = (string)($request->input('_csrf') ?: $request->header('x-csrf-token'));
        if (!Auth::verifyCsrf($token)) {
            if (str_starts_with($request->path(), '/api/')) {
                Response::json(['ok' => false, 'message' => 'CSRF token tidak valid atau kedaluwarsa.'], 403);
            } else {
                Response::html('<h1>403 Forbidden</h1><p>CSRF token tidak valid. Muat ulang halaman dan coba lagi.</p>', 403);
            }
            return false;
        }

        return $next($request);
    }
}
