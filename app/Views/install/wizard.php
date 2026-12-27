<?php
use App\Core\View;
/** @var int $step */
/** @var array $dbConfig */
/** @var array $env */
/** @var array|null $dbStatus */
/** @var string|null $flashError */
/** @var string|null $flashSuccess */
/** @var string $csrfToken */
/** @var string $baseUrl */

$steps = [
    1 => 'Cek Apache & MySQL',
    2 => 'Buat & Import DB',
    3 => 'Detail Toko',
    4 => 'Akun Admin',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Installer BouquetStore — Tahap <?= (int)$step ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#FAF7F2] px-4 py-8 text-[#211915] antialiased">
  <div class="mx-auto max-w-3xl">
    <!-- Header -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <div>
        <span class="text-xs font-bold uppercase tracking-widest text-[#B05063]">Setup Wizard Pertama Kali</span>
        <h1 class="mt-1 text-2xl font-extrabold">Instalasi BouquetStore (PHP MVC)</h1>
      </div>
    </div>

    <!-- Stepper -->
    <div class="mb-6 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
      <?php foreach ($steps as $num => $label):
        $isActive = $step === $num;
        $isDone = $step > $num;
      ?>
        <div class="rounded-2xl border p-3 text-xs transition <?= $isActive ? 'border-[#B05063] bg-[#FFF5F7] ring-2 ring-[#B05063]/20' : ($isDone ? 'border-emerald-200 bg-emerald-50' : 'border-stone-200 bg-white opacity-75') ?>">
          <div class="flex items-center gap-2">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold <?= $isActive ? 'bg-[#B05063] text-white' : ($isDone ? 'bg-emerald-600 text-white' : 'bg-stone-200 text-stone-700') ?>">
              <?= $isDone ? '✓' : $num ?>
            </span>
            <span class="font-bold"><?= View::e($label) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (!empty($flashError)): ?>
      <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800">
        <?= View::e($flashError) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($flashSuccess)): ?>
      <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
        <?= View::e($flashSuccess) ?>
      </div>
    <?php endif; ?>

    <!-- Card Body -->
    <div class="rounded-3xl border border-stone-200 bg-[#FFFDFB] p-6 shadow-md sm:p-8">

      <?php if ($step === 1): ?>
        <h2 class="text-lg font-bold">Tahap 1: Cek Layanan Web Server, PHP &amp; MySQL</h2>
        <p class="mt-1 text-xs text-stone-500">Pastikan Web Server dan database MySQL/MariaDB dalam status <strong>Aktif / Berjalan</strong> sebelum melanjutkan.</p>

        <div class="mt-5 space-y-2.5 text-xs">
          <!-- Apache Status -->
          <div class="flex items-center justify-between rounded-xl border border-stone-200 bg-white px-4 py-3">
            <div>
              <div class="font-bold">Web Server (Apache)</div>
              <div class="text-[11px] text-stone-500"><?= View::e($env['apache']['server_software']) ?></div>
            </div>
            <span class="rounded-full px-3 py-1 text-[11px] font-bold <?= $env['apache']['ok'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' ?>">
              <?= $env['apache']['detected'] ? 'Nyala (Apache)' : ($env['apache']['ok'] ? 'Aktif (CLI/Server)' : 'Mati / Tidak Terdeteksi') ?>
            </span>
          </div>

          <!-- MySQL Status -->
          <div class="flex items-center justify-between rounded-xl border border-stone-200 bg-white px-4 py-3">
            <div>
              <div class="font-bold">Database Server (MySQL / MariaDB)</div>
              <div class="text-[11px] text-stone-500">
                <?= $env['mysql']['running']
                  ? 'Terhubung — Versi: ' . View::e($env['mysql']['version'])
                  : 'Mati / Tidak Terhubung (' . View::e($env['mysql']['error'] ?? 'Connection refused') . ')' ?>
              </div>
            </div>
            <span class="rounded-full px-3 py-1 text-[11px] font-bold <?= $env['mysql']['running'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' ?>">
              <?= $env['mysql']['running'] ? 'Nyala (Terhubung)' : 'Mati / Gagal' ?>
            </span>
          </div>

          <!-- PHP & Extensions -->
          <div class="flex items-center justify-between rounded-xl border border-stone-200 bg-white px-4 py-3">
            <div>
              <div class="font-bold">PHP <?= View::e($env['php']['version']) ?> &amp; Ekstensi PDO MySQL</div>
              <div class="text-[11px] text-stone-500">PDO: <?= $env['php']['pdo'] ? 'OK' : 'Tidak' ?> • pdo_mysql: <?= $env['php']['mysql'] ? 'OK' : 'Tidak' ?> • mbstring: <?= $env['php']['mbstring'] ? 'OK' : 'Tidak' ?></div>
            </div>
            <span class="rounded-full px-3 py-1 text-[11px] font-bold <?= $env['php']['ok'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' ?>">
              <?= $env['php']['ok'] ? 'Siap' : 'Belum Lengkap' ?>
            </span>
          </div>

          <!-- Folder Permissions -->
          <div class="flex items-center justify-between rounded-xl border border-stone-200 bg-white px-4 py-3">
            <div>
              <div class="font-bold">Izin Tulis Folder &amp; Konfigurasi</div>
              <div class="text-[11px] text-stone-500">
                storage/: <?= $env['permissions']['storage'] ? 'OK' : 'No' ?> •
                config/database.php: <?= $env['permissions']['config'] ? 'OK' : 'No' ?> •
                public/uploads/: <?= $env['permissions']['uploads'] ? 'OK' : 'No' ?>
              </div>
            </div>
            <span class="rounded-full px-3 py-1 text-[11px] font-bold <?= $env['permissions']['ok'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
              <?= $env['permissions']['ok'] ? 'Writable' : 'Cek Permission' ?>
            </span>
          </div>
        </div>

        <form method="POST" action="<?= View::e($baseUrl) ?>/install/step-1" class="mt-6 space-y-4 rounded-2xl border border-stone-200 bg-[#FAF7F2] p-4 text-xs">
          <input type="hidden" name="_csrf" value="<?= View::e($csrfToken) ?>" />
          <div class="font-bold text-stone-700">Kredensial Koneksi MySQL</div>
          <div class="grid gap-3 sm:grid-cols-4">
            <div class="sm:col-span-2">
              <label class="mb-1 block font-semibold text-stone-600">Host MySQL</label>
              <input type="text" name="host" value="<?= View::e($dbConfig['host'] ?? '127.0.0.1') ?>" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2" />
            </div>
            <div>
              <label class="mb-1 block font-semibold text-stone-600">Port</label>
              <input type="number" name="port" value="<?= (int)($dbConfig['port'] ?? 3306) ?>" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2" />
            </div>
            <div>
              <label class="mb-1 block font-semibold text-stone-600">User MySQL</label>
              <input type="text" name="username" value="<?= View::e($dbConfig['username'] ?? 'root') ?>" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2" />
            </div>
            <div class="sm:col-span-4">
              <label class="mb-1 block font-semibold text-stone-600">Password MySQL (kosongkan jika tidak memakai password)</label>
              <input type="password" name="password" value="<?= View::e($dbConfig['password'] ?? '') ?>" class="w-full rounded-xl border border-stone-200 bg-white px-3 py-2" />
            </div>
          </div>

          <div class="flex flex-wrap justify-between gap-2 pt-2">
            <button type="submit" name="action" value="recheck" class="rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-xs font-bold text-stone-700 hover:bg-stone-50">
              Cek Ulang Status
            </button>
            <button type="submit" name="action" value="next" <?= (!$env['mysql']['running'] || !$env['php']['ok']) ? 'disabled' : '' ?>
              class="rounded-xl bg-[#B05063] px-5 py-2.5 text-xs font-bold text-white shadow hover:bg-[#963F50] disabled:cursor-not-allowed disabled:opacity-45">
              Lanjut ke Tahap 2 →
            </button>
          </div>
        </form>

      <?php elseif ($step === 2): ?>
        <h2 class="text-lg font-bold">Tahap 2: Cek Database, Create DB &amp; Import SQL</h2>
        <p class="mt-1 text-xs text-stone-500">Sistem akan memeriksa keberadaan database, membuatnya otomatis jika belum ada, lalu mengimpor seluruh tabel (`schema.sql`) dan data awal (`seed.sql`).</p>

        <div class="mt-4 rounded-2xl border border-stone-200 bg-white p-4 text-xs">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <div class="font-bold">Status Database Target: <code><?= View::e($dbStatus['db_name'] ?? 'bouquetstore_db') ?></code></div>
              <div class="mt-1 text-[11px] text-stone-500">
                <?php if ($dbStatus['db_exists']): ?>
                  Database ditemukan • Jumlah tabel saat ini: <strong><?= (int)$dbStatus['tables_count'] ?></strong>
                  (<?= $dbStatus['has_core_tables'] ? 'Tabel inti lengkap' : 'Tabel belum lengkap' ?>)
                <?php else: ?>
                  Database belum dibuat di server MySQL.
                <?php endif; ?>
              </div>
            </div>
            <span class="rounded-full px-3 py-1 text-[11px] font-bold <?= $dbStatus['has_core_tables'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
              <?= $dbStatus['has_core_tables'] ? 'Tabel Siap' : ($dbStatus['db_exists'] ? 'Perlu Import' : 'Belum Ada DB') ?>
            </span>
          </div>
        </div>

        <form method="POST" action="<?= View::e($baseUrl) ?>/install/step-2" class="mt-5 space-y-4 rounded-2xl border border-stone-200 bg-[#FAF7F2] p-4 text-xs">
          <input type="hidden" name="_csrf" value="<?= View::e($csrfToken) ?>" />
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Nama Database</label>
            <input type="text" name="database" value="<?= View::e($dbConfig['database'] ?? 'bouquetstore_db') ?>" required
              class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 font-mono text-xs font-bold" />
          </div>
          <label class="flex items-center gap-2 text-xs font-medium text-stone-700">
            <input type="checkbox" name="with_seed" value="1" class="h-4 w-4 rounded accent-[#B05063]" />
            <span>Isi template master awal (kategori produk, preset budget, grup opsi custom buket, &amp; aturan DP default)</span>
          </label>

          <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
            <a href="<?= View::e($baseUrl) ?>/install?step=1" class="rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-xs font-semibold text-stone-700">← Kembali</a>
            <div class="flex flex-wrap gap-2">
              <?php if ($dbStatus['has_core_tables']): ?>
                <button type="submit" name="action" value="skip_next" class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-xs font-bold text-emerald-800 hover:bg-emerald-100">
                  Pakai DB Saat Ini &amp; Lanjut →
                </button>
              <?php endif; ?>
              <button type="submit" name="action" value="create_import" class="rounded-xl bg-[#B05063] px-5 py-2.5 text-xs font-bold text-white shadow hover:bg-[#963F50]">
                <?= $dbStatus['db_exists'] ? 'Import Ulang Schema & Seed' : 'Buat Database & Import Sekarang →' ?>
              </button>
            </div>
          </div>
        </form>

      <?php elseif ($step === 3): ?>
        <h2 class="text-lg font-bold">Tahap 3: Lengkapi Detail Toko</h2>
        <p class="mt-1 text-xs text-stone-500">Atur identitas toko, nomor WhatsApp penerima order, dan tema warna awal website Anda.</p>

        <form method="POST" action="<?= View::e($baseUrl) ?>/install/step-3" class="mt-5 space-y-4 text-xs">
          <input type="hidden" name="_csrf" value="<?= View::e($csrfToken) ?>" />
          <div class="grid gap-3.5 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <label class="mb-1 block font-semibold text-stone-600">Nama Toko *</label>
              <input type="text" name="store_name" required placeholder="Contoh: Atelier Florist" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-semibold" />
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1 block font-semibold text-stone-600">Tagline Toko</label>
              <input type="text" name="tagline" placeholder="Buket Jadi & Custom Sesuai Budget" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1 block font-semibold text-stone-600">Alamat Toko</label>
              <input type="text" name="address" placeholder="Alamat lengkap toko Anda" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div>
              <label class="mb-1 block font-semibold text-stone-600">No. WhatsApp Order (628...) *</label>
              <input type="text" name="whatsapp_number" required placeholder="6281234567890" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div>
              <label class="mb-1 block font-semibold text-stone-600">Jam Operasional</label>
              <input type="text" name="open_hours" value="08:00 - 20:00 WIB" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1 block font-semibold text-stone-600">Nama Merchant QRIS</label>
              <input type="text" name="qris_merchant_name" placeholder="NAMA MERCHANT QRIS TOKO" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
            </div>
          </div>

          <div class="rounded-2xl border border-stone-200 bg-[#FAF7F2] p-4">
            <div class="mb-2 font-bold text-stone-700">Template Warna Awal Website &amp; Card</div>
            <div class="grid gap-3 sm:grid-cols-3">
              <div>
                <label class="mb-1 block text-[11px] font-semibold text-stone-600">Warna Utama</label>
                <input type="color" name="theme_primary_hex" value="#B05063" class="h-9 w-full cursor-pointer rounded-lg border border-stone-200 bg-white p-1" />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-semibold text-stone-600">Warna Latar</label>
                <input type="color" name="theme_bg_hex" value="#FAF7F2" class="h-9 w-full cursor-pointer rounded-lg border border-stone-200 bg-white p-1" />
              </div>
              <div>
                <label class="mb-1 block text-[11px] font-semibold text-stone-600">Warna Card</label>
                <input type="color" name="theme_card_hex" value="#FFFDFB" class="h-9 w-full cursor-pointer rounded-lg border border-stone-200 bg-white p-1" />
              </div>
            </div>
          </div>

          <div class="flex justify-between pt-2">
            <a href="<?= View::e($baseUrl) ?>/install?step=2" class="rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-xs font-semibold text-stone-700">← Kembali</a>
            <button type="submit" class="rounded-xl bg-[#B05063] px-5 py-2.5 text-xs font-bold text-white shadow hover:bg-[#963F50]">
              Simpan Detail Toko &amp; Lanjut →
            </button>
          </div>
        </form>

      <?php else: ?>
        <h2 class="text-lg font-bold">Tahap 4: Buat Akun Login Admin</h2>
        <p class="mt-1 text-xs text-stone-500">Buat username/email dan password owner untuk mengakses Panel Admin. Setelah selesai, halaman installer akan otomatis terkunci demi keamanan.</p>

        <form method="POST" action="<?= View::e($baseUrl) ?>/install/step-4" class="mt-5 space-y-4 text-xs">
          <input type="hidden" name="_csrf" value="<?= View::e($csrfToken) ?>" />
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Nama Lengkap Admin / Owner *</label>
            <input type="text" name="full_name" required placeholder="Contoh: Siti Rahmawati" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
          </div>
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Username / Email Login Admin *</label>
            <input type="text" name="username" required placeholder="admin@tokoanda.id" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
          </div>
          <div class="grid gap-3 sm:grid-cols-2">
            <div>
              <label class="mb-1 block font-semibold text-stone-600">Password (min. 6 karakter) *</label>
              <input type="password" name="password" required minlength="6" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
            </div>
            <div>
              <label class="mb-1 block font-semibold text-stone-600">Ulangi Password *</label>
              <input type="password" name="password_confirm" required minlength="6" class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm" />
            </div>
          </div>

          <div class="flex justify-between pt-2">
            <a href="<?= View::e($baseUrl) ?>/install?step=3" class="rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-xs font-semibold text-stone-700">← Kembali</a>
            <button type="submit" class="rounded-xl bg-emerald-600 px-6 py-2.5 text-xs font-bold text-white shadow hover:bg-emerald-700">
              Selesaikan Instalasi &amp; Masuk Admin ✓
            </button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
