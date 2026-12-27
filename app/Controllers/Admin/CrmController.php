<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class CrmController extends Controller
{
    public function index(Request $request): void
    {
        $state = AppStateService::getAdminState();
        $tab = (string)$request->query('tab', 'customers');
        $this->render('admin/crm', [
            'title'      => 'CRM & Loyalitas Pelanggan — BouquetStore Admin',
            'activePage' => 'crm',
            'subNode'    => $tab,
            'appState'   => $state,
            'user'       => Auth::user(),
        ], 'admin');
    }
}
