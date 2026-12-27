<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const IDLE_TIMEOUT_SECONDS = 7200; // 2 hours

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $appConfig = require dirname(__DIR__, 2) . '/config/app.php';
            $localSessDir = dirname(__DIR__, 2) . '/storage/sessions';
            if (!is_dir($localSessDir)) {
                @mkdir($localSessDir, 0770, true);
            }
            if (is_dir($localSessDir)) {
                session_save_path($localSessDir);
            }

            $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.cookie_httponly', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_name($appConfig['session']['name'] ?? 'bouquetstore_sess');
            session_start();
        }
    }

    public static function check(): bool
    {
        self::startSession();
        if (!isset($_SESSION['admin_user']) || !is_array($_SESSION['admin_user'])) {
            return false;
        }
        $lastActive = (int)($_SESSION['admin_last_activity'] ?? 0);
        if ($lastActive > 0 && (time() - $lastActive) > self::IDLE_TIMEOUT_SECONDS) {
            self::logout();
            return false;
        }
        $expectedUa = (string)($_SESSION['admin_ua_hash'] ?? '');
        $currentUa = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'cli'));
        if ($expectedUa !== '' && !hash_equals($expectedUa, $currentUa)) {
            self::logout();
            return false;
        }
        $_SESSION['admin_last_activity'] = time();
        return true;
    }

    public static function user(): ?array
    {
        return self::check() ? ($_SESSION['admin_user'] ?? null) : null;
    }

    public static function login(array $user): void
    {
        self::startSession();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['admin_user'] = [
            'id'        => $user['id'] ?? null,
            'username'  => $user['username'] ?? '',
            'full_name' => $user['full_name'] ?? '',
            'role'      => $user['role'] ?? 'Owner / Admin',
        ];
        $_SESSION['admin_last_activity'] = time();
        $_SESSION['admin_ua_hash'] = hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'cli'));
    }

    public static function logout(): void
    {
        self::startSession();
        unset($_SESSION['admin_user'], $_SESSION['admin_last_activity'], $_SESSION['admin_ua_hash']);
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function requireAdmin(Request $request): bool
    {
        if (self::check()) {
            return true;
        }
        if (str_starts_with($request->path(), '/api/')) {
            Response::json(['ok' => false, 'message' => 'Unauthorized'], 401);
            return false;
        }
        Response::redirect(AppUrl::adminBaseUrl($request) . '/login');
        return false;
    }
}
