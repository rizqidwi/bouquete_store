<?php
use App\Core\View;
/** @var array $appState */
/** @var string|null $error */
/** @var string $csrfToken */
/** @var string $baseUrl */
/** @var string $adminBaseUrl */
/** @var string $storeUrl */
$s = $appState['storeSetup'] ?? [];
$storeName = $s['storeName'] ?? 'Bloom & Craft Atelier';
$initials = implode('', array_map(static fn($w) => strtoupper($w[0]), array_slice(array_values(array_filter(preg_split('/\s+/', trim($storeName)) ?: [])), 0, 2))) ?: 'BS';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login Admin — <?= View::e($storeName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script>
    window.__BASE_URL__ = <?= json_encode($baseUrl, JSON_UNESCAPED_SLASHES) ?>;
    window.__INITIAL_STATE__ = <?= json_encode($appState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="<?= View::e($baseUrl) ?>/assets/js/tailwind-config.js"></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-cream p-4 font-sans text-ink antialiased">
  <div class="grid w-full max-w-4xl overflow-hidden rounded-3xl border border-stone-200 bg-card shadow-xl md:grid-cols-12">
    <div class="flex flex-col justify-between bg-gradient-to-br from-blush-900 via-blush-800 to-blush-600 p-8 text-white md:col-span-5">
      <div>
        <?php if (!empty($s['storeLogoDataUrl'])): ?>
          <img src="<?= View::e($s['storeLogoDataUrl']) ?>" alt="<?= View::e($storeName) ?>" class="h-12 w-12 rounded-2xl border border-white/25 bg-white object-cover" />
        <?php else: ?>
          <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 font-display text-base font-bold backdrop-blur"><?= View::e($initials) ?></div>
        <?php endif; ?>
        <h1 class="mt-5 font-display text-2xl font-bold"><?= View::e($storeName) ?></h1>
        <p class="mt-2 text-xs leading-relaxed text-white/85">
          Panel Admin terpadu untuk mengelola pesanan buket jadi &amp; custom, verifikasi DP QRIS statis, stok barang/bahan, master data, akuntansi, CRM, setup toko, dan cetak struk Bluetooth.
        </p>
      </div>

      <div class="mt-8 space-y-2 rounded-2xl border border-white/15 bg-white/10 p-4 text-xs backdrop-blur">
        <div class="font-bold text-white/95">Autentikasi PHP Native MVC</div>
        <div>Terlindungi CSRF, Rate Limit, &amp; Bcrypt Password Session.</div>
      </div>
    </div>

    <div class="p-8 sm:p-10 md:col-span-7">
      <div class="flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Portal Pengelola</span>
          <h2 class="mt-1 font-display text-2xl font-bold text-ink">Masuk ke Dashboard Admin</h2>
        </div>
        <a href="<?= View::e($storeUrl ?? ($baseUrl . '/')) ?>" class="text-xs font-semibold text-stone-500 hover:text-blush-600">Kembali ke Toko</a>
      </div>

      <form method="POST" action="<?= View::e($adminBaseUrl ?? ($baseUrl . '/portal-admin')) ?>/login" class="mt-6 space-y-4">
        <input type="hidden" name="_csrf" value="<?= View::e($csrfToken) ?>" />
        <div>
          <label class="mb-1.5 block text-xs font-semibold text-stone-600">Username / Email Admin</label>
          <input id="loginUser" name="username" type="text" required placeholder="admin@tokoanda.id"
            class="w-full rounded-xl border border-stone-200 px-4 py-3 text-sm outline-none transition focus:border-blush-500 focus:ring-2 focus:ring-blush-100" />
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold text-stone-600">Password</label>
          <div class="relative">
            <input id="loginPass" name="password" type="password" required
              class="w-full rounded-xl border border-stone-200 px-4 py-3 pr-16 text-sm outline-none transition focus:border-blush-500 focus:ring-2 focus:ring-blush-100" />
            <button type="button" id="togglePassBtn" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-stone-500 hover:text-ink">
              Lihat
            </button>
          </div>
        </div>

        <?php if (!empty($error)): ?>
          <div class="rounded-xl bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700"><?= View::e($error) ?></div>
        <?php endif; ?>

        <button type="submit" class="w-full rounded-xl bg-blush-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-blush-600/20 transition hover:bg-blush-700">
          Masuk Dashboard Admin
        </button>
      </form>
    </div>
  </div>

  <script>
    document.getElementById("togglePassBtn").addEventListener("click", () => {
      const inp = document.getElementById("loginPass");
      const btn = document.getElementById("togglePassBtn");
      if (inp.type === "password") { inp.type = "text"; btn.textContent = "Tutup"; }
      else { inp.type = "password"; btn.textContent = "Lihat"; }
    });
  </script>
</body>
</html>
