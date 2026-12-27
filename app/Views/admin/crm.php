<?php
/** @var string $baseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Customer Relationship Management</span>
          <h1 id="crmTitle" class="font-display text-2xl font-bold text-ink">Data Pelanggan</h1>
          <p id="crmSubtitle" class="mt-1 text-xs text-stone-500 sm:text-sm">Kelola profil pelanggan, pengingat momen penting, follow-up WhatsApp, dan voucher loyalitas.</p>
        </div>
        <button id="addCustBtn" onclick="openAddCustomerModal()" class="rounded-xl bg-blush-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-blush-700">
          + Tambah Pelanggan
        </button>
      </div>

      <div id="crmTabBar" class="mb-6 flex flex-wrap gap-2"></div>
      <div id="crmContentArea" class="space-y-6"></div>
    

  <!-- Modal Profil Pelanggan 360 -->
  <div id="custDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-start justify-between gap-3 border-b border-stone-100 pb-3">
        <div>
          <span id="cdSegmentBadge" class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold"></span>
          <h2 id="cdName" class="mt-1 font-display text-xl font-bold text-ink"></h2>
          <div id="cdMeta" class="text-xs text-stone-500"></div>
        </div>
        <button onclick="closeCustDetailModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
      </div>

      <div id="cdBody" class="space-y-5 text-xs"></div>
    </div>
  </div>

  <!-- Modal Tambah Pelanggan Manual -->
  <div id="addCustomerModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between">
        <h2 class="font-display text-lg font-bold text-ink">Tambah Pelanggan Baru</h2>
        <button onclick="closeAddCustomerModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500">Tutup</button>
      </div>
      <div class="space-y-3 text-xs">
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Nama Pelanggan *</label>
          <input id="ncName" type="text" placeholder="Contoh: Aulia Rahman" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">No. WhatsApp *</label>
          <input id="ncWa" type="text" placeholder="0812..." class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Catatan Preferensi (Untuk Florist)</label>
          <textarea id="ncNotes" rows="2" placeholder="Warna favorit, alergi bunga, dll." class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm"></textarea>
        </div>
        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Momen Penting (Opsional)</label>
            <input id="ncOccLabel" type="text" placeholder="Ulang Tahun / Wisuda" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
          </div>
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Tanggal Momen</label>
            <input id="ncOccDate" type="date" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
          </div>
        </div>
      </div>
      <div class="mt-5 flex gap-2.5">
        <button onclick="closeAddCustomerModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600">Batal</button>
        <button onclick="saveNewCustomer()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan Pelanggan</button>
      </div>
    </div>
  </div>

  <!-- Modal Preview & Cetak Kartu Voucher -->
  <div id="voucherPrintModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div id="voucherPrintModalInner" class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 pb-3">
        <div>
          <span class="text-[11px] font-bold uppercase tracking-wider text-blush-600">Cetak Kartu Promo</span>
          <h2 class="font-display text-lg font-bold text-ink">Preview Kartu Voucher</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" onclick="window.print()" class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white hover:bg-blush-700">
            Cetak Kartu Voucher
          </button>
          <button type="button" onclick="closeVoucherPrintModal()" class="rounded-xl border border-stone-200 px-3 py-2 text-xs font-semibold text-stone-600 hover:bg-stone-50">
            Tutup
          </button>
        </div>
      </div>

      <div class="mb-4 grid gap-3 rounded-2xl border border-stone-200 bg-stone-50 p-3.5 text-xs sm:grid-cols-3">
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Ditujukan Untuk (Opsional)</label>
          <input id="vpRecipient" type="text" placeholder="Contoh: Kak Nadia Kusuma" oninput="renderVoucherPrintCards()"
            class="w-full rounded-xl border border-stone-200 bg-card px-3 py-1.5 text-xs outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Catatan Tambahan (Opsional)</label>
          <input id="vpNote" type="text" placeholder="Tunjukkan kartu/kode saat checkout" oninput="renderVoucherPrintCards()"
            class="w-full rounded-xl border border-stone-200 bg-card px-3 py-1.5 text-xs outline-none focus:border-blush-500" />
        </div>
        <div id="vpCopiesWrap">
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Jumlah Kartu Dicetak</label>
          <select id="vpCopies" onchange="renderVoucherPrintCards()" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-1.5 text-xs font-semibold outline-none focus:border-blush-500">
            <option value="1">1 Kartu</option>
            <option value="2">2 Kartu (1 Halaman)</option>
            <option value="4">4 Kartu (Grid A4)</option>
          </select>
        </div>
      </div>

      <div class="rounded-2xl border border-stone-200 bg-cream/70 p-4">
        <div id="voucherPrintArea" class="grid gap-4 sm:grid-cols-2"></div>
      </div>
    </div>
  </div>

  <!-- Modal Tambah / Edit Voucher -->
  <div id="voucherFormModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between border-b border-stone-100 pb-3">
        <div>
          <span class="text-[11px] font-bold uppercase tracking-wider text-blush-600">Manajemen Promo</span>
          <h2 id="vfModalTitle" class="font-display text-lg font-bold text-ink">Tambah Voucher Baru</h2>
        </div>
        <button type="button" onclick="closeVoucherFormModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
      </div>

      <div class="grid gap-3 text-xs sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Kode Voucher *</label>
          <input id="vCode" type="text" placeholder="Contoh: WISUDA15" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 uppercase outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Nama Promo</label>
          <input id="vTitle" type="text" placeholder="Contoh: Diskon Wisuda 15%" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Tipe Diskon</label>
          <select id="vType" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500">
            <option value="PERCENT">Diskon Persentase (%)</option>
            <option value="FIXED">Potongan Nominal (Rp)</option>
          </select>
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Nilai Diskon *</label>
          <input id="vVal" type="number" min="1" placeholder="10 atau 25000" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Minimal Pembelian (Rp)</label>
          <input id="vMin" type="number" min="0" step="5000" value="100000" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Minimal Jumlah Item (Qty)</label>
          <input id="vMinQty" type="number" min="1" step="1" value="1" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Target Segmen Pelanggan</label>
          <select id="vSegment" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500">
            <option value="ALL">Semua Pelanggan</option>
            <option value="VIP">Khusus VIP</option>
            <option value="Repeat Buyer">Repeat Buyer</option>
          </select>
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Mulai Berlaku (Tanggal &amp; Waktu)</label>
          <input id="vStartAt" type="datetime-local" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block text-[11px] font-semibold text-stone-600">Berakhir Pada (Tanggal &amp; Waktu)</label>
          <input id="vEndAt" type="datetime-local" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <p class="sm:col-span-2 text-[11px] text-stone-500">Kosongkan tanggal &amp; waktu jika voucher berlaku tanpa batas periode.</p>
      </div>

      <div class="mt-5 flex gap-2.5">
        <button type="button" onclick="closeVoucherFormModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">Batal</button>
        <button type="button" id="vfSaveBtn" onclick="saveVoucher()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan Voucher</button>
      </div>
    </div>
  </div>

  <script>
    const CRM_TABS = [
      { id: "customers", label: "Data Pelanggan", subtitle: "Profil pelanggan 360, segmentasi otomatis, preferensi florist, dan histori pesanan." },
      { id: "reminders", label: "Momen & Follow-Up WA", subtitle: "Pengingat momen penting pelanggan, follow-up pelunasan, dan after-sales H+1." },
      { id: "vouchers", label: "Voucher & Loyalitas", subtitle: "Atur kode promo repeat order dan perolehan poin belanja pelanggan." }
    ];

    const urlParams = new URLSearchParams(window.location.search);
    let activeTab = urlParams.get("tab") || "customers";
    if (!CRM_TABS.some(t => t.id === activeTab)) activeTab = "customers";

    let segmentFilter = "ALL";
    let custSearch = "";
    let activeDetailCustId = null;

    function todayLocalIso() {
      const now = new Date();
      const y = now.getFullYear();
      const m = String(now.getMonth() + 1).padStart(2, "0");
      const d = String(now.getDate()).padStart(2, "0");
      return `${y}-${m}-${d}`;
    }

    function daysUntilDate(isoDate) {
      const now = new Date();
      const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      const target = new Date(isoDate + "T00:00:00");
      return Math.round((target - today) / (1000 * 60 * 60 * 24));
    }

    function initCrm() {
      const state = renderAdminLayoutShell("crm", activeTab);
      if (!state) return;

      const meta = CRM_TABS.find(t => t.id === activeTab) || CRM_TABS[0];
      document.getElementById("crmTitle").textContent = meta.label;
      document.getElementById("crmSubtitle").textContent = meta.subtitle;
      document.getElementById("addCustBtn").classList.toggle("hidden", activeTab !== "customers");

      document.getElementById("crmTabBar").innerHTML = CRM_TABS.map(t => `
        <button type="button" onclick="switchCrmTab('${t.id}')" class="rounded-full px-4 py-2 text-xs font-bold transition ${
          activeTab === t.id ? "bg-ink text-card" : "border border-stone-200 bg-card text-stone-600 hover:border-blush-500"
        }">${t.label}</button>
      `).join("");

      const area = document.getElementById("crmContentArea");
      if (activeTab === "customers") renderCustomersTab(state, area);
      else if (activeTab === "reminders") renderRemindersTab(state, area);
      else renderVouchersTab(state, area);
    }

    function switchCrmTab(tabId) {
      activeTab = tabId;
      window.history.replaceState(null, "", `?tab=${tabId}`);
      initCrm();
    }

    // TAB 1: DATA PELANGGAN
    function renderCustomersTab(state, area) {
      const list = getCustomerAnalytics(state);
      const vipCount = list.filter(c => c.segment === "VIP").length;
      const repeatCount = list.filter(c => c.segment === "Repeat Buyer").length;
      const newCount = list.filter(c => c.segment === "Baru").length;
      const totalLtv = list.reduce((a, b) => a + b.totalSpent, 0);

      const q = custSearch.trim().toLowerCase();
      const filtered = list.filter(c => {
        const matchSeg = segmentFilter === "ALL" || c.segment === segmentFilter;
        const matchQ = !q || c.name.toLowerCase().includes(q) || c.wa.includes(q);
        return matchSeg && matchQ;
      });
      const custPaging = paginateRows("crm_customers", filtered, 5);

      area.innerHTML = `
        <div class="grid gap-4 sm:grid-cols-4">
          <div class="rounded-2xl border border-stone-200 bg-card p-4">
            <div class="text-xs font-semibold text-stone-500">Total Pelanggan</div>
            <div class="mt-1 text-2xl font-extrabold text-ink">${list.length}</div>
          </div>
          <div class="rounded-2xl border border-blush-200 bg-blush-50/70 p-4">
            <div class="text-xs font-semibold text-blush-700">Pelanggan VIP</div>
            <div class="mt-1 text-2xl font-extrabold text-blush-700">${vipCount}</div>
          </div>
          <div class="rounded-2xl border border-sage-100 bg-sage-50/70 p-4">
            <div class="text-xs font-semibold text-sage-700">Repeat Buyer &amp; Baru</div>
            <div class="mt-1 text-sm font-bold text-sage-700">${repeatCount} Repeat • ${newCount} Baru</div>
          </div>
          <div class="rounded-2xl border border-stone-200 bg-card p-4">
            <div class="text-xs font-semibold text-stone-500">Akumulasi Belanja</div>
            <div class="mt-1 text-xl font-extrabold text-ink">${formatRp(totalLtv)}</div>
          </div>
        </div>

        <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-4 shadow-sm sm:p-5">
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1.5">
              ${["ALL", "VIP", "Repeat Buyer", "Baru"].map(seg => `
                <button onclick="setSegmentFilter('${seg}')" class="rounded-full px-3 py-1 text-xs font-semibold ${
                  segmentFilter === seg ? "bg-ink text-card" : "border border-stone-200 text-stone-600 hover:border-blush-500"
                }">${seg === "ALL" ? "Semua Segmen" : seg}</button>
              `).join("")}
            </div>
            <input type="search" value="${custSearch}" oninput="onCustSearch(this.value)" placeholder="Cari nama / nomor WA..."
              class="w-full rounded-xl border border-stone-200 px-3 py-1.5 text-xs outline-none focus:border-blush-500 sm:w-60" />
          </div>

          <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat kolom lengkap →</p>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[740px] border-collapse text-left text-xs">
              <thead>
                <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                  <th class="whitespace-nowrap p-3">Pelanggan</th>
                  <th class="whitespace-nowrap p-3">Segmen</th>
                  <th class="whitespace-nowrap p-3">Order &amp; Selera</th>
                  <th class="whitespace-nowrap p-3 text-right">Total Belanja</th>
                  <th class="whitespace-nowrap p-3 text-center">Poin</th>
                  <th class="whitespace-nowrap p-3">Momen Terdekat</th>
                  <th class="whitespace-nowrap p-3">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-100">
                ${custPaging.items.length ? custPaging.items.map(c => {
                  const segCls = c.segment === "VIP"
                    ? "bg-blush-100 text-blush-700"
                    : c.segment === "Repeat Buyer" ? "bg-sage-100 text-sage-700" : "bg-stone-100 text-stone-700";
                  const nextOcc = (c.occasions || []).slice().sort((a, b) => a.date.localeCompare(b.date))[0];
                  return `
                    <tr class="hover:bg-stone-50">
                      <td class="p-3">
                        <div class="font-bold text-ink">${c.name}</div>
                        <div class="text-[11px] text-stone-500">${c.wa}</div>
                      </td>
                      <td class="p-3"><span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${segCls}">${c.segment}</span></td>
                      <td class="p-3">
                        <div class="font-semibold">${c.orderCount}x order</div>
                        <div class="text-[11px] text-stone-500">${c.preferenceSummary}</div>
                      </td>
                      <td class="p-3 text-right font-bold text-blush-700">${formatRp(c.totalSpent)}</td>
                      <td class="p-3 text-center font-bold">${c.points || 0}</td>
                      <td class="p-3">
                        ${nextOcc ? `<div class="font-semibold">${nextOcc.label}</div><div class="text-[11px] text-stone-500">${nextOcc.date}</div>` : `<span class="text-stone-400">-</span>`}
                      </td>
                      <td class="p-3">
                        <div class="flex gap-1.5">
                          <button onclick="openCustDetail('${c.id}')" class="rounded-lg border border-stone-200 px-2.5 py-1 font-semibold hover:border-blush-500">Profil 360</button>
                          <a href="https://wa.me/${c.cleanWa}" target="_blank" rel="noopener" class="rounded-lg bg-sage-600 px-2.5 py-1 font-bold text-white hover:bg-sage-700">Chat WA</a>
                        </div>
                      </td>
                    </tr>
                  `;
                }).join("") : `<tr><td colspan="7" class="p-6 text-center text-stone-500">Tidak ada pelanggan ditemukan.</td></tr>`}
              </tbody>
            </table>
          </div>
          ${renderPaginationControls("crm_customers", custPaging, "initCrm")}
        </section>
      `;
    }

    function setSegmentFilter(seg) { segmentFilter = seg; setTablePage("crm_customers", 1); initCrm(); }
    function onCustSearch(val) { custSearch = val; setTablePage("crm_customers", 1); initCrm(); }

    function openCustDetail(custId) {
      activeDetailCustId = custId;
      const state = loadStore();
      const c = getCustomerAnalytics(state).find(x => x.id === custId);
      if (!c) return;

      const segCls = c.segment === "VIP" ? "bg-blush-100 text-blush-700" : c.segment === "Repeat Buyer" ? "bg-sage-100 text-sage-700" : "bg-stone-100 text-stone-700";
      document.getElementById("cdSegmentBadge").className = `inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold ${segCls}`;
      document.getElementById("cdSegmentBadge").textContent = c.segment;
      document.getElementById("cdName").textContent = c.name;
      document.getElementById("cdMeta").textContent = `${c.wa} • ${c.orderCount}x Order • Total ${formatRp(c.totalSpent)} • ${c.points || 0} Poin`;

      document.getElementById("cdBody").innerHTML = `
        <div>
          <label class="mb-1 block font-bold text-ink">Catatan Preferensi (Untuk Florist &amp; Admin)</label>
          <div class="flex gap-2">
            <textarea id="cdNotesInput" rows="2" class="flex-1 rounded-xl border border-stone-200 px-3 py-2 text-xs">${c.notes || ""}</textarea>
            <button onclick="saveCustNotes('${c.id}')" class="rounded-xl bg-blush-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blush-700">Simpan</button>
          </div>
        </div>

        <div class="rounded-2xl border border-stone-200 bg-cream/60 p-4">
          <div class="mb-2 font-bold text-ink">Momen &amp; Tanggal Penting</div>
          <div class="mb-3 space-y-1.5">
            ${(c.occasions || []).length ? c.occasions.map(oc => `
              <div class="flex items-center justify-between rounded-xl bg-card px-3 py-2">
                <span><strong>${oc.label}</strong> — ${oc.date}</span>
                <button onclick="deleteCustOccasion('${c.id}', '${oc.id}')" class="text-rose-600 hover:underline">Hapus</button>
              </div>
            `).join("") : `<div class="text-stone-500">Belum ada momen tersimpan.</div>`}
          </div>
          <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
            <input id="cdOccLabel" type="text" placeholder="Nama momen (Anniversary)" class="rounded-xl border border-stone-200 bg-card px-3 py-1.5 text-xs" />
            <input id="cdOccDate" type="date" class="rounded-xl border border-stone-200 bg-card px-3 py-1.5 text-xs" />
            <button onclick="addCustOccasion('${c.id}')" class="rounded-xl bg-ink px-3 py-1.5 text-xs font-bold text-card">+ Tambah Momen</button>
          </div>
        </div>

        <div>
          <div class="mb-2 font-bold text-ink">Riwayat Pesanan (${c.orders.length})</div>
          <div class="space-y-2">
            ${c.orders.length ? c.orders.map(o => `
              <div class="rounded-xl border border-stone-200 p-3">
                <div class="flex justify-between font-bold">
                  <span>${o.orderCode} (${o.createdAt})</span>
                  <span class="text-blush-700">${formatRp(o.totalAmount)}</span>
                </div>
                <div class="mt-1 text-stone-600">${o.items.map(i => `${i.name} (x${i.qty})`).join(", ")}</div>
              </div>
            `).join("") : `<div class="text-stone-400">Belum ada transaksi tercatat.</div>`}
          </div>
        </div>
      `;

      const m = document.getElementById("custDetailModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }

    function closeCustDetailModal() {
      const m = document.getElementById("custDetailModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }

    function saveCustNotes(custId) {
      const state = loadStore();
      const c = state.crm.customers.find(x => x.id === custId);
      if (c) {
        c.notes = document.getElementById("cdNotesInput").value.trim();
        saveStore(state);
        initCrm();
        showToast("Catatan preferensi disimpan!");
      }
    }

    function addCustOccasion(custId) {
      const label = document.getElementById("cdOccLabel").value.trim();
      const date = document.getElementById("cdOccDate").value;
      if (!label || !date) return showToast("Nama momen dan tanggal wajib diisi!");
      const state = loadStore();
      const c = state.crm.customers.find(x => x.id === custId);
      if (c) {
        c.occasions = c.occasions || [];
        c.occasions.push({ id: "OCC-" + Date.now(), label, date });
        saveStore(state);
        openCustDetail(custId);
        initCrm();
        showToast("Momen penting ditambahkan!");
      }
    }

    function deleteCustOccasion(custId, occId) {
      const state = loadStore();
      const c = state.crm.customers.find(x => x.id === custId);
      if (c) {
        c.occasions = (c.occasions || []).filter(x => x.id !== occId);
        saveStore(state);
        openCustDetail(custId);
        initCrm();
      }
    }

    function openAddCustomerModal() {
      const m = document.getElementById("addCustomerModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }
    function closeAddCustomerModal() {
      const m = document.getElementById("addCustomerModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }
    function saveNewCustomer() {
      const name = document.getElementById("ncName").value.trim();
      const wa = document.getElementById("ncWa").value.trim();
      const notes = document.getElementById("ncNotes").value.trim();
      const occLabel = document.getElementById("ncOccLabel").value.trim();
      const occDate = document.getElementById("ncOccDate").value;
      if (!name || !wa) return showToast("Nama & nomor WA wajib diisi!");

      const state = loadStore();
      state.crm.customers.unshift({
        id: "CUST-" + Date.now(),
        name,
        wa,
        notes,
        points: 0,
        lastContactedAt: "",
        occasions: occLabel && occDate ? [{ id: "OCC-" + Date.now(), label: occLabel, date: occDate }] : []
      });
      saveStore(state);
      document.getElementById("ncName").value = "";
      document.getElementById("ncWa").value = "";
      document.getElementById("ncNotes").value = "";
      closeAddCustomerModal();
      initCrm();
      showToast(`Pelanggan "${name}" ditambahkan!`);
    }

    // TAB 2: MOMEN & FOLLOW-UP WA
    function renderRemindersTab(state, area) {
      const customers = getCustomerAnalytics(state);
      const templates = state.crm?.waTemplates || {};
      const storeName = state.storeSetup.storeName;

      const upcomingOccasions = [];
      for (const c of customers) {
        for (const oc of (c.occasions || [])) {
          const diff = daysUntilDate(oc.date);
          if (diff >= -1 && diff <= 30) {
            const msg = (templates.occasionReminder || "")
              .replace("{NAME}", c.name)
              .replace("{OCCASION}", oc.label)
              .replace("{DATE}", oc.date)
              .replace("{STORE}", storeName);
            upcomingOccasions.push({ cust: c, occ: oc, diff, msg });
          }
        }
      }
      upcomingOccasions.sort((a, b) => a.diff - b.diff);

      const needSettlement = (state.orders || []).filter(o => o.dpStatus !== "Dibatalkan" && o.remainingAmount > 0);

      area.innerHTML = `
        <div class="grid items-start gap-6 xl:grid-cols-12">
          <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm xl:col-span-7">
            <div class="mb-4 flex items-center justify-between">
              <div>
                <h2 class="text-base font-bold text-ink">Pengingat Momen Penting (30 Hari Ke Depan)</h2>
                <p class="text-xs text-stone-500">Sapa pelanggan sebelum hari-H agar pesan buket kembali di toko Anda</p>
              </div>
              <span class="rounded-full bg-blush-100 px-3 py-1 text-xs font-bold text-blush-700">${upcomingOccasions.length} Momen</span>
            </div>

            <div class="space-y-3">
              ${upcomingOccasions.length ? upcomingOccasions.map(item => {
                const badgeText = item.diff === 0 ? "Hari Ini" : item.diff < 0 ? `H+${Math.abs(item.diff)}` : `H-${item.diff}`;
                const badgeCls = item.diff <= 3 ? "bg-rose-100 text-rose-700" : item.diff <= 7 ? "bg-amber-100 text-amber-800" : "bg-stone-100 text-stone-700";
                return `
                  <div class="rounded-xl border border-stone-200 p-4 text-xs">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                      <div>
                        <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold ${badgeCls}">${badgeText} • ${item.occ.date}</span>
                        <div class="mt-1 text-sm font-bold text-ink">${item.occ.label} — ${item.cust.name}</div>
                        <div class="text-[11px] text-stone-500">Preferensi: ${item.cust.notes || item.cust.preferenceSummary}</div>
                      </div>
                      <a href="https://wa.me/${item.cust.cleanWa}?text=${encodeURIComponent(item.msg)}" target="_blank" rel="noopener"
                        onclick="markContacted('${item.cust.id}')"
                        class="rounded-xl bg-sage-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-sage-700">
                        Follow-Up WA
                      </a>
                    </div>
                    <div class="mt-2.5 break-words rounded-lg bg-cream p-2.5 font-mono text-[11px] text-stone-700">${item.msg}</div>
                  </div>
                `;
              }).join("") : `<div class="rounded-xl border border-dashed border-stone-300 p-6 text-center text-xs text-stone-500">Belum ada momen pelanggan dalam 30 hari ke depan.</div>`}
            </div>
          </section>

          <div class="min-w-0 space-y-5 xl:col-span-5">
            <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
              <h2 class="mb-3 text-base font-bold text-ink">Pengingat Pelunasan Sisa DP (${needSettlement.length})</h2>
              <div class="space-y-2.5 text-xs">
                ${needSettlement.length ? needSettlement.map(o => {
                  const msg = (templates.settlementReminder || "")
                    .replace("{NAME}", o.customerName)
                    .replace("{ORDER_CODE}", o.orderCode)
                    .replace("{SCHEDULE}", o.schedule)
                    .replace("{REMAINING}", formatRp(o.remainingAmount));
                  return `
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-200 p-3">
                      <div>
                        <div class="font-bold">${o.customerName} (${o.orderCode})</div>
                        <div class="text-[11px] text-stone-500">Jadwal: ${o.schedule} • Sisa: <strong class="text-blush-700">${formatRp(o.remainingAmount)}</strong></div>
                      </div>
                      <a href="https://wa.me/${normalizeWaIntl(o.customerWa)}?text=${encodeURIComponent(msg)}" target="_blank" rel="noopener"
                        class="rounded-lg bg-blush-600 px-3 py-1.5 font-bold text-white hover:bg-blush-700">Kirim WA</a>
                    </div>
                  `;
                }).join("") : `<div class="text-stone-500">Semua pesanan sudah lunas.</div>`}
              </div>
            </section>

            <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
              <h2 class="mb-3 text-base font-bold text-ink">Template Pesan Follow-Up WA</h2>
              <div class="space-y-3 text-xs">
                <div>
                  <label class="mb-1 block font-semibold text-stone-600">Template Pengingat Momen</label>
                  <textarea id="tplOccasion" rows="3" class="w-full rounded-xl border border-stone-200 p-2.5 text-xs">${templates.occasionReminder || ""}</textarea>
                </div>
                <div>
                  <label class="mb-1 block font-semibold text-stone-600">Template Pengingat Pelunasan</label>
                  <textarea id="tplSettlement" rows="2" class="w-full rounded-xl border border-stone-200 p-2.5 text-xs">${templates.settlementReminder || ""}</textarea>
                </div>
                <button onclick="saveWaTemplates()" class="w-full rounded-xl bg-ink py-2.5 text-xs font-bold text-card hover:opacity-90">Simpan Template WA</button>
              </div>
            </section>
          </div>
        </div>
      `;
    }

    function markContacted(custId) {
      const state = loadStore();
      const c = state.crm.customers.find(x => x.id === custId);
      if (c) {
        c.lastContactedAt = todayLocalIso();
        saveStore(state);
      }
    }

    function saveWaTemplates() {
      const state = loadStore();
      state.crm.waTemplates.occasionReminder = document.getElementById("tplOccasion").value.trim();
      state.crm.waTemplates.settlementReminder = document.getElementById("tplSettlement").value.trim();
      saveStore(state);
      initCrm();
      showToast("Template WhatsApp disimpan!");
    }

    // TAB 3: VOUCHER & LOYALITAS
    let editingVoucherId = null;

    function getPeriodBadgeHtml(rangeInfo) {
      if (rangeInfo.status === "ACTIVE") {
        return `<span class="rounded-full bg-sage-100 px-2 py-0.5 text-[10px] font-bold text-sage-700">Berlangsung</span>`;
      }
      if (rangeInfo.status === "UPCOMING") {
        return `<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Terjadwal</span>`;
      }
      if (rangeInfo.status === "EXPIRED") {
        return `<span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700">Berakhir</span>`;
      }
      return `<span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-bold text-stone-600">Tanpa Batas</span>`;
    }

    function renderVouchersTab(state, area) {
      const vouchers = state.crm?.vouchers || [];
      const customers = getCustomerAnalytics(state).sort((a, b) => (b.points || 0) - (a.points || 0));
      const loyaltyRange = checkDateTimeRange(state.crm?.pointsStartAt, state.crm?.pointsEndAt);
      const vPaging = paginateRows("crm_vouchers", vouchers, 5);
      const lPaging = paginateRows("crm_loyalty", customers, 5);

      area.innerHTML = `
        <div class="grid items-start gap-6 lg:grid-cols-12">
          <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm lg:col-span-7">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h2 class="text-base font-bold text-ink">Daftar Kode Voucher Repeat Order</h2>
                <p class="text-[11px] text-stone-500">Kelola kode promo, minimal pembelian, periode berlaku, dan cetak kartu voucher.</p>
              </div>
              <div class="flex flex-wrap gap-2">
                <button type="button" onclick="openAllVouchersPrintModal()" class="rounded-xl border border-stone-200 bg-card px-3 py-1.5 text-xs font-semibold text-ink-soft hover:border-blush-500 hover:text-blush-700">
                  Cetak Semua Aktif
                </button>
                <button type="button" onclick="openVoucherFormModal(null)" class="rounded-xl bg-blush-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-sm hover:bg-blush-700">
                  + Tambah Voucher
                </button>
              </div>
            </div>

            <div class="space-y-2.5">
              ${vPaging.items.length ? vPaging.items.map(v => {
                const rangeInfo = checkDateTimeRange(v.startAt, v.endAt);
                return `
                  <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-200 p-3.5 text-xs">
                    <div>
                      <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-blush-50 px-2.5 py-1 font-mono text-xs font-extrabold text-blush-700">${v.code}</span>
                        <strong class="text-sm text-ink">${v.title}</strong>
                        ${getPeriodBadgeHtml(rangeInfo)}
                      </div>
                      <div class="mt-1 text-[11px] text-stone-500">
                        Potongan: ${v.type === "PERCENT" ? v.value + "%" : formatRp(v.value)} • Min. Pembelian: <strong class="text-ink">${formatVoucherMinPurchase(v)}</strong> • Target: ${v.targetSegment}
                      </div>
                      <div class="mt-0.5 text-[11px] font-medium text-stone-600">
                        Periode: ${rangeInfo.label}
                      </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                      <button onclick="openVoucherPrintModal('${v.id}')" class="rounded-lg border border-blush-200 bg-blush-50 px-2.5 py-1 font-bold text-blush-700 hover:bg-blush-100">Cetak Kartu</button>
                      <button onclick="openVoucherFormModal('${v.id}')" class="rounded-lg border border-stone-200 px-2.5 py-1 font-semibold text-ink-soft hover:border-blush-500">Edit</button>
                      <button onclick="toggleVoucher('${v.id}')" class="rounded-lg px-2.5 py-1 font-bold ${v.isActive ? 'bg-sage-100 text-sage-700' : 'bg-stone-100 text-stone-500'}">
                        ${v.isActive ? "Aktif" : "Nonaktif"}
                      </button>
                      <button onclick="deleteVoucher('${v.id}')" class="rounded-lg border border-stone-200 px-2 py-1 text-rose-600 hover:bg-rose-50">Hapus</button>
                    </div>
                  </div>
                `;
              }).join("") : `<div class="rounded-xl border border-dashed border-stone-300 p-6 text-center text-xs text-stone-500">Belum ada voucher. Klik <strong>+ Tambah Voucher</strong> untuk membuat promo baru.</div>`}
            </div>
            ${renderPaginationControls("crm_vouchers", vPaging, "initCrm")}
          </section>

          <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm lg:col-span-5">
            <div class="mb-3 flex items-center justify-between gap-2">
              <h2 class="text-base font-bold text-ink">Poin Loyalitas Pelanggan</h2>
              ${getPeriodBadgeHtml(loyaltyRange)}
            </div>
            <div class="mb-4 space-y-2.5 rounded-xl border border-stone-200 bg-cream/60 p-3.5 text-xs">
              <div>
                <label class="mb-1 block font-semibold text-stone-600">Aturan Perolehan: 1 Poin per Belanja (Rp)</label>
                <input id="ptsPerInput" type="number" step="5000" value="${state.crm?.pointsPerAmount || 10000}" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 font-bold" />
              </div>
              <div class="grid gap-2 sm:grid-cols-2">
                <div>
                  <label class="mb-1 block text-[10px] font-semibold text-stone-500">Mulai Periode Poin (Tanggal &amp; Waktu)</label>
                  <input id="ptsStartAt" type="datetime-local" value="${state.crm?.pointsStartAt || ""}" class="w-full rounded-xl border border-stone-200 bg-card px-2.5 py-1.5 text-xs" />
                </div>
                <div>
                  <label class="mb-1 block text-[10px] font-semibold text-stone-500">Berakhir Periode Poin (Tanggal &amp; Waktu)</label>
                  <input id="ptsEndAt" type="datetime-local" value="${state.crm?.pointsEndAt || ""}" class="w-full rounded-xl border border-stone-200 bg-card px-2.5 py-1.5 text-xs" />
                </div>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <span class="text-[11px] text-stone-500">Periode: ${loyaltyRange.label}</span>
                <button onclick="savePointsRule()" class="rounded-xl bg-ink px-3.5 py-1.5 font-bold text-card hover:opacity-90">Simpan Aturan</button>
              </div>
            </div>

            <div class="space-y-2 text-xs">
              ${lPaging.items.map(c => `
                <div class="flex items-center justify-between rounded-xl border border-stone-200 px-3.5 py-2.5">
                  <div>
                    <div class="font-bold text-ink">${c.name}</div>
                    <div class="text-[11px] text-stone-500">${c.segment} • ${c.orderCount}x order</div>
                  </div>
                  <span class="rounded-full bg-blush-50 px-3 py-1 font-extrabold text-blush-700">${c.points || 0} Poin</span>
                </div>
              `).join("")}
            </div>
            ${renderPaginationControls("crm_loyalty", lPaging, "initCrm")}
          </section>
        </div>
      `;
    }

    function openVoucherFormModal(id = null) {
      editingVoucherId = id;
      const state = loadStore();
      const v = id ? (state.crm?.vouchers || []).find(x => x.id === id) : null;
      document.getElementById("vfModalTitle").textContent = v ? `Edit Voucher (${v.code})` : "Tambah Voucher Baru";
      document.getElementById("vfSaveBtn").textContent = v ? "Update Voucher" : "Simpan Voucher";
      document.getElementById("vCode").value = v ? v.code : "";
      document.getElementById("vTitle").value = v ? v.title : "";
      document.getElementById("vType").value = v ? v.type : "PERCENT";
      document.getElementById("vVal").value = v ? v.value : "";
      document.getElementById("vMin").value = v ? (v.minOrder ?? 0) : 100000;
      document.getElementById("vMinQty").value = v ? (v.minQty || 1) : 1;
      document.getElementById("vSegment").value = v ? (v.targetSegment || "ALL") : "ALL";
      document.getElementById("vStartAt").value = v ? (v.startAt || "") : "";
      document.getElementById("vEndAt").value = v ? (v.endAt || "") : "";
      const modal = document.getElementById("voucherFormModal");
      modal.classList.remove("hidden");
      modal.classList.add("flex");
    }

    function closeVoucherFormModal() {
      editingVoucherId = null;
      const modal = document.getElementById("voucherFormModal");
      modal.classList.add("hidden");
      modal.classList.remove("flex");
    }

    let printVoucherMode = "SINGLE"; // SINGLE | ALL_ACTIVE
    let printVoucherId = null;

    function openVoucherPrintModal(id) {
      printVoucherMode = "SINGLE";
      printVoucherId = id;
      document.getElementById("vpCopiesWrap").classList.remove("hidden");
      renderVoucherPrintCards();
      const modal = document.getElementById("voucherPrintModal");
      modal.classList.remove("hidden");
      modal.classList.add("flex");
    }

    function openAllVouchersPrintModal() {
      const state = loadStore();
      const activeList = (state.crm?.vouchers || []).filter(v => v.isActive);
      if (!activeList.length) return showToast("Tidak ada voucher aktif untuk dicetak.");
      printVoucherMode = "ALL_ACTIVE";
      printVoucherId = null;
      document.getElementById("vpCopiesWrap").classList.add("hidden");
      renderVoucherPrintCards();
      const modal = document.getElementById("voucherPrintModal");
      modal.classList.remove("hidden");
      modal.classList.add("flex");
    }

    function closeVoucherPrintModal() {
      const modal = document.getElementById("voucherPrintModal");
      modal.classList.add("hidden");
      modal.classList.remove("flex");
    }

    function buildVoucherCardHtml(v, storeSetup, recipient, note) {
      const rangeInfo = checkDateTimeRange(v.startAt, v.endAt);
      const discountText = v.type === "PERCENT" ? `DISKON ${v.value}%` : `POTONGAN ${formatRp(v.value)}`;
      const periodText = (!v.startAt && !v.endAt)
        ? "Berlaku tanpa batas tanggal & waktu"
        : `${v.startAt ? formatDateTimeId(v.startAt) : "Sekarang"} s/d ${v.endAt ? formatDateTimeId(v.endAt) : "Seterusnya"}`;

      return `
        <article class="voucher-print-card relative flex flex-col justify-between overflow-hidden rounded-2xl border-2 border-dashed border-blush-500/70 bg-card shadow-sm">
          <div class="bg-gradient-to-r from-blush-900 via-blush-700 to-blush-600 px-4 py-3 text-white">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                ${renderStoreLogoMark(storeSetup, "h-9 w-9 rounded-xl text-xs shrink-0")}
                <div class="min-w-0">
                  <div class="truncate font-display text-sm font-bold">${storeSetup.storeName}</div>
                  <div class="truncate text-[10px] text-white/80">${storeSetup.address || ""}</div>
                </div>
              </div>
              <span class="shrink-0 rounded-full bg-white px-2.5 py-0.5 text-[10px] font-extrabold text-blush-800">${discountText}</span>
            </div>
          </div>

          <div class="space-y-2.5 p-4 text-xs">
            <div>
              <div class="text-[10px] font-bold uppercase tracking-wider text-blush-600">Kartu Voucher Spesial</div>
              <h3 class="font-display text-base font-bold text-ink">${v.title}</h3>
              ${recipient ? `<div class="mt-0.5 text-[11px] font-semibold text-stone-600">Untuk: <span class="text-ink">${recipient}</span></div>` : ""}
            </div>

            <div class="flex items-center justify-between rounded-xl border border-dashed border-blush-200 bg-blush-50 px-3 py-2">
              <span class="text-[10px] font-semibold uppercase tracking-wider text-stone-500">Kode Promo</span>
              <span class="font-mono text-base font-extrabold tracking-widest text-blush-700">${v.code}</span>
            </div>

            <div class="space-y-1 text-[11px] text-stone-600">
              <div class="flex justify-between gap-2">
                <span>Minimal Pembelian:</span>
                <strong class="text-ink">${formatVoucherMinPurchase(v)}</strong>
              </div>
              <div class="flex justify-between gap-2">
                <span>Berlaku Untuk:</span>
                <strong class="text-ink">${v.targetSegment === "ALL" ? "Semua Pelanggan" : v.targetSegment}</strong>
              </div>
              <div class="flex justify-between gap-2">
                <span>Periode:</span>
                <strong class="text-right text-ink">${periodText}</strong>
              </div>
            </div>

            <div class="border-t border-dashed border-stone-200 pt-2 text-[10px] text-stone-500">
              <div>${note || "Masukkan kode promo saat checkout di website atau tunjukkan kartu ini ke admin."}</div>
              <div class="mt-0.5 font-semibold text-blush-700">WhatsApp: ${storeSetup.whatsappNumber || "-"}</div>
            </div>
          </div>
        </article>
      `;
    }

    function renderVoucherPrintCards() {
      const state = loadStore();
      const s = state.storeSetup;
      const vouchers = state.crm?.vouchers || [];
      const recipient = (document.getElementById("vpRecipient")?.value || "").trim();
      const note = (document.getElementById("vpNote")?.value || "").trim();
      const area = document.getElementById("voucherPrintArea");

      let cardsToRender = [];
      if (printVoucherMode === "ALL_ACTIVE") {
        cardsToRender = vouchers.filter(v => v.isActive);
      } else {
        const found = vouchers.find(v => v.id === printVoucherId);
        const copies = Number(document.getElementById("vpCopies")?.value || 1);
        if (found) {
          for (let i = 0; i < copies; i++) cardsToRender.push(found);
        }
      }

      area.className = cardsToRender.length === 1
        ? "mx-auto max-w-md"
        : "grid gap-4 sm:grid-cols-2";

      area.innerHTML = cardsToRender.map(v => buildVoucherCardHtml(v, s, recipient, note)).join("");
    }
    function toggleVoucher(id) {
      const state = loadStore();
      const v = state.crm.vouchers.find(x => x.id === id);
      if (v) { v.isActive = !v.isActive; saveStore(state); initCrm(); }
    }
    function deleteVoucher(id) {
      const state = loadStore();
      state.crm.vouchers = state.crm.vouchers.filter(x => x.id !== id);
      if (editingVoucherId === id) editingVoucherId = null;
      saveStore(state);
      initCrm();
    }
    function saveVoucher() {
      const code = document.getElementById("vCode").value.trim().toUpperCase();
      const title = document.getElementById("vTitle").value.trim();
      const type = document.getElementById("vType").value;
      const value = Number(document.getElementById("vVal").value || 0);
      const minOrder = Math.max(0, Number(document.getElementById("vMin").value || 0));
      const minQty = Math.max(1, Number(document.getElementById("vMinQty").value || 1));
      const targetSegment = document.getElementById("vSegment").value || "ALL";
      const startAt = document.getElementById("vStartAt").value || "";
      const endAt = document.getElementById("vEndAt").value || "";

      if (!code || !value) return showToast("Kode voucher dan nilai wajib diisi!");
      if (startAt && endAt && new Date(startAt) > new Date(endAt)) {
        return showToast("Tanggal & waktu berakhir voucher harus setelah waktu mulai!");
      }

      const state = loadStore();
      if (editingVoucherId) {
        const idx = state.crm.vouchers.findIndex(x => x.id === editingVoucherId);
        if (idx >= 0) {
          state.crm.vouchers[idx] = {
            ...state.crm.vouchers[idx],
            code,
            title: title || `Promo ${code}`,
            type,
            value,
            minOrder,
            minQty,
            targetSegment,
            startAt,
            endAt
          };
        }
        closeVoucherFormModal();
        saveStore(state);
        initCrm();
        showToast(`Voucher ${code} berhasil diperbarui!`);
        return;
      }

      state.crm.vouchers.push({
        id: "VCH-" + Date.now(),
        code,
        title: title || `Promo ${code}`,
        type,
        value,
        minOrder,
        minQty,
        targetSegment,
        startAt,
        endAt,
        isActive: true
      });
      closeVoucherFormModal();
      saveStore(state);
      initCrm();
      showToast(`Voucher ${code} dibuat dan aktif di Checkout!`);
    }
    function savePointsRule() {
      const val = Math.max(1000, Number(document.getElementById("ptsPerInput").value || 10000));
      const startAt = document.getElementById("ptsStartAt").value || "";
      const endAt = document.getElementById("ptsEndAt").value || "";
      if (startAt && endAt && new Date(startAt) > new Date(endAt)) {
        return showToast("Tanggal & waktu berakhir poin loyalitas harus setelah waktu mulai!");
      }
      const state = loadStore();
      state.crm.pointsPerAmount = val;
      state.crm.pointsStartAt = startAt;
      state.crm.pointsEndAt = endAt;
      saveStore(state);
      initCrm();
      showToast("Aturan & periode poin loyalitas disimpan!");
    }

    initCrm();
  </script>
