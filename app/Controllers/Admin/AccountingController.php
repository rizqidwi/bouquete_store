<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class AccountingController extends Controller
{
    public function index(Request $request): void
    {
        $state = AppStateService::getAdminState();
        $tab = (string)$request->query('tab', 'cash');
        $this->render('admin/accounting', [
            'title'      => 'Akuntansi & Laporan Keuangan — BouquetStore Admin',
            'activePage' => 'accounting',
            'subNode'    => $tab,
            'appState'   => $state,
            'user'       => Auth::user(),
        ], 'admin');
    }
}
