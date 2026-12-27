<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AppUrl;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\AdminUserModel;
use App\Services\AppStateService;

final class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        if (Auth::check()) {
            $this->redirect(AppUrl::adminPath('', $request));
            return;
        }
        $state = AppStateService::getStorefrontState();
        $this->render('admin/login', [
            'title'    => 'Login Admin — ' . ($state['storeSetup']['storeName'] ?? 'BouquetStore'),
            'appState' => $state,
            'error'    => null,
        ], null);
    }

    public function login(Request $request): void
    {
        $username = trim((string)$request->input('username', ''));
        $password = (string)$request->input('password', '');
        $csrf = (string)$request->input('_csrf', '');

        if (!Auth::verifyCsrf($csrf)) {
            $state = AppStateService::getStorefrontState();
            $this->render('admin/login', [
                'title'    => 'Login Admin',
                'appState' => $state,
                'error'    => 'Sesi keamanan (CSRF) tidak valid. Silakan muat ulang halaman.',
            ], null);
            return;
        }

        $user = (new AdminUserModel())->findByUsername($username);
        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            $state = AppStateService::getStorefrontState();
            $this->render('admin/login', [
                'title'    => 'Login Admin',
                'appState' => $state,
                'error'    => 'Username atau password salah.',
            ], null);
            return;
        }

        Auth::login($user);
        $this->redirect(AppUrl::adminPath('', $request));
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        $this->redirect(AppUrl::adminPath('/login', $request));
    }
}
