<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use Throwable;

final class SystemControlService
{
    public static function maintenanceFlagPath(): string
    {
        return dirname(__DIR__, 2) . '/storage/maintenance.flag';
    }

    public static function getMaintenanceState(): array
    {
        $path = self::maintenanceFlagPath();
        if (!is_file($path)) {
            return [
                'enabled'    => false,
                'message'    => 'Toko sedang dalam pemeliharaan sistem sementara. Silakan kembali beberapa saat lagi.',
                'enabled_at' => null,
                'enabled_by' => null,
            ];
        }
        $raw = json_decode((string)@file_get_contents($path), true);
        return [
            'enabled'    => true,
            'message'    => (string)($raw['message'] ?? 'Toko sedang dalam pemeliharaan sistem sementara. Silakan kembali beberapa saat lagi.'),
            'enabled_at' => $raw['enabled_at'] ?? null,
            'enabled_by' => $raw['enabled_by'] ?? null,
        ];
    }

    public static function isMaintenanceActive(): bool
    {
        return is_file(self::maintenanceFlagPath());
    }

    public static function setMaintenanceMode(bool $enable, string $message, string $actor): array
    {
        $path = self::maintenanceFlagPath();
        if (!$enable) {
            if (is_file($path)) {
                @unlink($path);
            }
            return self::getMaintenanceState();
        }

        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $cleanMsg = mb_substr(trim($message), 0, 500) ?: 'Toko sedang dalam pemeliharaan sistem sementara. Silakan kembali beberapa saat lagi.';
        file_put_contents($path, json_encode([
            'enabled_at' => date('Y-m-d H:i:s'),
            'enabled_by' => $actor,
            'message'    => $cleanMsg,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::getMaintenanceState();
    }

    public static function getLocalGitInfo(): array
    {
        $rootDir = dirname(__DIR__, 2);
        $envCommit = trim((string)(getenv('APP_GIT_COMMIT') ?: ''));
        $branch = '';
        $commit = $envCommit;

        $headFile = $rootDir . '/.git/HEAD';
        if (is_file($headFile)) {
            $headContent = trim((string)@file_get_contents($headFile));
            if (str_starts_with($headContent, 'ref: ')) {
                $refRel = trim(substr($headContent, 5));
                $parts = explode('/', $refRel);
                $branch = end($parts) ?: '';
                $refPath = $rootDir . '/.git/' . $refRel;
                if (is_file($refPath)) {
                    $commit = trim((string)@file_get_contents($refPath));
                } else {
                    // Support packed refs (common after fresh git clone / git gc)
                    $packedPath = $rootDir . '/.git/packed-refs';
                    if (is_file($packedPath)) {
                        foreach (@file($packedPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                            if (str_starts_with($line, '#') || str_starts_with($line, '^')) {
                                continue;
                            }
                            $cols = preg_split('/\s+/', trim($line));
                            if (count($cols) >= 2 && $cols[1] === $refRel) {
                                $commit = $cols[0];
                                break;
                            }
                        }
                    }
                }
            } elseif (preg_match('/^[0-9a-f]{7,40}$/i', $headContent)) {
                $commit = $headContent;
            }
        }

        $baseCommit = $commit;
        $buildFile = $rootDir . '/storage/app_build.json';
        if (is_file($buildFile)) {
            $buildData = json_decode((string)@file_get_contents($buildFile), true);
            $versionCfg = require $rootDir . '/config/version.php';
            if (is_array($buildData) && !empty($buildData['commit_full'])) {
                $sameImageBase = (string)($buildData['applied_from_commit'] ?? '') === $baseCommit;
                $sameVersion = (string)($buildData['version'] ?? '') === (string)($versionCfg['version'] ?? '');
                if ($sameImageBase && $sameVersion) {
                    $commit = (string)$buildData['commit_full'];
                }
            }
        }

        return [
            'branch'       => $branch !== '' ? $branch : (string)((require $rootDir . '/config/version.php')['github_branch'] ?? 'main'),
            'commit_full'  => $commit,
            'commit_short' => $commit !== '' ? substr($commit, 0, 7) : '',
            'base_commit'  => $baseCommit,
            'has_git_dir'  => is_dir($rootDir . '/.git'),
        ];
    }

    public static function getOverview(): array
    {
        $rootDir = dirname(__DIR__, 2);
        $versionCfg = require $rootDir . '/config/version.php';
        $appCfg = require $rootDir . '/config/app.php';
        $dbCfg = require $rootDir . '/config/database.php';

        $git = self::getLocalGitInfo();
        $maintenance = self::getMaintenanceState();

        // App Server metrics
        $diskFree = @disk_free_space($rootDir);
        $diskTotal = @disk_total_space($rootDir);
        $opcacheEnabled = function_exists('opcache_get_status');
        $opcacheStatus = $opcacheEnabled ? @opcache_get_status(false) : false;

        $requiredExts = ['pdo', 'pdo_mysql', 'curl', 'mbstring', 'gd', 'json', 'zlib'];
        $extensions = [];
        foreach ($requiredExts as $ext) {
            $extensions[$ext] = extension_loaded($ext);
        }

        $permissions = [
            'storage'         => is_writable($rootDir . '/storage'),
            'public_uploads'  => is_writable($rootDir . '/public/uploads'),
            'config_database' => is_writable($rootDir . '/config/database.php'),
        ];

        // Storage counts
        $sessFiles = glob($rootDir . '/storage/sessions/sess_*') ?: [];
        $rlFiles = glob($rootDir . '/storage/ratelimit/*.json') ?: [];
        $proofFiles = glob($rootDir . '/public/uploads/proofs/*') ?: [];
        $proofCount = count(array_filter($proofFiles, static fn($f) => basename($f) !== '.gitkeep'));

        // Database metrics
        $dbInfo = [
            'connected'   => false,
            'driver'      => (string)($dbCfg['driver'] ?? 'mysql'),
            'host'        => (string)($dbCfg['host'] ?? ''),
            'database'    => (string)($dbCfg['database'] ?? ''),
            'version'     => '-',
            'latency_ms'  => null,
            'tables'      => 0,
            'size_mb'     => 0.0,
            'uptime_sec'  => null,
            'uptime_text' => '-',
            'error'       => null,
        ];

        try {
            $t0 = microtime(true);
            $pdo = Database::pdo();
            $ver = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
            $latency = round((microtime(true) - $t0) * 1000, 2);

            $dbInfo['connected'] = true;
            $dbInfo['version'] = $ver;
            $dbInfo['latency_ms'] = $latency;

            if ($dbInfo['driver'] !== 'sqlite') {
                $tblStats = $pdo->query(
                    'SELECT COUNT(*) AS cnt, COALESCE(SUM(data_length + index_length), 0) AS bytes
                     FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
                )->fetch();
                $dbInfo['tables'] = (int)($tblStats['cnt'] ?? 0);
                $dbInfo['size_mb'] = round(((float)($tblStats['bytes'] ?? 0)) / 1048576, 2);

                $uptimeRow = $pdo->query("SHOW GLOBAL STATUS LIKE 'Uptime'")->fetch();
                if ($uptimeRow && isset($uptimeRow['Value'])) {
                    $sec = (int)$uptimeRow['Value'];
                    $dbInfo['uptime_sec'] = $sec;
                    $dbInfo['uptime_text'] = self::formatDuration($sec);
                }
            }
        } catch (Throwable $e) {
            $dbInfo['error'] = $e->getMessage();
        }

        // Telegram Worker Summary
        $workerInfo = [
            'total_bots'  => 0,
            'active_bots' => 0,
            'healthy_bots'=> 0,
            'last_check'  => null,
        ];
        try {
            $pdo = Database::pdo();
            $rows = $pdo->query('SELECT is_active, last_status, last_health_at FROM telegram_bots')->fetchAll();
            $workerInfo['total_bots'] = count($rows);
            foreach ($rows as $r) {
                if ((int)$r['is_active'] === 1) {
                    $workerInfo['active_bots']++;
                    if (($r['last_status'] ?? '') === 'OK') {
                        $workerInfo['healthy_bots']++;
                    }
                }
                if (!empty($r['last_health_at']) && ($workerInfo['last_check'] === null || $r['last_health_at'] > $workerInfo['last_check'])) {
                    $workerInfo['last_check'] = $r['last_health_at'];
                }
            }
        } catch (Throwable) {
            // Ignore if telegram_bots not ready
        }

        return [
            'app' => [
                'name'         => (string)($appCfg['name'] ?? 'BouquetStore'),
                'version'      => (string)($versionCfg['version'] ?? '1.0.0'),
                'release_date' => (string)($versionCfg['release_date'] ?? ''),
                'env'          => (string)($appCfg['env'] ?? 'production'),
                'debug'        => !empty($appCfg['debug']),
                'timezone'     => (string)($appCfg['timezone'] ?? 'Asia/Jakarta'),
                'server_time'  => date('Y-m-d H:i:s T'),
                'github_repo'  => (string)($versionCfg['github_repo'] ?? ''),
                'github_branch'=> (string)($versionCfg['github_branch'] ?? 'main'),
                'git'          => $git,
                'can_self_update' => is_writable($rootDir . '/app') && is_writable($rootDir . '/config/version.php'),
                'maintenance'  => $maintenance,
            ],
            'server' => [
                'hostname'        => gethostname() ?: '-',
                'os'              => php_uname('s') . ' ' . php_uname('r') . ' (' . php_uname('m') . ')',
                'php_version'     => PHP_VERSION,
                'php_sapi'        => PHP_SAPI,
                'web_server'      => (string)($_SERVER['SERVER_SOFTWARE'] ?? PHP_SAPI),
                'memory_usage_mb' => round(memory_get_usage(true) / 1048576, 2),
                'memory_limit'    => (string)ini_get('memory_limit'),
                'upload_max'      => (string)ini_get('upload_max_filesize'),
                'post_max'        => (string)ini_get('post_max_size'),
                'disk_free_gb'    => $diskFree !== false ? round($diskFree / 1073741824, 2) : null,
                'disk_total_gb'   => $diskTotal !== false ? round($diskTotal / 1073741824, 2) : null,
                'opcache'         => [
                    'enabled'        => is_array($opcacheStatus) && !empty($opcacheStatus['opcache_enabled']),
                    'cached_scripts' => is_array($opcacheStatus) ? (int)($opcacheStatus['opcache_statistics']['num_cached_scripts'] ?? 0) : 0,
                    'hit_rate'       => is_array($opcacheStatus) ? round((float)($opcacheStatus['opcache_statistics']['opcache_hit_rate'] ?? 0), 2) : 0.0,
                ],
                'extensions'      => $extensions,
                'permissions'     => $permissions,
                'storage_counts'  => [
                    'sessions'   => count($sessFiles),
                    'ratelimits' => count($rlFiles),
                    'proofs'     => $proofCount,
                ],
            ],
            'database' => $dbInfo,
            'worker'   => $workerInfo,
        ];
    }

    public static function checkGithubUpdate(): array
    {
        $versionCfg = require dirname(__DIR__, 2) . '/config/version.php';
        $repo = trim((string)($versionCfg['github_repo'] ?? ''));
        $branch = trim((string)($versionCfg['github_branch'] ?? 'main'));
        $git = self::getLocalGitInfo();

        if ($repo === '' || !str_contains($repo, '/')) {
            return ['ok' => false, 'message' => 'Konfigurasi github_repo tidak valid.'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'message' => 'Ekstensi PHP cURL tidak tersedia.'];
        }

        $url = 'https://api.github.com/repos/' . $repo . '/commits/' . rawurlencode($branch);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/vnd.github+json',
                'User-Agent: BouquetStore-App/' . ($versionCfg['version'] ?? '1.0.0'),
            ],
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'message' => 'Gagal menghubungi GitHub API: ' . ($curlErr ?: 'Connection failed')];
        }
        $data = json_decode($raw, true);
        if ($httpCode !== 200 || !is_array($data) || empty($data['sha'])) {
            $errMsg = is_array($data) && !empty($data['message']) ? (string)$data['message'] : "HTTP {$httpCode}";
            return ['ok' => false, 'message' => 'GitHub API mengembalikan error: ' . $errMsg];
        }

        $remoteSha = (string)$data['sha'];
        $remoteShort = substr($remoteSha, 0, 7);
        $commitMsg = trim(strtok((string)($data['commit']['message'] ?? ''), "\n") ?: '');
        $commitDate = (string)($data['commit']['committer']['date'] ?? '');
        $localFull = $git['commit_full'];
        $localVersion = (string)($versionCfg['version'] ?? '1.0.0');

        // Also fetch remote config/version.php to compare semantic version string
        $remoteVersion = self::fetchRemoteAppVersion($repo, $branch, $localVersion);
        $versionOutdated = $remoteVersion !== '' && version_compare($remoteVersion, $localVersion, '>');
        $commitMatches = $localFull !== '' && str_starts_with($remoteSha, $localFull);
        $upToDate = !$versionOutdated && $commitMatches;

        if ($localFull === '') {
            $summaryMsg = $versionOutdated
                ? "Tersedia versi baru v{$remoteVersion} di GitHub (saat ini: v{$localVersion}, commit {$remoteShort})."
                : "Versi lokal v{$localVersion} • Commit terbaru di GitHub ({$branch}): {$remoteShort} — {$commitMsg}";
        } elseif ($upToDate) {
            $summaryMsg = "Aplikasi sudah menggunakan versi terbaru (v{$localVersion} • #{$remoteShort}).";
        } else {
            $summaryMsg = $versionOutdated
                ? "Tersedia versi baru v{$remoteVersion} (#{$remoteShort}) di GitHub (saat ini: v{$localVersion} • #{$git['commit_short']})."
                : "Tersedia commit pembaruan #{$remoteShort} di GitHub (saat ini: #{$git['commit_short']}).";
        }

        return [
            'ok'               => true,
            'repo'             => $repo,
            'branch'           => $branch,
            'local_version'    => $localVersion,
            'remote_version'   => $remoteVersion ?: $localVersion,
            'version_outdated' => $versionOutdated,
            'local_commit'     => $git['commit_short'] ?: 'Tidak terdeteksi',
            'remote_commit'    => $remoteShort,
            'remote_sha'       => $remoteSha,
            'commit_msg'       => $commitMsg,
            'commit_date'      => $commitDate,
            'html_url'         => (string)($data['html_url'] ?? ''),
            'up_to_date'       => $upToDate,
            'has_local_sha'    => $localFull !== '',
            'can_self_update'  => is_writable(dirname(__DIR__, 2) . '/app') && is_writable(dirname(__DIR__, 2) . '/config/version.php'),
            'message'          => $summaryMsg,
        ];
    }

    public static function applyGithubUpdate(PDO $pdo, string $actor): array
    {
        $rootDir = dirname(__DIR__, 2);
        if (!is_writable($rootDir . '/app') || !is_writable($rootDir . '/config/version.php')) {
            return [
                'ok'      => false,
                'message' => 'Folder aplikasi (app/ & config/version.php) belum memiliki izin tulis untuk update otomatis. Rebuild container dengan image terbaru untuk mengaktifkan izin ini.',
            ];
        }
        if (!class_exists(\PharData::class)) {
            return ['ok' => false, 'message' => 'Ekstensi PHP Phar tidak tersedia untuk mengekstrak arsip update.'];
        }

        $lockPath = $rootDir . '/storage/updater.lock';
        $lockFp = @fopen($lockPath, 'c');
        if ($lockFp === false || !flock($lockFp, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockFp)) {
                fclose($lockFp);
            }
            return ['ok' => false, 'message' => 'Proses update lain sedang berjalan. Tunggu beberapa saat.'];
        }

        $tmpBase = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'bq_upd_' . bin2hex(random_bytes(4));
        $tarGzPath = $tmpBase . '.tar.gz';
        $tarPath = $tmpBase . '.tar';
        $extractDir = $tmpBase . '_ext';

        try {
            $check = self::checkGithubUpdate();
            if (!$check['ok']) {
                return $check;
            }
            if (!empty($check['up_to_date'])) {
                return ['ok' => true, 'already_up_to_date' => true, 'message' => $check['message']];
            }

            $repo = (string)$check['repo'];
            $branch = (string)$check['branch'];
            $tarUrl = 'https://api.github.com/repos/' . $repo . '/tarball/' . rawurlencode($branch);

            $fh = @fopen($tarGzPath, 'wb');
            if ($fh === false) {
                throw new \RuntimeException('Tidak dapat membuat file sementara untuk unduhan update.');
            }
            $ch = curl_init($tarUrl);
            curl_setopt_array($ch, [
                CURLOPT_FILE           => $fh,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 60,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/vnd.github+json',
                    'User-Agent: BouquetStore-App/' . ($check['local_version'] ?? '1.0.0'),
                ],
            ]);
            $ok = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);
            fclose($fh);

