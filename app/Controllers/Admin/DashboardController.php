<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class DashboardController extends Controller
{
    public function index(Request $request): void
    {
        $state = AppStateService::getAdminState();
        $this->render('admin/overview', [
            'title'      => 'Dashboard Operasional — ' . ($state['storeSetup']['storeName'] ?? 'BouquetStore'),
            'activePage' => 'dashboard',
            'subNode'    => null,
            'appState'   => $state,
            'user'       => Auth::user(),
        ], 'admin');
    }
}
