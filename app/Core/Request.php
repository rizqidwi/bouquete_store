<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private const MAX_JSON_BYTES = 1048576; // 1 MB

    private string $method;
    private string $path;
    private array $query;
    private array $body;
    private array $headers;
    private array $params = [];
    private string $ip;
    private int $contentLength = 0;
    private bool $jsonMalformed = false;

    public function __construct(
        ?string $method = null,
        ?string $uri = null,
        ?array $query = null,
        ?array $body = null,
        ?array $headers = null,
        ?string $ip = null
    ) {
        $this->method = strtoupper($method ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $rawUri = $uri ?? ($_SERVER['REQUEST_URI'] ?? '/');
        $parsedPath = parse_url($rawUri, PHP_URL_PATH) ?: '/';

        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $appRootDir = rtrim((string)preg_replace('#/public$#', '', $scriptDir), '/');
        if ($scriptDir !== '/' && $scriptDir !== '.' && ($parsedPath === $scriptDir || str_starts_with($parsedPath, $scriptDir . '/'))) {
            $parsedPath = substr($parsedPath, strlen($scriptDir)) ?: '/';
        } elseif ($appRootDir !== '' && $appRootDir !== '.' && ($parsedPath === $appRootDir || str_starts_with($parsedPath, $appRootDir . '/'))) {
            $parsedPath = substr($parsedPath, strlen($appRootDir)) ?: '/';
        }

        $this->path = '/' . trim($parsedPath, '/');
        if ($this->path !== '/' && str_ends_with($this->path, '/')) {
            $this->path = rtrim($this->path, '/');
        }

        $this->headers = $headers ?? $this->extractHeaders();
        $this->ip = $ip ?? (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $this->contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);

        $this->query = $query ?? $_GET;
        if ($body !== null) {
            $this->body = $body;
        } else {
            $contentType = $this->header('content-type', '');
            if (str_contains(strtolower($contentType), 'application/json')) {
                $raw = (string)file_get_contents('php://input', false, null, 0, self::MAX_JSON_BYTES + 1);
                $this->contentLength = max($this->contentLength, strlen($raw));
                if ($raw !== '' && strlen($raw) <= self::MAX_JSON_BYTES) {
                    $decoded = json_decode($raw, true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                        $this->jsonMalformed = true;
                        $this->body = [];
                    } else {
                        $this->body = $decoded;
                    }
                } else {
                    $this->body = [];
                }
            } else {
                $this->body = $_POST;
            }
        }
    }

    private function extractHeaders(): array
    {
        $out = [];
        foreach ($_SERVER as $k => $v) {
            if (str_starts_with($k, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($k, 5)));
                $out[$name] = (string)$v;
            } elseif ($k === 'CONTENT_TYPE') {
                $out['content-type'] = (string)$v;
            }
        }
        return $out;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path === '' ? '/' : $this->path;
    }

    public function ip(): string
    {
        return $this->ip;
    }

    public function header(string $name, string $default = ''): string
    {
        $key = strtolower($name);
        return $this->headers[$key] ?? $default;
    }

    public function contentLength(): int
    {
        return $this->contentLength;
    }

    public function isJsonMalformed(): bool
    {
        return $this->jsonMalformed;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $key, mixed $default = null): mixed
    {
        return $this->params[$key] ?? $default;
    }
}