            if ($ok === false || $httpCode !== 200 || !is_file($tarGzPath) || filesize($tarGzPath) < 20480) {
                throw new \RuntimeException('Gagal mengunduh arsip update dari GitHub' . ($curlErr !== '' ? ": {$curlErr}" : " (HTTP {$httpCode})."));
            }

            @mkdir($extractDir, 0775, true);
            $phar = new \PharData($tarGzPath);
            $phar->decompress(); // creates $tarPath
            $tar = new \PharData($tarPath);
            $tar->extractTo($extractDir, null, true);

            // GitHub tarball wraps files in a single top-level directory <owner>-<repo>-<sha>
            $srcRoot = null;
            foreach (scandir($extractDir) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $candidate = $extractDir . DIRECTORY_SEPARATOR . $entry;
                if (is_dir($candidate) && is_file($candidate . '/app/Core/Router.php') && is_file($candidate . '/config/version.php')) {
                    $srcRoot = $candidate;
                    break;
                }
            }
            if ($srcRoot === null) {
                throw new \RuntimeException('Struktur arsip update dari GitHub tidak valid.');
            }

            // Copy only application code directories & files (preserve config/database.php, config/app.php, storage/, public/uploads/, .env, .git/)
            foreach (['app', 'routes', 'database', 'public/assets', 'docs'] as $relDir) {
                $src = $srcRoot . '/' . $relDir;
                if (is_dir($src)) {
                    self::copyDirectoryRecursive($src, $rootDir . '/' . $relDir);
                }
            }
            foreach (['public/index.php', 'public/.htaccess', 'config/version.php', '.htaccess'] as $relFile) {
                $srcFile = $srcRoot . '/' . $relFile;
                if (is_file($srcFile)) {
                    $destFile = $rootDir . '/' . $relFile;
                    $destParent = dirname($destFile);
                    if (!is_dir($destParent)) {
                        @mkdir($destParent, 0775, true);
                    }
                    if (!@copy($srcFile, $destFile)) {
                        throw new \RuntimeException("Gagal menyalin file {$relFile}.");
                    }
                }
            }

