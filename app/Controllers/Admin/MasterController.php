<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class MasterController extends Controller
{
    public function index(Request $request): void
    {
        $state = AppStateService::getAdminState();
        $node = (string)$request->query('node', 'NODE-PRODUCTS');
        $this->render('admin/master', [
            'title'      => 'Master Data & Custom — BouquetStore Admin',
            'activePage' => 'master',
            'subNode'    => $node,
            'appState'   => $state,
            'user'       => Auth::user(),
        ], 'admin');
    }
}
