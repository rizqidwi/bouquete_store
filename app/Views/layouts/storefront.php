<?php
use App\Core\View;
/** @var string $title */
/** @var string $content */
/** @var array $appState */
/** @var string $baseUrl */
/** @var string $storeUrl */
/** @var string $csrfToken */
$publicDir = dirname(__DIR__, 3) . '/public';
$verTw = (int)@filemtime($publicDir . '/assets/js/tailwind-config.js');
$verJs = (int)@filemtime($publicDir . '/assets/js/app-store.js');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= View::e($title ?? 'BouquetStore') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script>
    window.__BASE_URL__ = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
    window.__STORE_URL__ = <?= json_encode($storeUrl ?? ($baseUrl . '/'), JSON_UNESCAPED_SLASHES) ?>;
    window.__CSRF_TOKEN__ = <?= json_encode($csrfToken) ?>;
    window.__IS_ADMIN__ = false;
    window.__INITIAL_STATE__ = <?= json_encode($appState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="<?= View::e($baseUrl) ?>/assets/js/tailwind-config.js?v=<?= $verTw ?>"></script>
  <style>
    html, body { overflow-x: clip; max-width: 100%; }
    .grid > * { min-width: 0; }
    .overflow-x-auto { max-width: 100%; -webkit-overflow-scrolling: touch; }
  </style>
</head>
<body class="min-h-screen bg-cream font-sans text-ink antialiased">
  <div id="customerNavbar"></div>
  <script src="<?= View::e($baseUrl) ?>/assets/js/app-store.js?v=<?= $verJs ?>"></script>
  <?= $content ?>
</body>
</html>
