<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class BotsController extends Controller
{
    public function index(Request $request): void
    {
        $state = AppStateService::getAdminState();
        $this->render('admin/bots', [
            'title'      => 'Bot Telegram & Jadwal Otomatis — BouquetStore Admin',
            'activePage' => 'bots',
            'subNode'    => null,
            'appState'   => $state,
            'user'       => Auth::user(),
        ], 'admin');
    }
}