            $newVersionCfg = require $rootDir . '/config/version.php';
            $newVersion = (string)($newVersionCfg['version'] ?? $check['remote_version'] ?? '1.0.0');
            $gitBefore = self::getLocalGitInfo();

            file_put_contents($rootDir . '/storage/app_build.json', json_encode([
                'version'             => $newVersion,
                'commit_full'         => (string)$check['remote_sha'],
                'commit_short'        => (string)$check['remote_commit'],
                'applied_from_commit' => (string)($gitBefore['base_commit'] ?? ''),
                'updated_at'          => date('Y-m-d H:i:s'),
                'updated_by'          => $actor,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            $addedMigrations = SchemaMigrator::ensureUpToDate($pdo, true);
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            $migInfo = empty($addedMigrations)
                ? 'skema DB sudah sinkron'
                : count($addedMigrations) . ' perubahan skema DB diterapkan';

            return [
                'ok'               => true,
                'version'          => $newVersion,
                'commit_short'     => (string)$check['remote_commit'],
                'added_migrations' => $addedMigrations,
                'message'          => "Aplikasi berhasil diperbarui ke v{$newVersion} (#{$check['remote_commit']}, {$migInfo}).",
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Update gagal: ' . $e->getMessage()];
        } finally {
            @unlink($tarGzPath);
            @unlink($tarPath);
            if (is_dir($extractDir)) {
                self::removeDirectoryRecursive($extractDir);
            }
            flock($lockFp, LOCK_UN);
            fclose($lockFp);
        }
    }

    private static function copyDirectoryRecursive(string $srcDir, string $dstDir): void
    {
        if (!is_dir($dstDir) && !@mkdir($dstDir, 0775, true) && !is_dir($dstDir)) {
            throw new \RuntimeException("Gagal membuat direktori {$dstDir}.");
        }
        $items = scandir($srcDir);
        if ($items === false) {
            return;
        }
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $srcPath = $srcDir . DIRECTORY_SEPARATOR . $item;
            $dstPath = $dstDir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($srcPath)) {
                self::copyDirectoryRecursive($srcPath, $dstPath);
            } else {
                if (!@copy($srcPath, $dstPath)) {
                    throw new \RuntimeException("Gagal menyalin file ke {$dstPath}.");
                }
            }
        }
    }

