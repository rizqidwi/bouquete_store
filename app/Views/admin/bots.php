<?php
/** @var string $baseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
  <div>
    <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Otomasi &amp; Monitoring</span>
    <h1 class="font-display text-2xl font-bold text-ink">Daftar Bot Telegram &amp; Jadwal Pengiriman</h1>
    <p class="mt-1 text-xs text-stone-500 sm:text-sm">Pantau status aktif bot backup database &amp; rekap pesanan belum selesai, atur jam pengiriman harian (WIB), dan lakukan uji kirim.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <button id="checkAllBotsBtn" type="button" onclick="checkAllBots()" class="rounded-xl border border-stone-200 bg-card px-4 py-2 text-xs font-bold text-ink hover:border-blush-500">
      Cek Status Semua Bot
    </button>
    <button type="button" onclick="openBotModal()" class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-blush-700">
      + Tambah Bot Telegram
    </button>
  </div>
</div>

<!-- KPI Summary -->
<section id="botsKpiRow" class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4"></section>

<!-- Bot List Cards -->
<section class="mb-6 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
  <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <div>
      <h2 class="text-base font-bold text-ink">Daftar Bot Terkonfigurasi</h2>
      <p class="text-[11px] text-stone-500">Scheduler backup container mengecek jadwal setiap menit berdasarkan waktu <strong>Asia/Jakarta (WIB)</strong>.</p>
    </div>
  </div>
  <div id="botsListWrap" class="grid gap-4 lg:grid-cols-2"></div>
</section>

<!-- Recent Execution & Health Logs -->
<section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
  <div class="mb-3 flex items-center justify-between">
    <h2 class="text-base font-bold text-ink">Riwayat Monitoring &amp; Pengiriman</h2>
    <button type="button" onclick="loadBotsData()" class="rounded-lg border border-stone-200 px-3 py-1 text-xs font-semibold text-stone-600 hover:bg-stone-50">
      Muat Ulang
    </button>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full min-w-[680px] border-collapse text-left text-xs">
      <thead>
        <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
          <th class="whitespace-nowrap p-3 font-semibold">Waktu</th>
          <th class="whitespace-nowrap p-3 font-semibold">Bot</th>
          <th class="whitespace-nowrap p-3 font-semibold">Aktivitas</th>
          <th class="whitespace-nowrap p-3 font-semibold">Status</th>
          <th class="whitespace-nowrap p-3 font-semibold">Keterangan</th>
        </tr>
      </thead>
      <tbody id="botLogsBody" class="divide-y divide-stone-100"></tbody>
    </table>
  </div>
  <div id="botLogsPagination"></div>
</section>

<!-- Modal Tambah / Edit Bot -->
<div id="botFormModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
  <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
    <div class="mb-4 flex items-center justify-between border-b border-stone-100 pb-3">
      <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-blush-600">Konfigurasi Bot</span>
        <h2 id="bfModalTitle" class="font-display text-lg font-bold text-ink">Tambah Bot Telegram</h2>
      </div>
      <button type="button" onclick="closeBotModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
    </div>

    <div id="bfPresetWrap" class="mb-4 flex flex-wrap gap-2">
      <button type="button" onclick="applyBotPreset('DB_BACKUP')" class="rounded-lg border border-stone-200 bg-stone-50 px-3 py-1.5 text-[11px] font-semibold text-ink hover:border-blush-500">
        Preset: Bot Backup Database
      </button>
      <button type="button" onclick="applyBotPreset('ORDER_RECAP')" class="rounded-lg border border-stone-200 bg-stone-50 px-3 py-1.5 text-[11px] font-semibold text-ink hover:border-blush-500">
        Preset: Bot Rekap Pesanan
      </button>
    </div>

    <input id="bfId" type="hidden" value="0" />
    <div class="space-y-3.5 text-xs">
      <div class="grid gap-3 sm:grid-cols-2">
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Nama Bot *</label>
          <input id="bfName" type="text" placeholder="Contoh: Bot Rekap Pesanan" class="w-full rounded-xl border border-stone-200 bg-card px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Username Bot (Opsional)</label>
          <input id="bfUsername" type="text" placeholder="bbsrekap_system_bot" class="w-full rounded-xl border border-stone-200 bg-card px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>
      </div>

      <div class="grid gap-3 sm:grid-cols-2">
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Fungsi Otomatis *</label>
          <select id="bfPurpose" onchange="onPurposeChange()" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2.5 text-xs font-semibold outline-none focus:border-blush-500">
            <option value="ORDER_RECAP">Rekap Pesanan Belum Selesai</option>
            <option value="DB_BACKUP">Backup Database (.sql.gz)</option>
          </select>
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Jam Kirim Harian (WIB) *</label>
          <input id="bfSendTime" type="time" value="08:00" class="w-full rounded-xl border border-stone-200 bg-card px-3.5 py-2 text-sm font-bold outline-none focus:border-blush-500" />
        </div>
      </div>

      <div>
        <label class="mb-1 block font-semibold text-stone-600">HTTP API Token (dari @BotFather) <span id="bfTokenRequiredMark">*</span></label>
        <input id="bfToken" type="password" autocomplete="off" placeholder="Contoh: 123456789:AAF..." class="w-full rounded-xl border border-stone-200 bg-card px-3.5 py-2.5 font-mono text-xs outline-none focus:border-blush-500" />
        <p id="bfTokenHint" class="mt-1 text-[11px] text-stone-500">Token disimpan aman di database dan tidak ditampilkan penuh.</p>
      </div>

      <div>
        <div class="mb-1 flex items-center justify-between gap-2">
          <label class="font-semibold text-stone-600">Chat ID Tujuan *</label>
          <button type="button" onclick="discoverBotChats()" class="rounded-lg border border-blush-200 bg-blush-50 px-2.5 py-1 text-[11px] font-bold text-blush-700 hover:bg-blush-100">
            Ambil Chat ID dari Bot
          </button>
        </div>
        <input id="bfChatId" type="text" placeholder="Contoh: 123456789 atau -100..." class="w-full rounded-xl border border-stone-200 bg-card px-3.5 py-2.5 font-mono text-xs outline-none focus:border-blush-500" />
        <div id="bfChatCandidates" class="mt-2 hidden flex-wrap gap-1.5"></div>
        <p class="mt-1 text-[11px] text-stone-500">Kirim pesan <code>/start</code> ke bot Telegram Anda terlebih dahulu sebelum klik <em>Ambil Chat ID dari Bot</em>.</p>
      </div>

      <label class="flex items-center gap-2 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 font-semibold text-ink">
        <input id="bfActive" type="checkbox" checked class="h-4 w-4 rounded accent-blush-600" />
        <span>Aktifkan pengiriman otomatis sesuai jadwal harian</span>
      </label>
    </div>

    <div class="mt-5 flex gap-2.5">
      <button type="button" onclick="closeBotModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">Batal</button>
      <button id="bfSaveBtn" type="button" onclick="saveBotConfig()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan &amp; Cek Koneksi</button>
    </div>
  </div>
</div>

<script>
  let botsCache = [];
  let logsCache = [];

  function escapeHtml(str) {
    return String(str ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  async function loadBotsData() {
    const state = renderAdminLayoutShell("bots");
    if (!state) return;

    const res = await fetch(`${BASE_URL}/api/v1/bots`, {
      headers: { "X-CSRF-Token": window.__CSRF_TOKEN__ || "" }
    });
    const data = await res.json().catch(() => ({ ok: false }));
    if (!res.ok || !data.ok) {
      return showToast(data.message || "Gagal memuat data bot Telegram.");
    }
    botsCache = data.bots || [];
    logsCache = data.logs || [];
    renderBotsPage();
  }

  function renderBotsPage() {
    const total = botsCache.length;
    const healthy = botsCache.filter(b => b.is_active && b.last_status === "OK").length;
    const errorCount = botsCache.filter(b => b.is_active && b.last_status === "ERROR").length;
    const lastSuccess = botsCache.filter(b => b.last_run_status === "SUCCESS").length;

    document.getElementById("botsKpiRow").innerHTML = `
      <div class="rounded-2xl border border-stone-200 bg-card p-4 shadow-sm">
        <div class="text-xs font-semibold text-stone-500">Total Bot Terdaftar</div>
        <div class="mt-1 text-2xl font-extrabold text-ink">${total}</div>
      </div>
      <div class="rounded-2xl border border-sage-200 bg-sage-50 p-4 shadow-sm">
        <div class="text-xs font-semibold text-sage-700">Bot Aktif &amp; Normal</div>
        <div class="mt-1 text-2xl font-extrabold text-sage-700">${healthy}</div>
      </div>
      <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 shadow-sm">
        <div class="text-xs font-semibold text-rose-700">Perlu Perhatian (Error)</div>
        <div class="mt-1 text-2xl font-extrabold text-rose-700">${errorCount}</div>
      </div>
      <div class="rounded-2xl border border-blush-200 bg-blush-50/70 p-4 shadow-sm">
        <div class="text-xs font-semibold text-blush-700">Pengiriman Terakhir Sukses</div>
        <div class="mt-1 text-2xl font-extrabold text-blush-700">${lastSuccess}</div>
      </div>
    `;

    const wrap = document.getElementById("botsListWrap");
    if (!botsCache.length) {
      wrap.innerHTML = `
        <div class="col-span-full rounded-2xl border border-dashed border-stone-300 p-8 text-center text-xs text-stone-500">
          Belum ada bot Telegram yang dikonfigurasi. Klik <strong>+ Tambah Bot Telegram</strong> untuk menambahkan Bot Backup Database atau Bot Rekap Pesanan.
        </div>
      `;
    } else {
      wrap.innerHTML = botsCache.map(b => {
        const purposeLabel = b.purpose === "DB_BACKUP" ? "Backup Database (.sql.gz)" : "Rekap Pesanan Belum Selesai";
        const purposeCls = b.purpose === "DB_BACKUP" ? "bg-amber-100 text-amber-800" : "bg-blush-100 text-blush-700";

        let statusBadge = `<span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-[10px] font-bold text-stone-600">Belum Dicek</span>`;
        if (!b.is_active) {
          statusBadge = `<span class="rounded-full bg-stone-200 px-2.5 py-0.5 text-[10px] font-bold text-stone-600">Nonaktif</span>`;
        } else if (b.last_status === "OK") {
          statusBadge = `<span class="rounded-full bg-sage-100 px-2.5 py-0.5 text-[10px] font-bold text-sage-700">● Aktif &amp; Normal</span>`;
        } else if (b.last_status === "ERROR") {
          statusBadge = `<span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold text-rose-700">✕ Bermasalah</span>`;
        }

        const runBadge = b.last_run_status === "SUCCESS"
          ? `<span class="font-bold text-sage-700">SUKSES</span>`
          : b.last_run_status === "FAILED"
            ? `<span class="font-bold text-rose-700">GAGAL</span>`
            : `<span class="text-stone-400">Belum pernah jalan</span>`;

        return `
          <article class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-card p-4 shadow-sm">
            <div>
              <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                  <div class="flex flex-wrap items-center gap-1.5">
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${purposeCls}">${purposeLabel}</span>
                    ${statusBadge}
                  </div>
                  <h3 class="mt-2 text-base font-bold text-ink">${escapeHtml(b.name)}</h3>
                  <div class="text-xs text-stone-500">
                    ${b.bot_username ? `@${escapeHtml(b.bot_username)}` : "Username belum terdeteksi"} • Token: <code class="font-mono text-[11px]">${escapeHtml(b.token_masked || "-")}</code>
                  </div>
                </div>
                <div class="rounded-xl border border-stone-200 bg-cream px-3 py-1.5 text-center">
                  <div class="text-[10px] font-semibold text-stone-500">Jam Kirim</div>
                  <div class="font-mono text-sm font-extrabold text-blush-700">${escapeHtml(b.send_time)} WIB</div>
                </div>
              </div>

              <div class="mt-3 space-y-1.5 rounded-xl border border-stone-100 bg-stone-50/70 p-3 text-[11px] text-stone-600">
                <div class="flex justify-between gap-2">
                  <span>Chat ID Tujuan:</span>
                  <strong class="font-mono text-ink">${escapeHtml(b.chat_id || "Belum diisi")}</strong>
                </div>
                <div class="flex justify-between gap-2">
                  <span>Cek Kesehatan Terakhir:</span>
                  <span class="text-right">${escapeHtml(b.last_health_at || "-")}</span>
                </div>
                ${b.last_health_msg ? `<div class="text-[11px] text-stone-500">Info: ${escapeHtml(b.last_health_msg)}</div>` : ""}
                <div class="flex justify-between gap-2 border-t border-stone-200/70 pt-1.5">
                  <span>Pengiriman Terakhir:</span>
                  <span>${runBadge} ${b.last_run_at ? `(${escapeHtml(b.last_run_at)})` : ""}</span>
                </div>
                ${b.last_run_message ? `<div class="text-[11px] text-stone-500">${escapeHtml(b.last_run_message)}</div>` : ""}
              </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-1.5 border-t border-stone-100 pt-3">
              <button type="button" onclick="checkSingleBot(${b.id})" class="rounded-lg border border-stone-200 bg-card px-2.5 py-1.5 text-[11px] font-semibold text-ink hover:border-blush-500">
                Cek Status
              </button>
              <button type="button" onclick="runBotNow(${b.id})" class="rounded-lg bg-sage-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-sage-700">
                ${b.purpose === "DB_BACKUP" ? "Kirim Backup Sekarang" : "Kirim Rekap Sekarang"}
              </button>
              <button type="button" onclick="openBotModal(${b.id})" class="rounded-lg border border-stone-200 bg-card px-2.5 py-1.5 text-[11px] font-semibold text-ink hover:border-blush-500">
                Edit &amp; Jadwal
              </button>
              <button type="button" onclick="deleteBot(${b.id})" class="ml-auto rounded-lg border border-stone-200 px-2.5 py-1.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">
                Hapus
              </button>
            </div>
          </article>
        `;
      }).join("");
    }

    renderBotLogs();
  }

  function renderBotLogs() {
    const tbody = document.getElementById("botLogsBody");
    const pagWrap = document.getElementById("botLogsPagination");
    if (!logsCache.length) {
      tbody.innerHTML = `<tr><td colspan="5" class="p-6 text-center text-stone-500">Belum ada riwayat aktivitas bot.</td></tr>`;
      pagWrap.innerHTML = "";
      return;
    }

    const pg = paginateRows("admin_bot_logs", logsCache, 10);
    tbody.innerHTML = pg.items.map(l => `
      <tr class="hover:bg-stone-50">
        <td class="whitespace-nowrap p-3 font-mono text-[11px] text-stone-500">${escapeHtml(l.created_at)}</td>
        <td class="whitespace-nowrap p-3 font-bold text-ink">${escapeHtml(l.bot_name)}</td>
        <td class="whitespace-nowrap p-3 font-semibold text-stone-600">${escapeHtml(l.event_type)}</td>
        <td class="whitespace-nowrap p-3">
          <span class="rounded-full px-2 py-0.5 text-[10px] font-bold ${l.status === "OK" ? "bg-sage-100 text-sage-700" : "bg-rose-100 text-rose-700"}">
            ${escapeHtml(l.status)}
          </span>
        </td>
        <td class="p-3 text-stone-600">${escapeHtml(l.message)}</td>
      </tr>
    `).join("");
    pagWrap.innerHTML = renderPaginationControls("admin_bot_logs", pg, "renderBotLogs");
  }

  function onPurposeChange() {
    const id = Number(document.getElementById("bfId").value || 0);
    if (id === 0) {
      const p = document.getElementById("bfPurpose").value;
      document.getElementById("bfSendTime").value = p === "DB_BACKUP" ? "02:00" : "08:00";
    }
  }

  function applyBotPreset(preset) {
    if (preset === "DB_BACKUP") {
      document.getElementById("bfName").value = "Bot Backup Database";
      document.getElementById("bfUsername").value = "bbs_system_bot";
      document.getElementById("bfPurpose").value = "DB_BACKUP";
      document.getElementById("bfSendTime").value = "02:00";
    } else {
      document.getElementById("bfName").value = "Bot Rekap Pesanan Harian";
      document.getElementById("bfUsername").value = "bbsrekap_system_bot";
      document.getElementById("bfPurpose").value = "ORDER_RECAP";
      document.getElementById("bfSendTime").value = "08:00";
    }
  }

  function openBotModal(id = 0) {
    const existing = id ? botsCache.find(b => b.id === id) : null;
    document.getElementById("bfId").value = existing ? String(existing.id) : "0";
    document.getElementById("bfModalTitle").textContent = existing ? "Edit Konfigurasi Bot" : "Tambah Bot Telegram";
    document.getElementById("bfPresetWrap").classList.toggle("hidden", !!existing);

    document.getElementById("bfName").value = existing ? existing.name : "";
    document.getElementById("bfUsername").value = existing ? existing.bot_username : "";
    document.getElementById("bfPurpose").value = existing ? existing.purpose : "ORDER_RECAP";
    document.getElementById("bfSendTime").value = existing ? existing.send_time : "08:00";
    document.getElementById("bfToken").value = "";
    document.getElementById("bfTokenRequiredMark").textContent = existing ? "(opsional)" : "*";
    document.getElementById("bfTokenHint").textContent = existing
      ? `Token tersimpan: ${existing.token_masked || "-"}. Kosongkan jika tidak ingin mengganti token.`
      : "Masukkan HTTP API Token dari @BotFather.";
    document.getElementById("bfChatId").value = existing ? existing.chat_id : "";
    document.getElementById("bfActive").checked = existing ? !!existing.is_active : true;

    const cand = document.getElementById("bfChatCandidates");
    cand.innerHTML = "";
    cand.classList.add("hidden");

    const modal = document.getElementById("botFormModal");
    modal.classList.remove("hidden");
    modal.classList.add("flex");
  }

  function closeBotModal() {
    const modal = document.getElementById("botFormModal");
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  }

  async function discoverBotChats() {
    const botId = Number(document.getElementById("bfId").value || 0);
    const token = document.getElementById("bfToken").value.trim();
    if (!token && botId === 0) {
      return showToast("Isi Token Bot terlebih dahulu.");
    }

    const res = await apiPostJson("/api/v1/bots/discover-chats", { bot_id: botId, bot_token: token });
    if (!res.ok) {
      return showToast(res.data?.message || "Gagal mengambil daftar chat.");
    }

    const chats = res.data.chats || [];
    const wrap = document.getElementById("bfChatCandidates");
    if (!chats.length) {
      wrap.classList.add("hidden");
      return showToast(res.data.message);
    }

    wrap.innerHTML = chats.map(c => `
      <button type="button" onclick="selectDiscoveredChat('${escapeHtml(c.chat_id)}')"
        class="rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-[11px] font-semibold text-ink hover:border-blush-500">
        ${escapeHtml(c.label)} (${escapeHtml(c.type)}) • <span class="font-mono text-blush-700">${escapeHtml(c.chat_id)}</span>
      </button>
    `).join("");
    wrap.classList.remove("hidden");
    wrap.classList.add("flex");
    showToast("Pilih Chat ID yang muncul di bawah input.");
  }

  function selectDiscoveredChat(cid) {
    document.getElementById("bfChatId").value = cid;
    showToast(`Chat ID ${cid} dipilih.`);
  }

  async function saveBotConfig() {
    const btn = document.getElementById("bfSaveBtn");
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Menyimpan...";

    try {
      const res = await apiPostJson("/api/v1/bots", {
        id: Number(document.getElementById("bfId").value || 0),
        name: document.getElementById("bfName").value.trim(),
        bot_username: document.getElementById("bfUsername").value.trim(),
        purpose: document.getElementById("bfPurpose").value,
        send_time: document.getElementById("bfSendTime").value,
        bot_token: document.getElementById("bfToken").value.trim(),
        chat_id: document.getElementById("bfChatId").value.trim(),
        is_active: document.getElementById("bfActive").checked
      });
      if (!res.ok) {
        return showToast(res.data?.message || "Gagal menyimpan konfigurasi bot.");
      }
      closeBotModal();
      showToast(res.data.health ? `${res.data.message} (${res.data.health.message})` : res.data.message);
      await loadBotsData();
    } finally {
      btn.disabled = false;
      btn.textContent = orig;
    }
  }

  async function checkSingleBot(id) {
    showToast("Memeriksa koneksi bot ke Telegram...");
    const res = await apiPostJson(`/api/v1/bots/${id}/check`, {});
    showToast(res.data?.message || (res.ok ? "Bot aktif." : "Gagal cek bot."));
    await loadBotsData();
  }

  async function checkAllBots() {
    const btn = document.getElementById("checkAllBotsBtn");
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Memeriksa...";
    try {
      const res = await apiPostJson("/api/v1/bots/check-all", {});
      showToast(res.data?.message || "Pemeriksaan selesai.");
      await loadBotsData();
    } finally {
      btn.disabled = false;
      btn.textContent = orig;
    }
  }

  async function runBotNow(id) {
    showToast("Mengirim ke Telegram...");
    const res = await apiPostJson(`/api/v1/bots/${id}/run`, {});
    showToast(res.data?.message || (res.ok ? "Berhasil dikirim." : "Gagal mengirim."));
    await loadBotsData();
  }

  async function deleteBot(id) {
    if (!confirm("Hapus konfigurasi bot Telegram ini?")) return;
    const res = await apiPostJson(`/api/v1/bots/${id}/delete`, {});
    showToast(res.data?.message || "Bot dihapus.");
    await loadBotsData();
  }

  loadBotsData();
</script>
