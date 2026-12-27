<?php
declare(strict_types=1);

namespace App\Middlewares;

use App\Core\Request;
use App\Core\Response;

final class RateLimitMiddleware implements MiddlewareInterface
{
    private string $bucket;
    private int $maxRequests;
    private int $windowSeconds;
    private string $storageDir;

    public function __construct(string $bucket = 'general', int $maxRequests = 60, int $windowSeconds = 60, ?string $storageDir = null)
    {
        $this->bucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $bucket) ?: 'general';
        $this->maxRequests = max(1, $maxRequests);
        $this->windowSeconds = max(1, $windowSeconds);
        $this->storageDir = $storageDir ?? (dirname(__DIR__, 2) . '/storage/ratelimit');
    }

    public function handle(Request $request, callable $next): mixed
    {
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0770, true);
        }

        $ip = $request->ip();
        $key = hash('sha256', $this->bucket . '|' . $ip);
        $file = $this->storageDir . '/' . $key . '.json';
        $now = time();

        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            return $next($request);
        }

        $allowed = true;
        $remaining = $this->maxRequests;
        $retryAfter = 0;

        if (flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            $data = $raw ? json_decode($raw, true) : null;
            if (!is_array($data) || ($data['reset_at'] ?? 0) <= $now) {
                $data = ['count' => 0, 'reset_at' => $now + $this->windowSeconds];
            }

            $data['count'] = (int)$data['count'] + 1;
            if ($data['count'] > $this->maxRequests) {
                $allowed = false;
                $remaining = 0;
                $retryAfter = max(1, (int)$data['reset_at'] - $now);
            } else {
                $remaining = max(0, $this->maxRequests - $data['count']);
            }

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);

        if (!headers_sent()) {
            header('X-RateLimit-Limit: ' . $this->maxRequests);
            header('X-RateLimit-Remaining: ' . $remaining);
        }

        if (!$allowed) {
            if (!headers_sent()) {
                header('Retry-After: ' . $retryAfter);
            }
            if (str_starts_with($request->path(), '/api/')) {
                Response::json([
                    'ok'          => false,
                    'message'     => "Terlalu banyak permintaan. Coba lagi dalam {$retryAfter} detik.",
                    'retry_after' => $retryAfter,
                ], 429);
            } else {
                Response::html("<h1>429 Too Many Requests</h1><p>Coba lagi dalam {$retryAfter} detik.</p>", 429);
            }
            return false;
        }

        return $next($request);
    }
}
