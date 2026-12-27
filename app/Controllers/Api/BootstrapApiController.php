<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class BootstrapApiController extends Controller
{
    public function index(Request $request): void
    {
        $this->json([
            'ok'   => true,
            'data' => AppStateService::getStorefrontState(),
        ]);
    }
}
