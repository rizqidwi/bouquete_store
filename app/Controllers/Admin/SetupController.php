<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class SetupController extends Controller
{
    public function show(Request $request): void
    {
        $state = AppStateService::getAdminState();
        $this->render('admin/setup', [
            'title'      => 'Setup Toko & Tema — BouquetStore Admin',
            'activePage' => 'setup',
            'subNode'    => null,
            'appState'   => $state,
            'user'       => Auth::user(),
        ], 'admin');
    }
}
