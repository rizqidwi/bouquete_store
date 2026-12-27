<?php
/** @var string $baseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Inventaris &amp; Bahan Baku</span>
          <h1 class="font-display text-2xl font-bold text-ink">Manajemen Stok Barang &amp; Bahan</h1>
          <p class="mt-1 text-xs text-stone-500 sm:text-sm">Kelola stok bahan custom (bunga, snack, wrapping, add-on) &amp; barang jadi. Stok otomatis berkurang saat pembeli memesan.</p>
        </div>
        <button type="button" onclick="openStockItemModal(null)" class="rounded-xl bg-blush-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-blush-700">
          + Tambah Barang / Bahan
        </button>
      </div>

      <!-- KPI Summary -->
      <section id="stockKpiGrid" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"></section>

      <!-- Tab Strip -->
      <div id="stockTabBar" class="mb-5 flex flex-wrap gap-2"></div>

      <!-- Main Panel -->
      <section id="stockContentArea" class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm"></section>
    

  <!-- Modal Tambah / Edit Barang & Bahan -->
  <div id="stockItemModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between border-b border-stone-100 pb-3">
        <div>
          <span class="text-[11px] font-bold uppercase tracking-wider text-blush-600">Master Stok</span>
          <h2 id="siModalTitle" class="font-display text-lg font-bold text-ink">Tambah Barang / Bahan</h2>
        </div>
        <button type="button" onclick="closeStockItemModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
      </div>

      <div class="grid gap-3 text-xs sm:grid-cols-2">
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Kode SKU *</label>
          <input id="siSku" type="text" placeholder="BHN-015" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 uppercase outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Jenis Stok</label>
          <select id="siType" onchange="toggleStockCatalogSyncFields()" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 font-semibold outline-none focus:border-blush-500">
            <option value="BAHAN">Bahan Baku / Komponen Custom</option>
            <option value="BARANG">Barang Jadi (Produk Katalog)</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block font-semibold text-stone-600">Nama Barang / Bahan *</label>
          <input id="siName" type="text" placeholder="Contoh: Mawar Putih Segar / Pita Satin" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Satuan</label>
          <input id="siUnit" type="text" placeholder="tangkai / pcs / set / buket" value="pcs" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Harga Modal / Unit (Rp)</label>
          <input id="siCost" type="number" min="0" step="500" value="5000" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Jumlah Stok Saat Ini</label>
          <input id="siStock" type="number" min="0" step="1" value="10" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 font-bold outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Batas Minimum (Alert Restok)</label>
          <input id="siMinStock" type="number" min="0" step="1" value="5" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
        <div class="sm:col-span-2">
          <label class="mb-1 block font-semibold text-stone-600">Terhubung ke Item Custom / Produk Jadi (Auto-Potong Saat Order)</label>
          <select id="siLinkTarget" onchange="toggleStockCatalogSyncFields()" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500"></select>
          <span class="mt-1 block text-[11px] text-stone-500">Item yang terhubung akan membatasi pilihan &amp; otomatis terpotong saat customer memesan.</span>
        </div>
        <div id="siCatalogSyncBox" class="hidden rounded-2xl border border-blush-200 bg-blush-50/50 p-3 sm:col-span-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="inline-flex cursor-pointer items-center gap-2 font-bold text-blush-800">
              <input id="siAutoCatalog" type="checkbox" checked class="h-4 w-4 accent-blush-600" />
              <span>Sinkronkan Otomatis ke Menu Produk Buket Jadi</span>
            </label>
            <span class="text-[10px] font-semibold text-blush-700">Tidak perlu input ulang di Master Data</span>
          </div>
          <div class="mt-2.5 grid gap-2.5 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-[11px] font-semibold text-stone-600">Kategori Katalog</label>
              <select id="siProdCategory" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs outline-none focus:border-blush-500"></select>
            </div>
            <div>
              <label class="mb-1 block text-[11px] font-semibold text-stone-600">Harga Jual Katalog (Rp)</label>
              <input id="siSellPrice" type="number" min="1000" step="1000" value="100000"
                class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs font-bold outline-none focus:border-blush-500" />
            </div>
          </div>
        </div>
      </div>

      <div class="mt-5 flex gap-2.5">
        <button type="button" onclick="closeStockItemModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600 hover:bg-stone-50">Batal</button>
        <button type="button" onclick="saveStockItemModal()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan Stok</button>
      </div>
    </div>
  </div>

  <!-- Modal Penyesuaian / Restok Cepat -->
  <div id="stockAdjustModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between border-b border-stone-100 pb-3">
        <div>
          <span class="text-[11px] font-bold uppercase tracking-wider text-blush-600">Mutasi Stok</span>
          <h2 id="saTitle" class="font-display text-lg font-bold text-ink">Sesuaikan Stok</h2>
        </div>
        <button type="button" onclick="closeAdjustModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
      </div>

      <div class="space-y-3 text-xs">
        <div class="rounded-xl border border-stone-200 bg-stone-50 p-3">
          <div id="saItemName" class="text-sm font-bold text-ink"></div>
          <div id="saCurrentStock" class="mt-0.5 text-stone-500"></div>
        </div>
        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Aksi</label>
            <select id="saMode" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 font-semibold outline-none focus:border-blush-500">
              <option value="IN">Restok / Masuk (+)</option>
              <option value="OUT">Kurangi / Rusak (-)</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Jumlah</label>
            <input id="saQty" type="number" min="1" value="10" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 font-bold outline-none focus:border-blush-500" />
          </div>
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Keterangan / Alasan</label>
          <input id="saReason" type="text" placeholder="Contoh: Belanja supplier pagi / bunga layu" class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 outline-none focus:border-blush-500" />
        </div>
      </div>

      <div class="mt-5 flex gap-2.5">
        <button type="button" onclick="closeAdjustModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600">Batal</button>
        <button type="button" onclick="saveStockAdjust()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan Mutasi</button>
      </div>
    </div>
  </div>

  <script>
    let activeStockTab = "items"; // items | movements
    let stockTypeFilter = "ALL"; // ALL | BAHAN | BARANG | LOW
    let stockSearch = "";
    let editingStockId = null;
    let adjustingStockId = null;

    function initStockPage() {
      const state = renderAdminLayoutShell("stock");
      if (!state) return;
      renderKpis(state);
      renderTabBar();
      if (activeStockTab === "items") renderStockItemsPanel(state);
      else renderMovementsPanel(state);
    }

    function renderKpis(state) {
      const items = state.inventory?.items || [];
      const bahanCount = items.filter(i => i.itemType === "BAHAN").length;
      const barangCount = items.filter(i => i.itemType === "BARANG").length;
      const lowCount = items.filter(i => i.stock > 0 && i.stock <= i.minStock).length;
      const outCount = items.filter(i => i.stock <= 0).length;
      const totalAsset = items.reduce((acc, i) => acc + Number(i.stock || 0) * Number(i.unitCost || 0), 0);

      document.getElementById("stockKpiGrid").innerHTML = `
        <div class="rounded-2xl border border-stone-200 bg-card p-4 shadow-sm">
          <div class="text-xs font-semibold text-stone-500">Total SKU Terdaftar</div>
          <div class="mt-1 text-2xl font-extrabold text-ink">${items.length}</div>
          <div class="mt-1 text-[11px] text-stone-500">${bahanCount} Bahan Baku • ${barangCount} Barang Jadi</div>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
          <div class="text-xs font-semibold text-amber-800">Stok Menipis (Perlu Restok)</div>
          <div class="mt-1 text-2xl font-extrabold text-amber-900">${lowCount}</div>
          <div class="mt-1 text-[11px] text-amber-800">Saldo di bawah/sama batas minimum</div>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 shadow-sm">
          <div class="text-xs font-semibold text-rose-700">Stok Habis (0)</div>
          <div class="mt-1 text-2xl font-extrabold text-rose-700">${outCount}</div>
          <div class="mt-1 text-[11px] text-rose-700">Otomatis nonaktif di form customer</div>
        </div>
        <div class="rounded-2xl border border-blush-200 bg-blush-50/70 p-4 shadow-sm">
          <div class="text-xs font-semibold text-blush-700">Estimasi Nilai Aset Stok</div>
          <div class="mt-1 text-2xl font-extrabold text-blush-700">${formatRp(totalAsset)}</div>
          <div class="mt-1 text-[11px] text-stone-600">Berdasarkan harga modal per unit</div>
        </div>
      `;
    }

    function renderTabBar() {
      const tabs = [
        { id: "items", label: "Daftar Stok Barang & Bahan" },
        { id: "movements", label: "Riwayat Mutasi Stok" }
      ];
      document.getElementById("stockTabBar").innerHTML = tabs.map(t => `
        <button type="button" onclick="switchStockTab('${t.id}')" class="rounded-full px-4 py-2 text-xs font-bold transition ${
          activeStockTab === t.id ? "bg-ink text-card" : "border border-stone-200 bg-card text-stone-600 hover:border-blush-500"
        }">${t.label}</button>
      `).join("");
    }

    function switchStockTab(tabId) {
      activeStockTab = tabId;
      initStockPage();
    }

    function resolveLinkLabel(state, item) {
      if (item.linkedType === "CUSTOM_ITEM" && item.linkedGroupId && item.linkedId) {
        const g = (state.master?.customGroups || []).find(x => x.id === item.linkedGroupId);
        const it = g?.items.find(x => x.id === item.linkedId);
        if (g && it) return `Custom: ${g.name} → ${it.name}`;
      }
      if (item.linkedType === "CATALOG_PRODUCT" && item.linkedId) {
        const p = (state.catalogProducts || []).find(x => x.id === item.linkedId);
        if (p) return `Katalog: ${p.name}`;
      }
      return "Stok Umum (Tidak Terhubung)";
    }

    function renderStockItemsPanel(state) {
      const items = state.inventory?.items || [];
      const q = stockSearch.trim().toLowerCase();
      const filtered = items.filter(it => {
        const matchType = stockTypeFilter === "ALL"
          ? true
          : stockTypeFilter === "LOW"
            ? Number(it.stock || 0) <= Number(it.minStock || 0)
            : it.itemType === stockTypeFilter;
        const matchQ = !q || it.name.toLowerCase().includes(q) || (it.sku || "").toLowerCase().includes(q);
        return matchType && matchQ;
      });
      const pg = paginateRows("stock_items", filtered, 8);

      document.getElementById("stockContentArea").innerHTML = `
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap gap-1.5">
            ${[
              { id: "ALL", label: "Semua" },
              { id: "BAHAN", label: "Bahan Baku" },
              { id: "BARANG", label: "Barang Jadi" },
              { id: "LOW", label: "Menipis / Habis" }
            ].map(f => `
              <button type="button" onclick="setStockFilter('${f.id}')" class="rounded-full px-3 py-1 text-xs font-semibold transition ${
                stockTypeFilter === f.id ? "bg-ink text-card" : "border border-stone-200 bg-card text-stone-600 hover:border-blush-500"
              }">${f.label}</button>
            `).join("")}
          </div>
          <input type="search" value="${stockSearch}" oninput="onStockSearch(this.value)" placeholder="Cari SKU atau nama bahan/barang..."
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-xs outline-none focus:border-blush-500 sm:w-72" />
        </div>

        <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat kolom lengkap →</p>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[740px] border-collapse text-left text-xs">
            <thead>
              <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                <th class="whitespace-nowrap p-3">SKU &amp; Nama Item</th>
                <th class="whitespace-nowrap p-3">Jenis</th>
                <th class="whitespace-nowrap p-3">Integrasi Order</th>
                <th class="whitespace-nowrap p-3 text-right">Modal/Unit</th>
                <th class="whitespace-nowrap p-3 text-center">Stok</th>
                <th class="whitespace-nowrap p-3">Status</th>
                <th class="whitespace-nowrap p-3">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
              ${pg.items.length ? pg.items.map(it => {
                const statusBadge = it.stock <= 0
                  ? `<span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold text-rose-700">Habis</span>`
                  : it.stock <= it.minStock
                    ? `<span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">Menipis (Min ${it.minStock})</span>`
                    : `<span class="rounded-full bg-sage-100 px-2.5 py-0.5 text-[10px] font-bold text-sage-700">Aman</span>`;

                return `
                  <tr class="hover:bg-stone-50">
                    <td class="p-3">
                      <div class="font-bold text-ink">${it.name}</div>
                      <div class="font-mono text-[10px] text-stone-500">${it.sku}</div>
                    </td>
                    <td class="p-3">
                      <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${it.itemType === 'BAHAN' ? 'bg-blush-50 text-blush-700' : 'bg-stone-100 text-stone-700'}">
                        ${it.itemType === 'BAHAN' ? 'Bahan' : 'Barang Jadi'}
                      </span>
                    </td>
                    <td class="p-3 text-[11px] text-stone-600">${resolveLinkLabel(state, it)}</td>
                    <td class="p-3 text-right whitespace-nowrap">${formatRp(it.unitCost)}</td>
                    <td class="p-3 text-center whitespace-nowrap">
                      <span class="text-sm font-extrabold ${it.stock <= 0 ? 'text-rose-700' : it.stock <= it.minStock ? 'text-amber-800' : 'text-ink'}">${it.stock}</span>
                      <span class="text-[11px] text-stone-500">${it.unit}</span>
                    </td>
                    <td class="p-3 whitespace-nowrap">${statusBadge}</td>
                    <td class="p-3">
                      <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="openAdjustModal('${it.id}')" class="rounded-lg bg-blush-50 border border-blush-200 px-2.5 py-1 text-[11px] font-bold text-blush-700 hover:bg-blush-100">+/- Stok</button>
                        <button type="button" onclick="openStockItemModal('${it.id}')" class="rounded-lg border border-stone-200 px-2.5 py-1 text-[11px] font-semibold text-ink-soft hover:border-blush-500">Edit</button>
                        <button type="button" onclick="deleteStockItem('${it.id}')" class="rounded-lg border border-stone-200 px-2 py-1 text-[11px] text-rose-600 hover:bg-rose-50">Hapus</button>
                      </div>
                    </td>
                  </tr>
                `;
              }).join("") : `<tr><td colspan="7" class="p-6 text-center text-stone-500">Tidak ada barang/bahan yang cocok.</td></tr>`}
            </tbody>
          </table>
        </div>
        ${renderPaginationControls("stock_items", pg, "initStockPage", [8, 15, 30, 50])}
      `;
    }

    function renderMovementsPanel(state) {
      const movs = state.inventory?.movements || [];
      const q = stockSearch.trim().toLowerCase();
      const filtered = movs.filter(m => !q || m.itemName.toLowerCase().includes(q) || m.reason.toLowerCase().includes(q) || (m.refCode || "").toLowerCase().includes(q));
      const pg = paginateRows("stock_movements", filtered, 8);

      document.getElementById("stockContentArea").innerHTML = `
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-base font-bold text-ink">Riwayat Mutasi Keluar &amp; Masuk Stok</h2>
          <input type="search" value="${stockSearch}" oninput="onStockSearch(this.value)" placeholder="Cari item, kode order, atau keterangan..."
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-xs outline-none focus:border-blush-500 sm:w-72" />
        </div>

        <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat kolom lengkap →</p>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[640px] border-collapse text-left text-xs">
            <thead>
              <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                <th class="whitespace-nowrap p-3">Waktu</th>
                <th class="whitespace-nowrap p-3">Barang / Bahan</th>
                <th class="whitespace-nowrap p-3">Referensi</th>
                <th class="whitespace-nowrap p-3">Keterangan</th>
                <th class="whitespace-nowrap p-3 text-right">Mutasi</th>
                <th class="whitespace-nowrap p-3 text-right">Saldo Akhir</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
              ${pg.items.length ? pg.items.map(m => `
                <tr class="hover:bg-stone-50">
                  <td class="p-3 whitespace-nowrap font-mono text-[11px] text-stone-500">${m.createdAt}</td>
                  <td class="p-3 font-bold text-ink">${m.itemName}</td>
                  <td class="p-3 font-mono text-[11px] text-blush-700">${m.refCode || "-"}</td>
                  <td class="p-3 text-stone-600">${m.reason}</td>
                  <td class="p-3 text-right font-extrabold ${m.delta >= 0 ? 'text-sage-700' : 'text-rose-700'}">
                    ${m.delta >= 0 ? '+' + m.delta : m.delta}
                  </td>
                  <td class="p-3 text-right font-bold text-ink">${m.balanceAfter}</td>
                </tr>
              `).join("") : `<tr><td colspan="6" class="p-6 text-center text-stone-500">Belum ada riwayat mutasi stok.</td></tr>`}
            </tbody>
          </table>
        </div>
        ${renderPaginationControls("stock_movements", pg, "initStockPage", [8, 15, 30, 50])}
      `;
    }

    function setStockFilter(f) {
      stockTypeFilter = f;
      setTablePage("stock_items", 1);
      initStockPage();
    }

    function onStockSearch(val) {
      stockSearch = val;
      setTablePage("stock_items", 1);
      setTablePage("stock_movements", 1);
      initStockPage();
    }

    function buildLinkTargetOptions(state, currentVal = "") {
      const opts = [`<option value="">Tidak terhubung (Stok umum)</option>`];
      const groups = state.master?.customGroups || [];
      for (const g of groups) {
        if (g.id === "GRP-SIZE" || g.id === "GRP-TYPE") continue;
        opts.push(`<optgroup label="Custom: ${g.name}">`);
        for (const it of g.items) {
          const val = `CUSTOM_ITEM::${g.id}::${it.id}`;
          opts.push(`<option value="${val}" ${val === currentVal ? "selected" : ""}>${it.name}</option>`);
        }
        opts.push(`</optgroup>`);
      }
      opts.push(`<optgroup label="Produk Buket Jadi (Katalog)">`);
      for (const p of (state.catalogProducts || [])) {
        const val = `CATALOG_PRODUCT::::${p.id}`;
        opts.push(`<option value="${val}" ${val === currentVal ? "selected" : ""}>${p.name}</option>`);
      }
      opts.push(`</optgroup>`);
      return opts.join("");
    }

    function toggleStockCatalogSyncFields() {
      const tp = document.getElementById("siType").value;
      const linkVal = document.getElementById("siLinkTarget").value;
      const box = document.getElementById("siCatalogSyncBox");
      const chk = document.getElementById("siAutoCatalog");
      const isBarang = tp === "BARANG";
      const isLinkedCatalog = linkVal.startsWith("CATALOG_PRODUCT::");
      const showBox = isBarang && (linkVal === "" || isLinkedCatalog);
      box.classList.toggle("hidden", !showBox);
      if (isLinkedCatalog) {
        chk.checked = true;
        chk.disabled = true;
        const prodId = linkVal.split("::")[2] || "";
        const st = loadStore();
        const prod = (st.catalogProducts || []).find(p => p.id === prodId);
        if (prod) {
          document.getElementById("siProdCategory").value = prod.category || "Fresh Flower";
          document.getElementById("siSellPrice").value = prod.price || 100000;
        }
      } else {
        chk.disabled = false;
      }
      if (!editingStockId) {
        const curSku = document.getElementById("siSku").value.trim();
        if (isBarang && curSku.startsWith("BHN-")) {
          document.getElementById("siSku").value = generateNextBrgSku(loadStore());
          document.getElementById("siUnit").value = "buket";
        } else if (!isBarang && curSku.startsWith("BRG-")) {
          const st = loadStore();
          document.getElementById("siSku").value = `BHN-${String((st.inventory?.items?.length || 0) + 1).padStart(3, "0")}`;
          document.getElementById("siUnit").value = "pcs";
        }
      }
    }

    function openStockItemModal(id = null) {
      editingStockId = id;
      const state = loadStore();
      const it = id ? (state.inventory?.items || []).find(x => x.id === id) : null;
      const cats = state.master?.productCategories || ["Fresh Flower", "Snack Bouquet", "Money Bouquet", "Artificial"];

      document.getElementById("siModalTitle").textContent = it ? `Edit Stok — ${it.name}` : "Tambah Barang / Bahan Baru";
      document.getElementById("siSku").value = it ? it.sku : `BHN-${String((state.inventory?.items?.length || 0) + 1).padStart(3, "0")}`;
      document.getElementById("siType").value = it ? it.itemType : "BAHAN";
      document.getElementById("siName").value = it ? it.name : "";
      document.getElementById("siUnit").value = it ? it.unit : "pcs";
      document.getElementById("siCost").value = it ? (it.unitCost || 0) : 5000;
      document.getElementById("siStock").value = it ? (it.stock || 0) : 20;
      document.getElementById("siMinStock").value = it ? (it.minStock || 0) : 5;
      document.getElementById("siProdCategory").innerHTML = cats.map(c => `<option value="${c}">${c}</option>`).join("");
      document.getElementById("siSellPrice").value = it?.unitCost ? Number(it.unitCost) + 35000 : 100000;
      document.getElementById("siAutoCatalog").checked = true;

      const curLink = it && it.linkedType !== "NONE" && it.linkedId
        ? `${it.linkedType}::${it.linkedGroupId || ""}::${it.linkedId}`
        : "";
      document.getElementById("siLinkTarget").innerHTML = buildLinkTargetOptions(state, curLink);
      toggleStockCatalogSyncFields();

      const m = document.getElementById("stockItemModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }

    function closeStockItemModal() {
      editingStockId = null;
      const m = document.getElementById("stockItemModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }

    function saveStockItemModal() {
      const sku = document.getElementById("siSku").value.trim().toUpperCase();
      const itemType = document.getElementById("siType").value;
      const name = document.getElementById("siName").value.trim();
      const unit = document.getElementById("siUnit").value.trim() || "pcs";
      const unitCost = Math.max(0, Number(document.getElementById("siCost").value || 0));
      const stock = Math.max(0, Number(document.getElementById("siStock").value || 0));
      const minStock = Math.max(0, Number(document.getElementById("siMinStock").value || 0));
      const linkVal = document.getElementById("siLinkTarget").value;

      if (!sku || !name) return showToast("Kode SKU dan nama item wajib diisi!");

      let linkedType = "NONE", linkedGroupId = "", linkedId = "";
      if (linkVal) {
        const parts = linkVal.split("::");
        linkedType = parts[0] || "NONE";
        linkedGroupId = parts[1] || "";
        linkedId = parts[2] || "";
      }

      const state = loadStore();
      if (!state.inventory) state.inventory = { items: [], movements: [] };
      const autoCreateCatalog = itemType === "BARANG" && document.getElementById("siAutoCatalog").checked;
      const prodCategory = document.getElementById("siProdCategory").value || "Fresh Flower";
      const sellPrice = Math.max(1000, Number(document.getElementById("siSellPrice").value || 0));

      if (editingStockId) {
        const idx = state.inventory.items.findIndex(x => x.id === editingStockId);
        if (idx >= 0) {
          const oldStock = Number(state.inventory.items[idx].stock || 0);
          state.inventory.items[idx] = {
            ...state.inventory.items[idx],
            sku, itemType, name, unit, unitCost, stock, minStock,
            linkedType, linkedGroupId, linkedId
          };
          if (stock !== oldStock) {
            const delta = stock - oldStock;
            state.inventory.items[idx].stock = oldStock;
            adjustInventoryStock(state, editingStockId, delta, "Update Stok dari Edit Item", "EDIT");
          } else {
            // Sync availability flag even if stock unchanged
            adjustInventoryStock(state, editingStockId, 0, "Sinkronisasi Link Item", "SYNC");
            // Remove noisy 0-delta movement
            state.inventory.movements.shift();
          }
          const syncedProd = syncStockBarangToCatalog(state, state.inventory.items[idx], {
            autoCreateCatalog,
            category: prodCategory,
            price: sellPrice
          });
          showToast(syncedProd ? `Stok "${name}" & produk katalog diperbarui!` : `Stok "${name}" diperbarui!`);
        }
      } else {
        const newId = "STK-" + Date.now();
        const newItem = {
          id: newId, sku, name, itemType, unit, stock: 0, minStock, unitCost,
          linkedType, linkedGroupId, linkedId
        };
        state.inventory.items.unshift(newItem);
        adjustInventoryStock(state, newId, stock, "Stok Awal Item Baru", "INIT");
        const syncedProd = syncStockBarangToCatalog(state, newItem, {
          autoCreateCatalog,
          category: prodCategory,
          price: sellPrice
        });
        showToast(syncedProd ? `"${name}" ditambahkan ke Stok & Katalog Produk Jadi!` : `"${name}" ditambahkan ke stok!`);
      }

      saveStore(state);
      closeStockItemModal();
      initStockPage();
    }

    function deleteStockItem(id) {
      const state = loadStore();
      state.inventory.items = (state.inventory.items || []).filter(x => x.id !== id);
      saveStore(state);
      initStockPage();
      showToast("Item stok dihapus.");
    }

    function openAdjustModal(id) {
      adjustingStockId = id;
      const state = loadStore();
      const it = (state.inventory?.items || []).find(x => x.id === id);
      if (!it) return;
      document.getElementById("saItemName").textContent = `${it.name} (${it.sku})`;
      document.getElementById("saCurrentStock").textContent = `Stok saat ini: ${it.stock} ${it.unit} (Minimum: ${it.minStock} ${it.unit})`;
      document.getElementById("saMode").value = "IN";
      document.getElementById("saQty").value = 10;
      document.getElementById("saReason").value = "";
      const m = document.getElementById("stockAdjustModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }

    function closeAdjustModal() {
      adjustingStockId = null;
      const m = document.getElementById("stockAdjustModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }

    function saveStockAdjust() {
      const mode = document.getElementById("saMode").value;
      const qty = Math.max(1, Number(document.getElementById("saQty").value || 0));
      const reason = document.getElementById("saReason").value.trim() || (mode === "IN" ? "Restok Barang / Bahan" : "Pengurangan Stok Manual");
      const delta = mode === "IN" ? qty : -qty;

      const state = loadStore();
      const updated = adjustInventoryStock(state, adjustingStockId, delta, reason, mode === "IN" ? "RESTOK" : "OPNAME");
      if (updated) {
        saveStore(state);
        closeAdjustModal();
        initStockPage();
        showToast(`Stok ${updated.name} sekarang: ${updated.stock} ${updated.unit}`);
      }
    }

    initStockPage();
  </script>
