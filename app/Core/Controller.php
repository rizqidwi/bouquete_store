<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function render(string $view, array $data = [], ?string $layout = 'storefront'): void
    {
        $data['baseUrl'] = AppUrl::baseUrl();
        $data['adminBaseUrl'] = AppUrl::adminBaseUrl();
        $data['storeUrl'] = AppUrl::storefrontUrl();
        $data['csrfToken'] = Auth::csrfToken();
        Response::html(View::render($view, $data, $layout));
    }

    protected function json(mixed $data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    protected function redirect(string $path): void
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            Response::redirect($path);
            return;
        }
        Response::redirect(AppUrl::baseUrl() . $path);
    }
}