    private static function removeDirectoryRecursive(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                self::removeDirectoryRecursive($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    private static function fetchRemoteAppVersion(string $repo, string $branch, string $uaVersion): string
    {
        $rawUrl = 'https://raw.githubusercontent.com/' . $repo . '/' . rawurlencode($branch) . '/config/version.php';
        $ch = curl_init($rawUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => ['User-Agent: BouquetStore-App/' . $uaVersion],
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && is_string($raw) && preg_match("/'version'\s*=>\s*'([^']+)'/", $raw, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    public static function clearRuntimeCaches(): array
    {
        $rootDir = dirname(__DIR__, 2);
        $rlRemoved = 0;
        foreach (glob($rootDir . '/storage/ratelimit/*.json') ?: [] as $f) {
            if (@unlink($f)) {
                $rlRemoved++;
            }
        }

        $currentSessId = session_id();
        $sessRemoved = 0;
        $cutoff = time() - 14400; // 4 hours
        foreach (glob($rootDir . '/storage/sessions/sess_*') ?: [] as $f) {
            if ($currentSessId !== '' && basename($f) === 'sess_' . $currentSessId) {
                continue;
            }
            $mtime = @filemtime($f);
            if ($mtime !== false && $mtime < $cutoff && @unlink($f)) {
                $sessRemoved++;
            }
        }

        $opcacheReset = false;
        if (function_exists('opcache_reset')) {
            $opcacheReset = @opcache_reset();
        }

        return [
            'ratelimit_removed' => $rlRemoved,
            'sessions_removed'  => $sessRemoved,
            'opcache_reset'     => $opcacheReset,
        ];
    }

    private static function formatDuration(int $seconds): string
    {
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $mins = intdiv($seconds % 3600, 60);
        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days} hari";
        }
        if ($hours > 0) {
            $parts[] = "{$hours} jam";
        }
        $parts[] = "{$mins} menit";
        return implode(' ', $parts);
    }
}
