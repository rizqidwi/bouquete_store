<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class OrderController extends Controller
{
    public function index(Request $request): void
    {
        $state = AppStateService::getAdminState();
        $this->render('admin/orders', [
            'title'      => 'Pemesanan & Verifikasi DP — BouquetStore Admin',
            'activePage' => 'orders',
            'subNode'    => null,
            'appState'   => $state,
            'user'       => Auth::user(),
        ], 'admin');
    }
}
