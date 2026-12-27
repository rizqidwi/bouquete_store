<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = null): string
    {
        $viewsDir = dirname(__DIR__) . '/Views/';
        $viewFile = $viewsDir . str_replace('.', '/', $view) . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string)ob_get_clean();

        if ($layout !== null) {
            $layoutFile = $viewsDir . 'layouts/' . $layout . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout not found: {$layout}");
            }
            ob_start();
            require $layoutFile;
            return (string)ob_get_clean();
        }

        return $content;
    }

    public static function e(mixed $val): string
    {
        return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
