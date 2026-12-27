<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;

final class CartApiController extends Controller
{
    public function sync(Request $request): void
    {
        Auth::startSession();
        $cart = $request->input('cart', []);
        if (!is_array($cart) || count($cart) > 30) {
            $this->json(['ok' => false, 'message' => 'Format keranjang tidak valid (maks 30 item).'], 422);
            return;
        }
        $_SESSION['cart'] = array_values($cart);
        $this->json(['ok' => true, 'count' => count($_SESSION['cart'])]);
    }
}
