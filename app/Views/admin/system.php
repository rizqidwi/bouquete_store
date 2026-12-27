<?php
/** @var string $baseUrl */
/** @var string $adminBaseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div>
    <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Sistem &amp; Infrastruktur</span>
    <h1 class="font-display text-2xl font-bold text-ink">Kontrol Versi Aplikasi &amp; Server</h1>
    <p class="mt-1 text-xs text-stone-500 sm:text-sm">Pantau versi aplikasi, cek pembaruan repositori GitHub, atur mode pemeliharaan toko, serta monitor kesehatan server aplikasi &amp; database.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <button type="button" onclick="loadSystemOverview()" class="rounded-xl border border-stone-200 bg-card px-4 py-2 text-xs font-bold text-ink hover:border-blush-500">
      Refresh Status Server
    </button>
    <button id="checkUpdateBtn" type="button" onclick="checkGithubUpdates()" class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-blush-700">
      Cek Pembaruan GitHub
    </button>
  </div>
</div>

<!-- Top Summary KPIs -->
<section id="sysKpiRow" class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4"></section>

<!-- Main Grid: Version & Maintenance Controls -->
<div class="mb-6 grid items-start gap-6 lg:grid-cols-12">
  <!-- Left: App Version & GitHub Update -->
  <section class="space-y-4 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm lg:col-span-6">
    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
      <div>
        <h2 class="text-base font-bold text-ink">Versi Aplikasi &amp; Rilis</h2>
        <p class="text-[11px] text-stone-500">Informasi build aplikasi saat ini dan sinkronisasi GitHub</p>
      </div>
      <span id="appVersionBadge" class="rounded-full bg-blush-100 px-3 py-1 font-mono text-xs font-extrabold text-blush-700">-</span>
    </div>

    <div id="appVersionDetails" class="space-y-2 text-xs"></div>

    <div id="githubUpdateBox" class="hidden rounded-2xl border border-stone-200 bg-stone-50 p-4 text-xs"></div>

    <div class="rounded-2xl border border-stone-200 bg-cream/60 p-4 text-xs">
      <div class="mb-1.5 font-bold text-ink">Aksi Pemeliharaan Database &amp; Cache</div>
      <p class="mb-3 text-[11px] text-stone-500">Jalankan setelah melakukan update kode/container atau saat ingin membersihkan cache rate-limit &amp; sesi lama.</p>
      <div class="flex flex-wrap gap-2">
        <button id="migrateBtn" type="button" onclick="runSchemaMigration()" class="rounded-xl border border-stone-300 bg-card px-3.5 py-2 text-xs font-bold text-ink hover:border-blush-500">
          Sinkronisasi Skema DB
        </button>
        <button id="clearCacheBtn" type="button" onclick="clearServerCache()" class="rounded-xl border border-stone-300 bg-card px-3.5 py-2 text-xs font-bold text-ink hover:border-blush-500">
          Bersihkan Cache &amp; Sesi Lama
        </button>
      </div>
    </div>
  </section>

  <!-- Right: Maintenance Mode Control -->
  <section class="space-y-4 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm lg:col-span-6">
    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
      <div>
        <h2 class="text-base font-bold text-ink">Kontrol Mode Pemeliharaan (Maintenance)</h2>
        <p class="text-[11px] text-stone-500">Nonaktifkan sementara akses storefront pelanggan saat update VPS</p>
      </div>
      <span id="maintStatusBadge" class="rounded-full bg-sage-100 px-3 py-1 text-[11px] font-bold text-sage-700">Toko Aktif</span>
    </div>

    <div class="space-y-3 text-xs">
      <div>
        <label class="mb-1 block font-semibold text-stone-600">Pesan Halaman Pemeliharaan untuk Pelanggan</label>
        <textarea id="maintMessageInput" rows="3" class="w-full rounded-xl border border-stone-200 bg-card px-3.5 py-2.5 text-xs outline-none focus:border-blush-500"></textarea>
      </div>

      <div id="maintMetaBox" class="hidden rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-900"></div>

      <div class="flex flex-wrap gap-2">
        <button id="maintEnableBtn" type="button" onclick="setMaintenance(true)" class="flex-1 rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-amber-700">
          Aktifkan Mode Pemeliharaan
        </button>
        <button id="maintDisableBtn" type="button" onclick="setMaintenance(false)" class="flex-1 rounded-xl bg-sage-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-sage-700">
          Buka Toko (Normal)
        </button>
      </div>
      <p class="text-[11px] text-stone-400">Catatan: Panel Admin tetap dapat diakses normal selama Mode Pemeliharaan aktif.</p>
    </div>
  </section>
</div>

<!-- Server & Database Diagnostics -->
<div class="grid items-start gap-6 lg:grid-cols-12">
  <!-- App Server -->
  <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm lg:col-span-6">
    <h2 class="mb-3 border-b border-stone-100 pb-2 text-base font-bold text-ink">Server Aplikasi (PHP / Docker Container)</h2>
    <div id="appServerTable" class="space-y-2 text-xs"></div>

    <div class="mt-4 border-t border-stone-100 pt-3">
      <div class="mb-2 text-xs font-bold text-ink">Ekstensi PHP &amp; Hak Akses Folder</div>
      <div id="extAndPermWrap" class="flex flex-wrap gap-1.5"></div>
    </div>
  </section>

  <!-- Database & Worker Server -->
  <section class="space-y-5 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm lg:col-span-6">
    <div>
      <h2 class="mb-3 border-b border-stone-100 pb-2 text-base font-bold text-ink">Server Database (Terpisah)</h2>
      <div id="dbServerTable" class="space-y-2 text-xs"></div>
    </div>

    <div class="border-t border-stone-100 pt-4">
      <div class="mb-2 flex items-center justify-between">
        <h3 class="text-sm font-bold text-ink">Worker Backup &amp; Rekap Telegram</h3>
        <a href="<?= \App\Core\View::e($adminBaseUrl ?? ($baseUrl . '/portal-admin')) ?>/bots" class="text-xs font-semibold text-blush-700 underline">Kelola Bot →</a>
      </div>
      <div id="workerServerBox" class="space-y-2 text-xs"></div>
    </div>
  </section>
</div>

<script>
  function escHtml(str) {
    return String(str ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function kvRow(label, valueHtml) {
    return `
      <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-100 bg-stone-50/70 px-3 py-2">
        <span class="text-stone-500">${escHtml(label)}</span>
        <span class="font-semibold text-ink text-right">${valueHtml}</span>
      </div>
    `;
  }

  async function loadSystemOverview() {
    const state = renderAdminLayoutShell("system");
    if (!state) return;

    const res = await fetch(`${BASE_URL}/api/v1/system/overview`, {
      headers: { "X-CSRF-Token": window.__CSRF_TOKEN__ || "" }
    });
    const payload = await res.json().catch(() => ({ ok: false }));
    if (!res.ok || !payload.ok) {
      return showToast(payload.message || "Gagal memuat status sistem.");
    }

    const d = payload.data;
    const app = d.app;
    const srv = d.server;
    const db = d.database;
    const wrk = d.worker;

    // KPI Row
    document.getElementById("sysKpiRow").innerHTML = `
      <div class="rounded-2xl border border-stone-200 bg-card p-4 shadow-sm">
        <div class="text-xs font-semibold text-stone-500">Versi Aplikasi</div>
        <div class="mt-1 font-mono text-2xl font-extrabold text-blush-700">v${escHtml(app.version)}</div>
        <div class="mt-1 text-[11px] text-stone-500">${escHtml(app.env)} ${app.git.commit_short ? `• #${escHtml(app.git.commit_short)}` : ""}</div>
      </div>
      <div class="rounded-2xl border ${app.maintenance.enabled ? "border-amber-200 bg-amber-50" : "border-sage-200 bg-sage-50"} p-4 shadow-sm">
        <div class="text-xs font-semibold ${app.maintenance.enabled ? "text-amber-800" : "text-sage-700"}">Status Storefront</div>
        <div class="mt-1 text-xl font-extrabold ${app.maintenance.enabled ? "text-amber-900" : "text-sage-700"}">${app.maintenance.enabled ? "Maintenance" : "Online Normal"}</div>
        <div class="mt-1 text-[11px] text-stone-600">PHP ${escHtml(srv.php_version)}</div>
      </div>
      <div class="rounded-2xl border ${db.connected ? "border-sage-200 bg-sage-50" : "border-rose-200 bg-rose-50"} p-4 shadow-sm">
        <div class="text-xs font-semibold ${db.connected ? "text-sage-700" : "text-rose-700"}">Server Database</div>
        <div class="mt-1 text-xl font-extrabold ${db.connected ? "text-sage-700" : "text-rose-700"}">${db.connected ? "Terhubung" : "Terputus"}</div>
        <div class="mt-1 text-[11px] text-stone-600">${db.connected ? `${escHtml(db.latency_ms)} ms • ${escHtml(db.size_mb)} MB` : escHtml(db.error || "-")}</div>
      </div>
      <div class="rounded-2xl border border-stone-200 bg-card p-4 shadow-sm">
        <div class="text-xs font-semibold text-stone-500">Disk Tersedia</div>
        <div class="mt-1 text-2xl font-extrabold text-ink">${srv.disk_free_gb !== null ? `${escHtml(srv.disk_free_gb)} GB` : "-"}</div>
        <div class="mt-1 text-[11px] text-stone-500">${srv.disk_total_gb !== null ? `dari ${escHtml(srv.disk_total_gb)} GB total` : ""}</div>
      </div>
    `;

    // Version Card
    document.getElementById("appVersionBadge").textContent = `v${app.version}`;
    document.getElementById("appVersionDetails").innerHTML = [
      kvRow("Nama Aplikasi", escHtml(app.name)),
      kvRow("Tanggal Rilis", escHtml(app.release_date || "-")),
      kvRow("Environment & Debug", `${escHtml(app.env)} (debug: ${app.debug ? "ON" : "OFF"})`),
      kvRow("Repositori & Branch", `<code class="font-mono">${escHtml(app.github_repo)} (${escHtml(app.git.branch)})</code>`),
      kvRow("Commit Lokal / Build", app.git.commit_short ? `<code class="font-mono">${escHtml(app.git.commit_short)}</code>` : `<span class="text-stone-400">Tidak terdeteksi (non-git build)</span>`),
      kvRow("Waktu Server", `${escHtml(app.server_time)} (${escHtml(app.timezone)})`),
    ].join("");

    // Maintenance Card
    const maint = app.maintenance;
    document.getElementById("maintMessageInput").value = maint.message || "";
    const maintBadge = document.getElementById("maintStatusBadge");
    const maintMeta = document.getElementById("maintMetaBox");
    if (maint.enabled) {
      maintBadge.className = "rounded-full bg-amber-100 px-3 py-1 text-[11px] font-bold text-amber-800";
      maintBadge.textContent = "Mode Pemeliharaan Aktif";
      maintMeta.classList.remove("hidden");
      maintMeta.textContent = `Diaktifkan sejak ${maint.enabled_at || "-"} oleh ${maint.enabled_by || "admin"}.`;
    } else {
      maintBadge.className = "rounded-full bg-sage-100 px-3 py-1 text-[11px] font-bold text-sage-700";
      maintBadge.textContent = "Toko Aktif (Normal)";
      maintMeta.classList.add("hidden");
    }

    // App Server Table
    document.getElementById("appServerTable").innerHTML = [
      kvRow("Hostname / Container ID", `<code class="font-mono">${escHtml(srv.hostname)}</code>`),
      kvRow("Sistem Operasi", escHtml(srv.os)),
      kvRow("Web Server & PHP", `${escHtml(srv.web_server)} • PHP ${escHtml(srv.php_version)} (${escHtml(srv.php_sapi)})`),
      kvRow("Memori PHP (Pakai / Batas)", `${escHtml(srv.memory_usage_mb)} MB / ${escHtml(srv.memory_limit)}`),
      kvRow("Batas Upload / POST", `${escHtml(srv.upload_max)} / ${escHtml(srv.post_max)}`),
      kvRow("OPcache", srv.opcache.enabled ? `Aktif (${escHtml(srv.opcache.cached_scripts)} skrip • hit ${escHtml(srv.opcache.hit_rate)}%)` : "Nonaktif"),
      kvRow("File Sesi / Rate-Limit / Bukti", `${escHtml(srv.storage_counts.sessions)} sesi • ${escHtml(srv.storage_counts.ratelimits)} rl • ${escHtml(srv.storage_counts.proofs)} bukti`),
    ].join("");

    // Extensions & Permissions
    const extBadges = Object.entries(srv.extensions || {}).map(([name, ok]) => `
      <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${ok ? "bg-sage-100 text-sage-700" : "bg-rose-100 text-rose-700"}">
        ext:${escHtml(name)} ${ok ? "✓" : "✕"}
      </span>
    `);
    const permBadges = Object.entries(srv.permissions || {}).map(([name, ok]) => `
      <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${ok ? "bg-sage-100 text-sage-700" : "bg-rose-100 text-rose-700"}">
        writable:${escHtml(name)} ${ok ? "✓" : "✕"}
      </span>
    `);
    document.getElementById("extAndPermWrap").innerHTML = [...extBadges, ...permBadges].join("");

    // Database Server Table
    document.getElementById("dbServerTable").innerHTML = [
      kvRow("Status Koneksi", db.connected ? `<span class="text-sage-700">● Terhubung</span>` : `<span class="text-rose-700">✕ Gagal (${escHtml(db.error || "-")})</span>`),
      kvRow("Engine & Versi DB", escHtml(db.version)),
      kvRow("Host & Nama DB", `<code class="font-mono">${escHtml(db.host)} / ${escHtml(db.database)}</code>`),
      kvRow("Latensi Query", db.latency_ms !== null ? `${escHtml(db.latency_ms)} ms` : "-"),
      kvRow("Jumlah Tabel & Ukuran", `${escHtml(db.tables)} tabel • ${escHtml(db.size_mb)} MB`),
      kvRow("Uptime Server DB", escHtml(db.uptime_text)),
    ].join("");

    // Worker Summary
    document.getElementById("workerServerBox").innerHTML = [
      kvRow("Bot Terdaftar / Aktif", `${escHtml(wrk.total_bots)} total • ${escHtml(wrk.active_bots)} aktif`),
      kvRow("Bot Sehat (OK)", `<span class="${wrk.healthy_bots === wrk.active_bots ? "text-sage-700" : "text-amber-700"}">${escHtml(wrk.healthy_bots)} / ${escHtml(wrk.active_bots)} bot aktif</span>`),
      kvRow("Cek Kesehatan Terakhir", escHtml(wrk.last_check || "-")),
    ].join("");
  }

  async function checkGithubUpdates() {
    const btn = document.getElementById("checkUpdateBtn");
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Memeriksa GitHub...";
    try {
      const res = await apiPostJson("/api/v1/system/check-update", {});
      const box = document.getElementById("githubUpdateBox");
      box.classList.remove("hidden");

      if (!res.ok) {
        box.className = "rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800";
        box.textContent = res.data?.message || "Gagal memeriksa pembaruan GitHub.";
        return showToast("Gagal mengecek update GitHub.");
      }

      const u = res.data;
      box.className = u.up_to_date
        ? "rounded-2xl border border-sage-200 bg-sage-50 p-4 text-xs text-sage-800"
        : "rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900";
      box.innerHTML = `
        <div class="font-bold">${escHtml(u.message)}</div>
        <div class="mt-1.5 space-y-1 text-[11px]">
          <div>Versi Lokal: <strong>v${escHtml(u.local_version || "-")}</strong> (<code class="font-mono">${escHtml(u.local_commit)}</code>) • Versi GitHub: <strong>v${escHtml(u.remote_version || "-")}</strong> (<code class="font-mono font-bold">${escHtml(u.remote_commit)}</code>)</div>
          <div>Pesan Commit (${escHtml(u.branch)}): ${escHtml(u.commit_msg)}</div>
          <div>Tanggal Commit: ${escHtml(u.commit_date || "-")}</div>
          ${!u.up_to_date ? `
            <div class="mt-3 flex flex-wrap items-center gap-2">
              <button id="applyUpdateBtn" type="button" onclick="applyGithubUpdateNow('${escHtml(u.remote_version || "")}', '${escHtml(u.remote_commit || "")}')"
                class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-blush-700">
                Update Aplikasi Sekarang (v${escHtml(u.remote_version || "-")} • #${escHtml(u.remote_commit || "-")})
              </button>
              <span class="text-[10px] opacity-80">Memperbarui kode aplikasi &amp; skema DB langsung dari GitHub tanpa terminal.</span>
            </div>
          ` : ""}
        </div>
      `;
      showToast(u.message);
    } finally {
      btn.disabled = false;
      btn.textContent = orig;
    }
  }

  async function applyGithubUpdateNow(remoteVer, remoteSha) {
    if (!confirm(`Perbarui kode aplikasi ke v${remoteVer} (#${remoteSha}) langsung dari GitHub?\n\nKonfigurasi database, tema/profil toko, serta file upload tetap aman dan tidak ditimpa.`)) {
      return;
    }
    const btn = document.getElementById("applyUpdateBtn");
    const orig = btn ? btn.textContent : "";
    if (btn) {
      btn.disabled = true;
      btn.textContent = "Mengunduh & Memasang Update...";
    }
    showToast("Mengunduh pembaruan dari GitHub...");
    try {
      const res = await apiPostJson("/api/v1/system/apply-update", {});
      if (!res.ok) {
        return showToast(res.data?.message || "Gagal memperbarui aplikasi.");
      }
      showToast(res.data.message || "Update berhasil!");
      setTimeout(() => window.location.reload(), 1000);
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = orig;
      }
    }
  }

  async function setMaintenance(enabled) {
    const message = document.getElementById("maintMessageInput").value.trim();
    const res = await apiPostJson("/api/v1/system/maintenance", { enabled, message });
    if (!res.ok) {
      return showToast(res.data?.message || "Gagal mengubah mode pemeliharaan.");
    }
    showToast(res.data.message);
    await loadSystemOverview();
  }

  async function runSchemaMigration() {
    const btn = document.getElementById("migrateBtn");
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Memeriksa...";
    try {
      const res = await apiPostJson("/api/v1/system/migrate", {});
      showToast(res.data?.message || "Selesai.");
      await loadSystemOverview();
    } finally {
      btn.disabled = false;
      btn.textContent = orig;
    }
  }

  async function clearServerCache() {
    const btn = document.getElementById("clearCacheBtn");
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Membersihkan...";
    try {
      const res = await apiPostJson("/api/v1/system/clear-cache", {});
      showToast(res.data?.message || "Cache dibersihkan.");
      await loadSystemOverview();
    } finally {
      btn.disabled = false;
      btn.textContent = orig;
    }
  }

  loadSystemOverview();
</script>
