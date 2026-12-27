<?php
declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;

final class PayloadGuardMiddleware implements MiddlewareInterface
{
    private int $maxBytes;

    public function __construct(int $maxBytes = 1048576)
    {
        $this->maxBytes = $maxBytes;
    }

    public function handle(Request $request, callable $next): mixed
    {
        if ($request->contentLength() > $this->maxBytes) {
            if (str_starts_with($request->path(), '/api/')) {
                Response::json(['ok' => false, 'message' => 'Payload melebihi batas ukuran maksimum.'], 413);
            } else {
                Response::html('<h1>413 Payload Too Large</h1>', 413);
            }
            return false;
        }

        if ($request->isJsonMalformed()) {
            Response::json(['ok' => false, 'message' => 'Format JSON tidak valid.'], 400);
            return false;
        }

        return $next($request);
    }
}
