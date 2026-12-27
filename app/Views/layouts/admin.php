<?php
use App\Core\View;
/** @var string $title */
/** @var string $content */
/** @var array $appState */
/** @var array|null $user */
/** @var string $baseUrl */
/** @var string $adminBaseUrl */
/** @var string $storeUrl */
/** @var string $csrfToken */
$publicDir = dirname(__DIR__, 3) . '/public';
$verTw = (int)@filemtime($publicDir . '/assets/js/tailwind-config.js');
$verJs = (int)@filemtime($publicDir . '/assets/js/app-store.js');
$verCss = (int)@filemtime($publicDir . '/assets/css/print.css');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= View::e($title ?? 'BouquetStore Admin') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script>
    window.__BASE_URL__ = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
    window.__ADMIN_BASE__ = <?= json_encode($adminBaseUrl ?? ($baseUrl . '/portal-admin'), JSON_UNESCAPED_SLASHES) ?>;
    window.__STORE_URL__ = <?= json_encode($storeUrl ?? ($baseUrl . '/'), JSON_UNESCAPED_SLASHES) ?>;
    window.__CSRF_TOKEN__ = <?= json_encode($csrfToken) ?>;
    window.__IS_ADMIN__ = true;
    window.__ADMIN_USER__ = <?= json_encode($user, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    window.__INITIAL_STATE__ = <?= json_encode($appState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="<?= View::e($baseUrl) ?>/assets/js/tailwind-config.js?v=<?= $verTw ?>"></script>
  <link rel="stylesheet" href="<?= View::e($baseUrl) ?>/assets/css/print.css?v=<?= $verCss ?>" />
  <style>
    main { overflow-x: clip; max-width: 100%; }
    .grid > * { min-width: 0; }
    .overflow-x-auto { max-width: 100%; -webkit-overflow-scrolling: touch; }
    #adminMobileBottomNav {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 40;
      padding-bottom: max(0.375rem, env(safe-area-inset-bottom));
    }
    @media (min-width: 1024px) {
      #adminMobileBottomNav { display: none !important; }
    }
    @media print {
      #adminMobileBottomNav,
      #adminSidebar,
      #adminSidebarBackdrop { display: none !important; }
    }
    @media (max-width: 767px) {
      .overflow-x-auto > table { min-width: 680px; }
      .overflow-x-auto > table th { white-space: nowrap; }
    }
  </style>
</head>
<body class="min-h-screen bg-cream font-sans text-ink antialiased">
  <script src="<?= View::e($baseUrl) ?>/assets/js/app-store.js?v=<?= $verJs ?>"></script>
  <div class="flex min-h-screen flex-col lg:flex-row">
    <div id="adminSidebarBackdrop" onclick="toggleAdminMobileDrawer(false)" class="fixed inset-0 z-40 hidden bg-black/45 backdrop-blur-[1px] lg:hidden print:hidden"></div>
    <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-50 w-72 -translate-x-full overflow-y-auto border-r border-stone-200 bg-card shadow-2xl transition-transform duration-200 ease-out lg:static lg:z-auto lg:w-64 lg:shrink-0 lg:translate-x-0 lg:overflow-visible lg:shadow-none print:hidden"></aside>
    <nav id="adminMobileBottomNav" aria-label="Navigasi Cepat Admin" class="fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-card/95 px-1.5 pt-1.5 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] backdrop-blur lg:hidden print:hidden"></nav>
    <main class="min-w-0 flex-1 p-4 pb-24 sm:p-6 sm:pb-24 lg:p-8 lg:pb-8">
      <?= $content ?>
    </main>
  </div>
</body>
</html>
