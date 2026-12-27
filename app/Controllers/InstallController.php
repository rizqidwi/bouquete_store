<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\AppUrl;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\InstallService;
use Throwable;

final class InstallController extends Controller
{
    private function getSessionDbConfig(): array
    {
        Auth::startSession();
        $default = require dirname(__DIR__, 2) . '/config/database.php';
        $saved = $_SESSION['install_db'] ?? [];
        return array_merge($default, is_array($saved) ? $saved : []);
    }

    public function index(Request $request): void
    {
        Auth::startSession();
        $step = max(1, min(4, (int)$request->query('step', 1)));
        $dbConfig = $this->getSessionDbConfig();

        $env = InstallService::checkEnvironment($dbConfig);
        $dbStatus = $step >= 2 ? InstallService::checkDatabaseStatus($dbConfig) : null;
        $flashError = $_SESSION['install_error'] ?? null;
        $flashSuccess = $_SESSION['install_success'] ?? null;
        unset($_SESSION['install_error'], $_SESSION['install_success']);

        $this->render('install/wizard', [
            'title'        => 'Instalasi Awal — BouquetStore',
            'step'         => $step,
            'dbConfig'     => $dbConfig,
            'env'          => $env,
            'dbStatus'     => $dbStatus,
            'flashError'   => $flashError,
            'flashSuccess' => $flashSuccess,
        ], null);
    }

    public function checkServices(Request $request): void
    {
        Auth::startSession();
        $host = trim((string)$request->input('host', '127.0.0.1'));
        $port = max(1, min(65535, (int)$request->input('port', 3306)));
        $user = trim((string)$request->input('username', 'root'));
        $pass = (string)$request->input('password', '');

        $dbConfig = $this->getSessionDbConfig();
        $dbConfig['host'] = $host ?: '127.0.0.1';
        $dbConfig['port'] = $port;
        $dbConfig['username'] = $user ?: 'root';
        $dbConfig['password'] = $pass;
        $_SESSION['install_db'] = $dbConfig;

        $action = (string)$request->input('action', 'recheck');
        $env = InstallService::checkEnvironment($dbConfig);

        if ($action === 'next') {
            if (!$env['mysql']['running']) {
                $_SESSION['install_error'] = 'MySQL masih mati atau tidak terjangkau. Pastikan layanan MySQL/MariaDB berjalan lalu klik Cek Ulang.';
                $this->redirect('/install?step=1');
                return;
            }
            if (!$env['php']['ok']) {
                $_SESSION['install_error'] = 'Versi PHP atau ekstensi PDO MySQL belum terpenuhi.';
                $this->redirect('/install?step=1');
                return;
            }
            $_SESSION['install_success'] = 'Apache & MySQL aktif dan siap digunakan.';
            $this->redirect('/install?step=2');
            return;
        }

        $this->redirect('/install?step=1');
    }

    public function setupDatabase(Request $request): void
    {
        Auth::startSession();
        $dbConfig = $this->getSessionDbConfig();
        $dbName = InstallService::sanitizeDbName((string)$request->input('database', $dbConfig['database'] ?? 'bouquetstore_db'));
        $dbConfig['database'] = $dbName;
        $_SESSION['install_db'] = $dbConfig;

        $action = (string)$request->input('action', 'create_import');
        if ($action === 'skip_next') {
            $status = InstallService::checkDatabaseStatus($dbConfig);
            if (!$status['db_exists'] || !$status['has_core_tables']) {
                $_SESSION['install_error'] = 'Database atau tabel inti belum lengkap. Jalankan Buat Database & Import terlebih dahulu.';
                $this->redirect('/install?step=2');
                return;
            }
            $this->redirect('/install?step=3');
            return;
        }

        try {
            $withSeed = $request->input('with_seed', '0') === '1';
            $res = InstallService::createAndImportDatabase($dbConfig, $withSeed);
            $_SESSION['install_success'] = sprintf(
                'Database "%s" siap! (%d perintah schema & %d data awal dijalankan)',
                $res['db_name'],
                $res['schema_statements'],
                $res['seed_statements']
            );
            $this->redirect('/install?step=3');
        } catch (Throwable $e) {
            $_SESSION['install_error'] = 'Gagal membuat/import database: ' . $e->getMessage();
            $this->redirect('/install?step=2');
        }
    }

    public function saveStore(Request $request): void
    {
        Auth::startSession();
        $dbConfig = $this->getSessionDbConfig();
        $storeName = trim((string)$request->input('store_name', ''));
        $wa = trim((string)$request->input('whatsapp_number', ''));

        if ($storeName === '' || $wa === '') {
            $_SESSION['install_error'] = 'Nama Toko dan Nomor WhatsApp wajib diisi.';
            $this->redirect('/install?step=3');
            return;
        }

        try {
            InstallService::saveStoreDetails($dbConfig, $request->all());
            $_SESSION['install_success'] = 'Profil toko berhasil disimpan! Langkah terakhir: buat akun Admin.';
            $this->redirect('/install?step=4');
        } catch (Throwable $e) {
            $_SESSION['install_error'] = 'Gagal menyimpan detail toko: ' . $e->getMessage();
            $this->redirect('/install?step=3');
        }
    }

    public function createAdmin(Request $request): void
    {
        Auth::startSession();
        $dbConfig = $this->getSessionDbConfig();
        $fullName = trim((string)$request->input('full_name', ''));
        $username = trim((string)$request->input('username', ''));
        $password = (string)$request->input('password', '');
        $confirm = (string)$request->input('password_confirm', '');

        if ($fullName === '' || $username === '') {
            $_SESSION['install_error'] = 'Nama lengkap dan username/email admin wajib diisi.';
            $this->redirect('/install?step=4');
            return;
        }
        if (strlen($password) < 6) {
            $_SESSION['install_error'] = 'Password minimal 6 karakter.';
            $this->redirect('/install?step=4');
            return;
        }
        if (!hash_equals($password, $confirm)) {
            $_SESSION['install_error'] = 'Konfirmasi password tidak cocok.';
            $this->redirect('/install?step=4');
            return;
        }

        try {
            $adminUser = InstallService::createAdminAndFinalize($dbConfig, [
                'full_name' => $fullName,
                'username'  => $username,
                'password'  => $password,
            ]);
            unset($_SESSION['install_db'], $_SESSION['install_error'], $_SESSION['install_success']);
            if (AppUrl::adminHost() !== '' && !AppUrl::isAdminHost($request)) {
                $this->redirect(AppUrl::adminExternalUrl('/login', $request));
                return;
            }
            Auth::login($adminUser);
            $this->redirect(AppUrl::adminPath('', $request));
        } catch (Throwable $e) {
            $_SESSION['install_error'] = 'Gagal membuat akun admin: ' . $e->getMessage();
            $this->redirect('/install?step=4');
        }
    }
}
