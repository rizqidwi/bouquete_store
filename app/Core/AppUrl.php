<?php
declare(strict_types=1);

namespace App\Core;

final class AppUrl
{
    public static function config(): array
    {
        return require dirname(__DIR__, 2) . '/config/app.php';
    }

    public static function scheme(): string
    {
        $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
        return $https ? 'https' : 'http';
    }

    /**
     * Normalized base path (e.g. '/BouquetStore' under XAMPP htdocs, '' under VirtualHost root).
     */
    public static function baseUrl(): string
    {
        $cfg = self::config();
        $configured = trim((string)($cfg['base_url'] ?? 'auto'));
        if ($configured !== '' && strtolower($configured) !== 'auto') {
            $norm = '/' . trim($configured, '/');
            return $norm === '/' ? '' : $norm;
        }

        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptName === '' || !str_contains($scriptName, '/')) {
            return '';
        }

        $dir = str_replace('\\', '/', dirname($scriptName));
        $dir = preg_replace('#/public$#', '', $dir) ?? $dir;
        $dir = rtrim($dir, '/');

        return ($dir === '' || $dir === '.') ? '' : $dir;
    }

    public static function adminHost(): string
    {
        $cfg = self::config();
        $raw = strtolower(trim((string)($cfg['admin_host'] ?? '')));
        if ($raw === '') {
            return '';
        }
        return explode(':', $raw)[0];
    }

    public static function currentHost(?Request $req = null): string
    {
        $raw = $req !== null
            ? $req->header('host', (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''))
            : (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
        $raw = strtolower(trim($raw));
        if ($raw === '') {
            return '';
        }
        return explode(':', $raw)[0];
    }

    public static function isAdminHost(?Request $req = null): bool
    {
        $adminHost = self::adminHost();
        if ($adminHost === '') {
            return false;
        }
        return self::currentHost($req) === $adminHost;
    }

    public static function allowsAdminRoutes(?Request $req = null): bool
    {
        $adminHost = self::adminHost();
        return $adminHost === '' || self::isAdminHost($req);
    }

    public static function allowsStorefrontRoutes(?Request $req = null): bool
    {
        return !self::isAdminHost($req);
    }

    /**
     * Route prefix for admin routes inside Router ('' when accessed via dedicated admin DNS,
     * otherwise configured admin_path like '/portal-admin').
     */
    public static function adminPrefix(?Request $req = null): string
    {
        if (self::isAdminHost($req)) {
            return '';
        }
        $cfg = self::config();
        $raw = '/' . trim((string)($cfg['admin_path'] ?? '/portal-admin'), '/');
        return $raw === '/' ? '/portal-admin' : $raw;
    }

    /**
     * Internal router path for an admin route (e.g. '/portal-admin/orders' or '/orders' on admin DNS).
     */
    public static function adminPath(string $subPath = '', ?Request $req = null): string
    {
        $prefix = self::adminPrefix($req);
        $cleanSub = '/' . trim($subPath, '/');
        if ($cleanSub === '/') {
            return $prefix === '' ? '/' : $prefix;
        }
        return ($prefix === '' ? '' : $prefix) . $cleanSub;
    }

    /**
     * Full path prefix for HTML links & redirects to admin (e.g. '/BouquetStore/portal-admin' or '').
     */
    public static function adminBaseUrl(?Request $req = null): string
    {
        $base = self::baseUrl();
        $prefix = self::adminPrefix($req);
        return $base . $prefix;
    }

    /**
     * URL pointing to the public storefront (safe across both single-host and split-DNS setups).
     */
    public static function storefrontUrl(?Request $req = null): string
    {
        $cfg = self::config();
        $custom = trim((string)($cfg['storefront_url'] ?? ''));
        if ($custom !== '') {
            return rtrim($custom, '/') . '/';
        }
        if (self::isAdminHost($req)) {
            return self::scheme() . '://localhost/BouquetStore/';
        }
        $base = self::baseUrl();
        return ($base === '' ? '' : $base) . '/';
    }

    /**
     * Full URL for redirecting from installer to admin panel (supports dedicated admin DNS).
     */
    public static function adminExternalUrl(string $subPath = '', ?Request $req = null): string
    {
        $adminHost = self::adminHost();
        if ($adminHost !== '') {
            $cleanSub = '/' . trim($subPath, '/');
            $hostWithPort = trim((string)($req ? $req->header('host', '') : ($_SERVER['HTTP_HOST'] ?? '')));
            $portPart = '';
            if (str_contains($hostWithPort, ':')) {
                $port = explode(':', $hostWithPort)[1] ?? '';
                if ($port !== '' && $port !== '80' && $port !== '443') {
                    $portPart = ':' . $port;
                }
            }
            return self::scheme() . '://' . $adminHost . $portPart . $cleanSub;
        }
        return self::baseUrl() . self::adminPath($subPath, $req);
    }
}
