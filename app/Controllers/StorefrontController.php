<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\AppStateService;

final class StorefrontController extends Controller
{
    public function index(Request $request): void
    {
        $state = AppStateService::getStorefrontState();
        $this->render('storefront/catalog', [
            'title'      => ($state['storeSetup']['storeName'] ?? 'BouquetStore') . ' — Katalog Buket Jadi',
            'activePage' => 'catalog',
            'appState'   => $state,
        ], 'storefront');
    }

    public function customBouquet(Request $request): void
    {
        $state = AppStateService::getStorefrontState();
        $this->render('storefront/custom-bouquet', [
            'title'      => 'Custom Buket Sesuai Budget — ' . ($state['storeSetup']['storeName'] ?? 'BouquetStore'),
            'activePage' => 'custom',
            'appState'   => $state,
        ], 'storefront');
    }

    public function checkout(Request $request): void
    {
        $state = AppStateService::getStorefrontState();
        $this->render('storefront/checkout', [
            'title'      => 'Keranjang & Checkout — ' . ($state['storeSetup']['storeName'] ?? 'BouquetStore'),
            'activePage' => 'checkout',
            'appState'   => $state,
        ], 'storefront');
    }
}
