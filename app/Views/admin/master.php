<?php
/** @var string $baseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span id="pageEyebrow" class="text-xs font-bold uppercase tracking-wider text-blush-600">Master Data</span>
          <h1 id="pageTitle" class="font-display text-2xl font-bold text-ink">Produk Buket Jadi</h1>
          <p id="pageSubtitle" class="mt-1 text-xs text-stone-500 sm:text-sm">Pilih menu dan submenu di sidebar kiri untuk mengelola Master Data atau konfigurasi Custom Buket.</p>
        </div>
        <button id="newGroupTopBtn" onclick="openNewGroupModal()" class="hidden rounded-xl bg-blush-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-blush-700">
          + Tambah Grup Custom Baru
        </button>
      </div>

      <section id="masterDetailPanel" class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm sm:p-6"></section>
    

  <!-- Modal Lihat Detail Produk Jadi -->
  <div id="productViewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-card shadow-2xl">
      <div id="pvImageWrap" class="flex h-56 items-center justify-center bg-stone-100"></div>
      <div id="pvThumbsWrap" class="hidden flex-wrap gap-2 border-b border-stone-100 bg-stone-50 px-4 py-2.5"></div>
      <div class="p-6">
        <div class="flex items-start justify-between gap-3">
          <div>
            <span id="pvMeta" class="text-[11px] font-bold uppercase tracking-wider text-blush-600"></span>
            <h3 id="pvName" class="mt-0.5 font-display text-xl font-bold text-ink"></h3>
          </div>
          <span id="pvStatus" class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"></span>
        </div>
        <div id="pvPrice" class="mt-2 text-lg font-extrabold text-blush-700"></div>
        <div id="pvSizesWrap" class="mt-3 hidden space-y-1.5 rounded-xl border border-stone-200 bg-stone-50 p-3 text-xs"></div>
        <p id="pvDesc" class="mt-3 text-xs leading-relaxed text-stone-600"></p>
        <div class="mt-5 flex gap-2.5">
          <button onclick="closeProductViewModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600">Tutup</button>
          <button id="pvEditBtn" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Edit Produk</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Tambah / Edit Produk Jadi + Multi-Image & Kategori Ukuran -->
  <div id="productFormModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between">
        <h2 id="pfTitle" class="font-display text-lg font-bold text-ink">Tambah Produk Buket Jadi</h2>
        <button onclick="closeProductFormModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
      </div>

      <div class="space-y-3.5 text-xs">
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Nama Produk *</label>
          <input id="pfName" type="text" placeholder="Contoh: Rosie Blush Elegance"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Kategori Produk *</label>
            <select id="pfCategory" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500"></select>
          </div>
          <div>
            <label id="pfPriceLabel" class="mb-1 block font-semibold text-stone-600">Harga Default (Rp) *</label>
            <input id="pfPrice" type="number" min="1000" step="1000"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
        </div>

        <!-- Kategori Ukuran & Harga Berbeda per Ukuran -->
        <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-3.5">
          <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <div>
              <div class="text-[11px] font-bold uppercase tracking-wider text-blush-700">Kategori Ukuran &amp; Harga Produk</div>
              <div class="text-[11px] text-stone-500">Tambahkan ukuran (setiap ukuran memiliki harga berbeda).</div>
            </div>
            <button type="button" onclick="addProductSizeRow()" class="rounded-lg bg-blush-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-blush-700">
              + Tambah Ukuran
            </button>
          </div>
          <div id="pfQuickSizesWrap" class="mb-2.5 flex flex-wrap gap-1.5"></div>
          <div id="pfSizesList" class="space-y-2"></div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Label / Badge</label>
            <input id="pfBadge" type="text" placeholder="Best Seller / Ready Stock"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div>
            <label class="mb-1 block font-semibold text-stone-600">Status Tampil</label>
            <select id="pfActive" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500">
              <option value="true">Aktif (Tampil di Katalog)</option>
              <option value="false">Nonaktif (Disembunyikan)</option>
            </select>
          </div>
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Deskripsi Produk</label>
          <textarea id="pfDesc" rows="2" placeholder="Jelaskan isi, detail rangkaian, dan wrapping buket..."
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-blush-500"></textarea>
        </div>

        <!-- Multi-Image Upload -->
        <div>
          <div class="mb-1 flex items-center justify-between gap-2">
            <label class="font-semibold text-stone-600">Upload Foto Produk (Bisa Pilih Banyak Gambar)</label>
            <button type="button" onclick="clearProductFormImages()" class="text-[11px] font-semibold text-rose-600 hover:underline">Hapus Semua Foto</button>
          </div>
          <input id="pfImageFile" type="file" accept="image/*" multiple class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
          <div id="pfUploadStatus" class="mt-1 text-[11px] text-stone-500"></div>
          <div id="pfImagesGallery" class="mt-2.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4"></div>
        </div>
        <div class="rounded-2xl border border-stone-200 bg-cream/70 p-3">
          <div class="mb-2 flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blush-700">Sinkronisasi Stok Barang Jadi</span>
            <span class="text-[10px] text-stone-500">Otomatis tersimpan di Menu Stok</span>
          </div>
          <div class="grid gap-2.5 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-[11px] font-semibold text-stone-600">Kode SKU Stok *</label>
              <input id="pfSku" type="text" placeholder="BRG-011"
                class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs uppercase outline-none focus:border-blush-500" />
            </div>
            <div>
              <label class="mb-1 block text-[11px] font-semibold text-stone-600">Stok Tersedia (buket) *</label>
              <input id="pfStock" type="number" min="0" step="1" value="10"
                class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs font-bold outline-none focus:border-blush-500" />
            </div>
            <div>
              <label class="mb-1 block text-[11px] font-semibold text-stone-600">Batas Minimum Alert</label>
              <input id="pfMinStock" type="number" min="0" step="1" value="3"
                class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs outline-none focus:border-blush-500" />
            </div>
            <div>
              <label class="mb-1 block text-[11px] font-semibold text-stone-600">Modal / Unit (Rp)</label>
              <input id="pfUnitCost" type="number" min="0" step="1000" value="0"
                class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs outline-none focus:border-blush-500" />
            </div>
          </div>
        </div>
      </div>

      <div class="mt-5 flex gap-2.5">
        <button onclick="closeProductFormModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600">Batal</button>
        <button onclick="saveProductForm()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan Produk</button>
      </div>
    </div>
  </div>

  <!-- Modal Tambah / Edit Item Grup Custom (Flat vs Per Ukuran) -->
  <div id="groupItemModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between">
        <h2 id="giModalTitle" class="font-display text-lg font-bold text-ink">Tambah Item Custom</h2>
        <button onclick="closeGroupItemModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
      </div>

      <div class="space-y-3 text-xs">
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Nama Item *</label>
          <input id="giName" type="text" placeholder="Nama item"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Keterangan Singkat (Opsional)</label>
          <input id="giDesc" type="text" placeholder="Contoh: Panjang menyesuaikan ukuran buket"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>

        <div id="giExtraFieldWrap"></div>

        <div id="giPricingModeWrap">
          <label class="mb-1 block font-semibold text-stone-600">Skema Harga Item</label>
          <select id="giPricingMode" onchange="toggleGiPricingInputs()" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500">
            <option value="FLAT">Harga Flat (Sama untuk semua ukuran)</option>
            <option value="BY_SIZE">Harga Berdasarkan Ukuran Buket</option>
          </select>
        </div>

        <div id="giFlatPriceWrap">
          <label class="mb-1 block font-semibold text-stone-600">Harga (Rp)</label>
          <input id="giFlatPrice" type="number" min="0" step="500" value="0"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>

        <div id="giBySizeWrap" class="hidden rounded-2xl border border-stone-200 bg-cream/60 p-3.5">
          <div class="mb-2 font-bold text-ink">Atur Harga per Ukuran Buket:</div>
          <div id="giSizePriceInputs" class="grid gap-2.5 sm:grid-cols-2"></div>
        </div>
      </div>

      <div class="mt-5 flex gap-2.5">
        <button onclick="closeGroupItemModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600">Batal</button>
        <button onclick="saveGroupItemModal()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan Item</button>
      </div>
    </div>
  </div>

  <!-- Modal Tambah Grup Custom Baru -->
  <div id="newGroupModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-4 flex items-center justify-between">
        <h2 class="font-display text-lg font-bold text-ink">Tambah Grup / Kategori Custom</h2>
        <button onclick="closeNewGroupModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-50">Tutup</button>
      </div>

      <div class="space-y-3 text-xs">
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Nama Grup Custom *</label>
          <input id="ngName" type="text" placeholder="Contoh: Pita & Aksen / Balon Foil / Parfum Bunga"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Keterangan Singkat</label>
          <input id="ngSubtitle" type="text" placeholder="Contoh: Pilih aksen tambahan sesuai selera"
            class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
        </div>
        <div>
          <label class="mb-1 block font-semibold text-stone-600">Tipe Pilihan Pembeli</label>
          <select id="ngMode" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500">
            <option value="MULTI_CHECK">Pilih Banyak (Checkbox)</option>
            <option value="MULTI_QTY">Jumlah Qty (+ / -)</option>
            <option value="SINGLE">Pilih Satu Saja (Single Select)</option>
            <option value="COLOR_SWATCH">Pilihan Warna (Swatch Hex)</option>
          </select>
        </div>
        <div>
          <label class="flex items-center gap-2 font-semibold text-stone-700">
            <input id="ngRequired" type="checkbox" class="h-4 w-4 accent-blush-600" />
            Wajib dipilih pembeli saat custom
          </label>
        </div>
      </div>

      <div class="mt-5 flex gap-2.5">
        <button onclick="closeNewGroupModal()" class="flex-1 rounded-xl border border-stone-200 py-2.5 text-xs font-semibold text-stone-600">Batal</button>
        <button onclick="createNewCustomGroup()" class="flex-1 rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">Simpan Grup Baru</button>
      </div>
    </div>
  </div>

  <script>
    const urlParams = new URLSearchParams(window.location.search);
    let selectedNodeId = urlParams.get("node") || "NODE-PRODUCTS";

    const MODE_LABELS = {
      SINGLE: "Pilih Satu",
      MULTI_QTY: "Jumlah Qty (+/-)",
      MULTI_CHECK: "Pilih Banyak (Checkbox)",
      COLOR_SWATCH: "Pilihan Warna"
    };

    function getCategories(state) {
      const base = state.master.productCategories || ["Fresh Flower", "Snack Bouquet", "Money Bouquet", "Artificial"];
      const fromProds = state.catalogProducts.map(p => p.category).filter(Boolean);
      return [...new Set([...base, ...fromProds])];
    }

    function getProductSizes(state) {
      const list = state.master?.productSizes || [];
      if (list.length) return list;
      return [
        { name: "Mini", desc: "~25 cm (Simpel)" },
        { name: "Small (S)", desc: "~35 cm" },
        { name: "Medium (M)", desc: "~45 cm (Populer)" },
        { name: "Large (L)", desc: "~60 cm (Mewah)" }
      ];
    }

    function renderPage() {
      const state = renderAdminLayoutShell("master", selectedNodeId);
      if (!state) return;

      const isMasterSection = selectedNodeId === "NODE-PRODUCTS" || selectedNodeId === "NODE-CATEGORIES" || selectedNodeId === "NODE-SIZES";
      document.getElementById("newGroupTopBtn").classList.toggle("hidden", isMasterSection);

      if (selectedNodeId === "NODE-PRODUCTS") {
        document.getElementById("pageEyebrow").textContent = "Master Data";
        document.getElementById("pageTitle").textContent = "Produk Buket Jadi";
        document.getElementById("pageSubtitle").textContent = "Tambah, lihat detail, atur kategori ukuran & harga, serta unggah beberapa foto produk katalog.";
      } else if (selectedNodeId === "NODE-CATEGORIES") {
        document.getElementById("pageEyebrow").textContent = "Master Data";
        document.getElementById("pageTitle").textContent = "Kategori Produk Jadi";
        document.getElementById("pageSubtitle").textContent = "Atur daftar kategori untuk katalog buket siap pesan.";
      } else if (selectedNodeId === "NODE-SIZES") {
        document.getElementById("pageEyebrow").textContent = "Master Data";
        document.getElementById("pageTitle").textContent = "Kategori Ukuran Produk Jadi";
        document.getElementById("pageSubtitle").textContent = "Atur daftar kategori ukuran standar untuk produk jadi dengan harga berbeda per ukuran.";
      } else if (selectedNodeId === "NODE-BUDGET") {
        document.getElementById("pageEyebrow").textContent = "Custom Buket";
        document.getElementById("pageTitle").textContent = "Preset Budget Custom";
        document.getElementById("pageSubtitle").textContent = "Atur tombol nominal budget cepat pada halaman Custom Buket.";
      } else {
        const g = state.master.customGroups.find(x => x.id === selectedNodeId);
        document.getElementById("pageEyebrow").textContent = "Custom Buket";
        document.getElementById("pageTitle").textContent = g ? g.name : "Konfigurasi Custom";
        document.getElementById("pageSubtitle").textContent = g?.subtitle || "Atur item pilihan dan skema harga (Flat / Per Ukuran).";
      }

      renderDetailPanel(state);
    }

    function renderDetailPanel(state) {
      const panel = document.getElementById("masterDetailPanel");

      if (selectedNodeId === "NODE-PRODUCTS") {
        panel.innerHTML = `
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-base font-bold text-ink">Daftar Produk Buket Jadi (${state.catalogProducts.length})</h2>
              <p class="text-xs text-stone-500">Semua produk aktif langsung tampil di halaman utama pelanggan</p>
            </div>
            <button onclick="openProductFormModal(null)" class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white hover:bg-blush-700">
              + Tambah Produk Baru
            </button>
          </div>
          <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            ${state.catalogProducts.map(p => {
              const stk = getStockItemByLink(state, "CATALOG_PRODUCT", "", p.id);
              const imgs = (Array.isArray(p.images) && p.images.length) ? p.images : (p.imageDataUrl ? [p.imageDataUrl] : []);
              const sizes = Array.isArray(p.sizes) ? p.sizes : [];
              const priceText = sizes.length > 1 ? `Mulai ${formatRp(p.price)}` : formatRp(p.price);
              return `
              <div class="flex flex-col justify-between gap-3 rounded-xl border border-stone-200 p-3.5">
                <div class="flex items-start gap-3">
                  <div class="relative shrink-0">
                    ${imgs[0]
                      ? `<img src="${imgs[0]}" alt="${p.name}" class="h-16 w-16 rounded-xl border border-stone-200 object-cover" />`
                      : `<div class="flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-blush-100 via-blush-50 to-card px-1 text-center text-[10px] font-bold text-ink-soft">${p.category}</div>`
                    }
                    ${imgs.length > 1 ? `<span class="absolute -right-1 -top-1 rounded-full bg-ink px-1.5 py-0.5 text-[9px] font-bold text-white">${imgs.length} foto</span>` : ""}
                  </div>
                  <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-[10px] font-bold uppercase tracking-wider text-blush-600">${p.category}</span>
                      <span class="rounded-full px-2 py-0.5 text-[10px] font-bold ${p.isActive !== false ? 'bg-sage-100 text-sage-700' : 'bg-stone-100 text-stone-500'}">
                        ${p.isActive !== false ? "Aktif" : "Nonaktif"}
                      </span>
                    </div>
                    <div class="truncate text-sm font-bold text-ink">${p.name}</div>
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-xs font-extrabold text-blush-700">${priceText}</span>
                      ${stk ? `<span class="text-[11px] font-semibold ${stk.stock <= stk.minStock ? 'text-amber-700' : 'text-stone-500'}">Stok: ${stk.stock} ${stk.unit}</span>` : ""}
                    </div>
                    ${sizes.length ? `<div class="mt-1 truncate text-[10px] text-stone-500">Ukuran: ${sizes.map(s => s.name).join(", ")}</div>` : ""}
                  </div>
                </div>
                <div class="flex flex-wrap gap-1.5 border-t border-stone-100 pt-2.5">
                  <button onclick="openProductViewModal('${p.id}')" class="rounded-lg border border-stone-200 bg-card px-2.5 py-1 text-xs font-semibold text-ink-soft hover:border-blush-500">Lihat</button>
                  <button onclick="openProductFormModal('${p.id}')" class="rounded-lg border border-blush-200 bg-blush-50 px-2.5 py-1 text-xs font-bold text-blush-700 hover:bg-blush-100">Edit</button>
                  <button onclick="toggleProduct('${p.id}')" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-600 hover:bg-stone-50">
                    ${p.isActive !== false ? "Nonaktifkan" : "Aktifkan"}
                  </button>
                  <button onclick="deleteProduct('${p.id}')" class="ml-auto rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                </div>
              </div>
            `;
            }).join("")}
          </div>
        `;
        return;
      }

      if (selectedNodeId === "NODE-CATEGORIES") {
        const categories = getCategories(state);
        panel.innerHTML = `
          <h2 class="mb-1 text-base font-bold text-ink">Daftar Kategori Produk</h2>
          <p class="mb-4 text-xs text-stone-500">Kategori ini digunakan pada form Tambah/Edit Produk dan filter katalog pelanggan.</p>
          <div class="mb-5 space-y-2">
            ${categories.map(cat => {
              const count = state.catalogProducts.filter(p => p.category === cat).length;
              return `
                <div class="flex items-center justify-between rounded-xl border border-stone-200 px-4 py-2.5 text-xs">
                  <div>
                    <strong class="text-sm text-ink">${cat}</strong>
                    <span class="ml-2 text-stone-500">(${count} produk)</span>
                  </div>
                  <button onclick="deleteCategory('${cat}')" class="rounded-lg border border-stone-200 px-2.5 py-1 font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                </div>
              `;
            }).join("")}
          </div>
          <div class="flex max-w-md gap-2">
            <input id="newCatInput" type="text" placeholder="Nama kategori baru (mis: Dried Flower)" class="flex-1 rounded-xl border border-stone-200 px-3.5 py-2 text-xs" />
            <button onclick="addCategory()" class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white hover:bg-blush-700">+ Tambah Kategori</button>
          </div>
        `;
        return;
      }

      if (selectedNodeId === "NODE-SIZES") {
        const sizes = getProductSizes(state);
        panel.innerHTML = `
          <h2 class="mb-1 text-base font-bold text-ink">Daftar Kategori Ukuran Produk Jadi</h2>
          <p class="mb-4 text-xs text-stone-500">Digunakan sebagai pilihan cepat saat mengatur variasi ukuran &amp; harga berbeda pada setiap produk jadi.</p>
          <div class="mb-5 space-y-2">
            ${sizes.map((sz, idx) => `
              <div class="flex items-center justify-between rounded-xl border border-stone-200 px-4 py-2.5 text-xs">
                <div>
                  <strong class="text-sm text-ink">${sz.name}</strong>
                  ${sz.desc ? `<span class="ml-2 text-stone-500">${sz.desc}</span>` : ""}
                </div>
                <button onclick="deleteProductSize(${idx})" class="rounded-lg border border-stone-200 px-2.5 py-1 font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
              </div>
            `).join("")}
          </div>
          <div class="grid max-w-xl gap-2 sm:grid-cols-12">
            <input id="newSizeNameInput" type="text" placeholder="Nama ukuran (mis: Extra Large)" class="rounded-xl border border-stone-200 px-3.5 py-2 text-xs sm:col-span-5" />
            <input id="newSizeDescInput" type="text" placeholder="Keterangan (mis: ~75 cm)" class="rounded-xl border border-stone-200 px-3.5 py-2 text-xs sm:col-span-4" />
            <button onclick="addProductSize()" class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white hover:bg-blush-700 sm:col-span-3">+ Tambah Ukuran</button>
          </div>
        `;
        return;
      }

      if (selectedNodeId === "NODE-BUDGET") {
        panel.innerHTML = `
          <h2 class="mb-1 text-base font-bold text-ink">Preset Pilihan Budget Custom</h2>
          <p class="mb-4 text-xs text-stone-500">Tombol nominal budget cepat yang muncul di langkah pertama Custom Buket</p>
          <div class="mb-4 flex flex-wrap gap-2">
            ${state.master.budgetPresets.map((val, idx) => `
              <span class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-stone-50 px-3.5 py-1.5 text-xs font-bold">
                ${formatRp(val)}
                <button onclick="removeBudgetPreset(${idx})" class="text-rose-600 hover:underline">Hapus</button>
              </span>
            `).join("")}
          </div>
          <div class="flex max-w-sm gap-2">
            <input id="newPresetVal" type="number" step="5000" placeholder="Contoh: 300000" class="flex-1 rounded-xl border border-stone-200 px-3 py-2 text-xs" />
            <button onclick="addBudgetPreset()" class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white hover:bg-blush-700">+ Tambah</button>
          </div>
        `;
        return;
      }

      const group = state.master.customGroups.find(g => g.id === selectedNodeId) || state.master.customGroups[0];
      if (!group) return;

      const filterGroup = group.filterByGroupId
        ? state.master.customGroups.find(g => g.id === group.filterByGroupId)
        : null;

      panel.innerHTML = `
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 pb-4">
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <h2 class="text-lg font-bold text-ink">${group.name}</h2>
              <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-[10px] font-bold text-stone-700">${MODE_LABELS[group.selectionMode] || group.selectionMode}</span>
              <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${group.required ? 'bg-amber-100 text-amber-800' : 'bg-stone-100 text-stone-500'}">
                ${group.required ? "Wajib Pilih" : "Opsional"}
              </span>
            </div>
            <p class="mt-0.5 text-xs text-stone-500">${group.subtitle || "Atur item pilihan di grup ini"}</p>
          </div>

          <div class="flex flex-wrap gap-2">
            <button onclick="openGroupItemModal('${group.id}', null)" class="rounded-xl bg-blush-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-blush-700">
              + Tambah Item
            </button>
            <button onclick="toggleGroupActive('${group.id}')" class="rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold ${group.isActive !== false ? 'bg-sage-50 text-sage-700' : 'bg-stone-100 text-stone-500'}">
              ${group.isActive !== false ? "Tampil di Customer" : "Disembunyikan"}
            </button>
            <button onclick="deleteGroup('${group.id}')" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
              Hapus Grup
            </button>
          </div>
        </div>

        <div class="space-y-2">
          ${group.items.length ? group.items.map(it => {
            const parentName = filterGroup && it.parentItemId
              ? (filterGroup.items.find(p => p.id === it.parentItemId)?.name || "Semua Jenis")
              : null;
            const sizeGroup = state.master.customGroups.find(x => x.id === "GRP-SIZE");
            const priceLabel = it.pricingMode === "BY_SIZE" && sizeGroup
              ? `Per Ukuran: ${sizeGroup.items.map(sz => `${sz.name} ${formatRp((it.priceBySize || {})[sz.id] ?? it.price)}`).join(" • ")}`
              : formatRp(it.price);

            const stk = getStockItemByLink(state, "CUSTOM_ITEM", group.id, it.id);

            return `
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-200 px-3.5 py-2.5 text-xs">
                <div class="flex items-center gap-2.5">
                  ${group.selectionMode === "COLOR_SWATCH" ? `<span class="h-5 w-5 rounded-full border border-black/20" style="background:${it.hex || '#ccc'}"></span>` : ""}
                  <div>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <span class="font-bold text-ink">${it.name}</span>
                      ${it.pricingMode === "BY_SIZE" ? `<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Harga Per Ukuran</span>` : ""}
                      ${stk ? `<a href="${ADMIN_BASE}/stock" class="rounded-full px-2 py-0.5 text-[10px] font-bold ${stk.stock <= 0 ? 'bg-rose-100 text-rose-700' : stk.stock <= stk.minStock ? 'bg-amber-100 text-amber-800' : 'bg-stone-100 text-stone-600'}">Stok: ${stk.stock} ${stk.unit}</a>` : ""}
                    </div>
                    <div class="text-[11px] text-stone-500">
                      ${it.desc || ""}${it.maxSlots ? ` • Maks ${it.maxSlots} slot` : ""}${parentName ? ` • Kategori: ${parentName}` : ""}
                    </div>
                    <div class="mt-0.5 text-[11px] font-semibold text-blush-700">${priceLabel}</div>
                  </div>
                </div>
                <div class="flex items-center gap-1.5">
                  <button onclick="openGroupItemModal('${group.id}', '${it.id}')" class="rounded-lg border border-blush-200 bg-blush-50 px-2.5 py-1 font-bold text-blush-700 hover:bg-blush-100">Edit</button>
                  <button onclick="toggleItemStock('${group.id}', '${it.id}')" class="rounded-lg px-2.5 py-1 font-bold ${it.inStock !== false ? 'bg-sage-100 text-sage-700' : 'bg-rose-100 text-rose-700'}">
                    ${it.inStock !== false ? "Tersedia" : "Habis"}
                  </button>
                  <button onclick="deleteGroupItem('${group.id}', '${it.id}')" class="rounded-lg border border-stone-200 px-2 py-1 text-rose-600 hover:bg-rose-50">Hapus</button>
                </div>
              </div>
            `;
          }).join("") : `<div class="rounded-xl border border-dashed border-stone-300 p-4 text-center text-xs text-stone-500">Belum ada item di grup ini. Klik + Tambah Item di atas.</div>`}
        </div>
      `;
    }

    // Categories CRUD
    function addCategory() {
      const name = document.getElementById("newCatInput").value.trim();
      if (!name) return showToast("Nama kategori wajib diisi!");
      const state = loadStore();
      state.master.productCategories = getCategories(state);
      if (!state.master.productCategories.includes(name)) {
        state.master.productCategories.push(name);
        saveStore(state);
      }
      renderPage();
      showToast(`Kategori "${name}" ditambahkan!`);
    }
    function deleteCategory(cat) {
      const state = loadStore();
      const inUse = state.catalogProducts.some(p => p.category === cat);
      if (inUse) return showToast("Kategori masih dipakai oleh produk aktif.");
      state.master.productCategories = getCategories(state).filter(c => c !== cat);
      saveStore(state);
      renderPage();
      showToast("Kategori dihapus.");
    }

    function addProductSize() {
      const name = document.getElementById("newSizeNameInput").value.trim();
      const desc = document.getElementById("newSizeDescInput").value.trim();
      if (!name) return showToast("Nama ukuran wajib diisi!");
      const state = loadStore();
      state.master.productSizes = [...getProductSizes(state)];
      if (state.master.productSizes.some(s => s.name.toLowerCase() === name.toLowerCase())) {
        return showToast("Kategori ukuran tersebut sudah ada.");
      }
      state.master.productSizes.push({ name, desc });
      saveStore(state);
      renderPage();
      showToast(`Kategori ukuran "${name}" ditambahkan!`);
    }
    function deleteProductSize(idx) {
      const state = loadStore();
      const list = [...getProductSizes(state)];
      list.splice(idx, 1);
      state.master.productSizes = list;
      saveStore(state);
      renderPage();
      showToast("Kategori ukuran dihapus.");
    }

    // Products View/Edit/Add/Upload (Multi-Image & Per-Size Pricing)
    let editingProductId = null;
    let draftProductImages = [];
    let draftProductSizes = [];

    function toggleProduct(id) {
      const state = loadStore();
      const p = state.catalogProducts.find(x => x.id === id);
      if (p) { p.isActive = p.isActive === false; saveStore(state); renderPage(); }
    }
    async function deleteProduct(id) {
      const state = loadStore();
      state.catalogProducts = state.catalogProducts.filter(x => x.id !== id);
      unlinkOrDeleteProductStock(state, id);
      const res = await saveStore(state);
      renderPage();
      if (res && res.ok) {
        showToast("Produk & stok terkait dihapus.");
      }
    }

    function setPvMainImage(src, category, name) {
      const imgWrap = document.getElementById("pvImageWrap");
      if (src) {
        imgWrap.className = "h-56 bg-stone-100";
        imgWrap.innerHTML = `<img src="${src}" alt="${name}" class="h-full w-full object-cover" />`;
      } else {
        imgWrap.className = "flex h-44 flex-col items-center justify-center bg-gradient-to-br from-blush-100 via-blush-50 to-card px-6 text-center";
        imgWrap.innerHTML = `<span class="text-[11px] font-bold uppercase tracking-widest text-blush-700">${category}</span><span class="mt-1 font-display text-2xl font-bold text-ink">${name}</span>`;
      }
    }

    function openProductViewModal(id) {
      const state = loadStore();
      const p = state.catalogProducts.find(x => x.id === id);
      if (!p) return;

      const imgs = (Array.isArray(p.images) && p.images.length) ? p.images : (p.imageDataUrl ? [p.imageDataUrl] : []);
      setPvMainImage(imgs[0] || null, p.category, p.name);

      const thumbsWrap = document.getElementById("pvThumbsWrap");
      if (imgs.length > 1) {
        thumbsWrap.innerHTML = imgs.map((src, i) => `
          <button type="button" onclick="setPvMainImage('${src.replace(/'/g, "\\'")}', '${p.category.replace(/'/g, "\\'")}', '${p.name.replace(/'/g, "\\'")}')"
            class="h-12 w-12 overflow-hidden rounded-lg border border-stone-200 hover:border-blush-500">
            <img src="${src}" alt="Foto ${i + 1}" class="h-full w-full object-cover" />
          </button>
        `).join("");
        thumbsWrap.classList.remove("hidden");
        thumbsWrap.classList.add("flex");
      } else {
        thumbsWrap.innerHTML = "";
        thumbsWrap.classList.add("hidden");
        thumbsWrap.classList.remove("flex");
      }

      const sizes = Array.isArray(p.sizes) ? p.sizes : [];
      document.getElementById("pvMeta").textContent = `${p.category} • ${p.badge || "Ready"}`;
      document.getElementById("pvName").textContent = p.name;
      document.getElementById("pvPrice").textContent = sizes.length > 1 ? `Mulai ${formatRp(p.price)}` : formatRp(p.price);

      const sizesWrap = document.getElementById("pvSizesWrap");
      if (sizes.length) {
        sizesWrap.innerHTML = `<div class="font-bold text-ink">Variasi Kategori Ukuran:</div>` +
          sizes.map(s => `<div class="flex justify-between gap-2"><span>${s.name} ${s.desc ? `<span class="text-stone-500">(${s.desc})</span>` : ""}</span><strong class="text-blush-700">${formatRp(s.price)}</strong></div>`).join("");
        sizesWrap.classList.remove("hidden");
      } else {
        sizesWrap.innerHTML = "";
        sizesWrap.classList.add("hidden");
      }

      document.getElementById("pvDesc").textContent = p.desc || "-";
      const stEl = document.getElementById("pvStatus");
      stEl.textContent = p.isActive !== false ? "Aktif" : "Nonaktif";
      stEl.className = `rounded-full px-2.5 py-0.5 text-[11px] font-bold ${p.isActive !== false ? 'bg-sage-100 text-sage-700' : 'bg-stone-100 text-stone-500'}`;

      document.getElementById("pvEditBtn").onclick = () => {
        closeProductViewModal();
        openProductFormModal(p.id);
      };

      const m = document.getElementById("productViewModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }

    function closeProductViewModal() {
      const m = document.getElementById("productViewModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }

    function renderProductSizesForm() {
      const state = loadStore();
      const masterSizes = getProductSizes(state);
      document.getElementById("pfQuickSizesWrap").innerHTML = masterSizes.map(ms => `
        <button type="button" onclick="quickAddProductSize('${ms.name.replace(/'/g, "\\'")}', '${(ms.desc || "").replace(/'/g, "\\'")}')"
          class="rounded-full border border-stone-200 bg-card px-2.5 py-1 text-[10px] font-semibold text-ink hover:border-blush-500 hover:text-blush-700">
          + ${ms.name}
        </button>
      `).join("");

      const listEl = document.getElementById("pfSizesList");
      const priceInput = document.getElementById("pfPrice");
      const priceLabel = document.getElementById("pfPriceLabel");

      if (!draftProductSizes.length) {
        listEl.innerHTML = `<div class="rounded-xl border border-dashed border-stone-300 bg-card p-3 text-center text-[11px] text-stone-500">Belum ada variasi ukuran. Klik tombol ukuran di atas atau <strong>+ Tambah Ukuran</strong> untuk mengatur harga berbeda per ukuran.</div>`;
        priceInput.readOnly = false;
        priceInput.classList.remove("bg-stone-100");
        priceLabel.textContent = "Harga Default (Rp) *";
        return;
      }

      const validPrices = draftProductSizes.map(s => Number(s.price || 0)).filter(v => v > 0);
      if (validPrices.length) {
        priceInput.value = String(Math.min(...validPrices));
      }
      priceInput.readOnly = true;
      priceInput.classList.add("bg-stone-100");
      priceLabel.textContent = "Harga Terendah (Otomatis dari Ukuran)";

      listEl.innerHTML = draftProductSizes.map((sz, idx) => `
        <div class="grid items-end gap-2 rounded-xl border border-stone-200 bg-card p-2.5 sm:grid-cols-12">
          <div class="sm:col-span-4">
            <label class="mb-1 block text-[10px] font-semibold text-stone-500">Kategori Ukuran *</label>
            <input type="text" value="${sz.name}" placeholder="Contoh: Medium (M)"
              oninput="updateProductSizeField(${idx}, 'name', this.value)"
              class="w-full rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold outline-none focus:border-blush-500" />
          </div>
          <div class="sm:col-span-4">
            <label class="mb-1 block text-[10px] font-semibold text-stone-500">Keterangan (Opsional)</label>
            <input type="text" value="${sz.desc || ""}" placeholder="Contoh: ~45 cm"
              oninput="updateProductSizeField(${idx}, 'desc', this.value)"
              class="w-full rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs outline-none focus:border-blush-500" />
          </div>
          <div class="sm:col-span-3">
            <label class="mb-1 block text-[10px] font-semibold text-stone-500">Harga (Rp) *</label>
            <input type="number" min="1000" step="1000" value="${sz.price || ""}"
              oninput="updateProductSizeField(${idx}, 'price', this.value)"
              class="w-full rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-bold text-blush-700 outline-none focus:border-blush-500" />
          </div>
          <div class="sm:col-span-1 text-right">
            <button type="button" onclick="removeProductSizeRow(${idx})" class="w-full rounded-lg border border-stone-200 px-2 py-1.5 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">
              ✕
            </button>
          </div>
        </div>
      `).join("");
    }

    function addProductSizeRow(name = "", desc = "") {
      const base = Number(document.getElementById("pfPrice").value || 100000);
      const suggested = draftProductSizes.length
        ? Math.max(10000, Number(draftProductSizes[draftProductSizes.length - 1].price || base) + 35000)
        : (base > 0 ? base : 100000);
      draftProductSizes.push({
        id: "PSZ-" + Date.now() + "-" + (draftProductSizes.length + 1),
        name,
        desc,
        price: suggested
      });
      renderProductSizesForm();
    }

    function quickAddProductSize(name, desc) {
      if (draftProductSizes.some(s => s.name.trim().toLowerCase() === name.toLowerCase())) {
        return showToast(`Ukuran "${name}" sudah ada di daftar produk.`);
      }
      addProductSizeRow(name, desc);
    }

    function updateProductSizeField(idx, field, value) {
      if (!draftProductSizes[idx]) return;
      draftProductSizes[idx][field] = field === "price" ? Number(value || 0) : value;
      if (field === "price") {
        const valid = draftProductSizes.map(s => Number(s.price || 0)).filter(v => v > 0);
        if (valid.length) document.getElementById("pfPrice").value = String(Math.min(...valid));
      }
    }

    function removeProductSizeRow(idx) {
      draftProductSizes.splice(idx, 1);
      renderProductSizesForm();
    }

    function openProductFormModal(productId) {
      const state = loadStore();
      editingProductId = productId;
      const p = productId ? state.catalogProducts.find(x => x.id === productId) : null;
      const stk = p ? getStockItemByLink(state, "CATALOG_PRODUCT", "", p.id) : null;
      const cats = getCategories(state);

      document.getElementById("pfCategory").innerHTML = cats.map(c => `<option value="${c}">${c}</option>`).join("");
      document.getElementById("pfTitle").textContent = p ? "Edit Produk Buket Jadi" : "Tambah Produk Buket Jadi";
      document.getElementById("pfName").value = p ? p.name : "";
      document.getElementById("pfCategory").value = p ? p.category : (cats[0] || "Fresh Flower");
      document.getElementById("pfPrice").value = p ? p.price : "";
      document.getElementById("pfBadge").value = p ? (p.badge || "") : "Ready Stock";
      document.getElementById("pfActive").value = p ? String(p.isActive !== false) : "true";
      document.getElementById("pfDesc").value = p ? (p.desc || "") : "";
      document.getElementById("pfImageFile").value = "";
      document.getElementById("pfUploadStatus").textContent = "";
      document.getElementById("pfSku").value = stk ? stk.sku : generateNextBrgSku(state);
      document.getElementById("pfStock").value = stk ? Number(stk.stock || 0) : 10;
      document.getElementById("pfMinStock").value = stk ? Number(stk.minStock || 0) : 3;
      document.getElementById("pfUnitCost").value = stk ? Number(stk.unitCost || 0) : 0;

      const existingImgs = (p && Array.isArray(p.images) && p.images.length)
        ? [...p.images]
        : (p?.imageDataUrl ? [p.imageDataUrl] : []);
      draftProductImages = existingImgs;
      draftProductSizes = (p && Array.isArray(p.sizes)) ? structuredClone(p.sizes) : [];

      syncProductImagesGallery();
      renderProductSizesForm();

      const m = document.getElementById("productFormModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }

    function closeProductFormModal() {
      const m = document.getElementById("productFormModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }

    function syncProductImagesGallery() {
      const wrap = document.getElementById("pfImagesGallery");
      if (!draftProductImages.length) {
        wrap.innerHTML = `<div class="col-span-full rounded-xl border border-dashed border-stone-300 bg-cream/40 p-3 text-center text-[11px] text-stone-400">Belum ada foto produk. Anda dapat memilih 1 atau beberapa gambar sekaligus.</div>`;
        return;
      }
      wrap.innerHTML = draftProductImages.map((src, idx) => `
        <div class="relative overflow-hidden rounded-xl border border-stone-200 bg-card p-1.5 shadow-sm">
          <img src="${src}" alt="Foto ${idx + 1}" class="h-24 w-full rounded-lg object-cover" />
          ${idx === 0
            ? `<span class="absolute left-2.5 top-2.5 rounded-full bg-blush-600 px-2 py-0.5 text-[9px] font-bold text-white shadow">Cover</span>`
            : `<button type="button" onclick="makeProductImageCover(${idx})" class="mt-1.5 w-full rounded-md border border-stone-200 bg-stone-50 py-0.5 text-[10px] font-semibold text-ink hover:border-blush-500">Jadikan Cover</button>`
          }
          <button type="button" onclick="removeProductImageAt(${idx})" class="mt-1 w-full rounded-md border border-stone-200 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-50">
            Hapus
          </button>
        </div>
      `).join("");
    }

    function makeProductImageCover(idx) {
      if (idx <= 0 || idx >= draftProductImages.length) return;
      const [chosen] = draftProductImages.splice(idx, 1);
      draftProductImages.unshift(chosen);
      syncProductImagesGallery();
    }

    function removeProductImageAt(idx) {
      draftProductImages.splice(idx, 1);
      syncProductImagesGallery();
    }

    function clearProductFormImages() {
      draftProductImages = [];
      document.getElementById("pfImageFile").value = "";
      document.getElementById("pfUploadStatus").textContent = "";
      syncProductImagesGallery();
    }

    function compressImageToJpegDataUrl(file) {
      return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onerror = () => reject(new Error("Gagal membaca file"));
        reader.onload = ev => {
          const img = new Image();
          img.onerror = () => reject(new Error("File bukan gambar valid"));
          img.onload = () => {
            const maxDim = 960;
            let w = img.width, h = img.height;
            if (w > maxDim || h > maxDim) {
              if (w > h) { h = Math.round((h * maxDim) / w); w = maxDim; }
              else { w = Math.round((w * maxDim) / h); h = maxDim; }
            }
            const canvas = document.createElement("canvas");
            canvas.width = w;
            canvas.height = h;
            canvas.getContext("2d").drawImage(img, 0, 0, w, h);
            resolve(canvas.toDataURL("image/jpeg", 0.82));
          };
          img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
      });
    }

    document.getElementById("pfImageFile").addEventListener("change", async e => {
      const files = Array.from(e.target.files || []);
      if (!files.length) return;
      const statusEl = document.getElementById("pfUploadStatus");
      statusEl.textContent = `Mengunggah ${files.length} foto...`;

      let uploadedCount = 0;
      for (const file of files) {
        if (!String(file.type || "").startsWith("image/")) continue;
        try {
          const dataUrl = await compressImageToJpegDataUrl(file);
          const res = await apiPostJson("/api/v1/products/upload-image", { image_data: dataUrl });
          if (res.ok && res.data?.url) {
            draftProductImages.push(res.data.url);
            uploadedCount++;
          } else {
            showToast(res.data?.message || `Gagal unggah ${file.name}`);
          }
        } catch (err) {
          showToast(err.message || `Gagal memproses ${file.name}`);
        }
      }
      e.target.value = "";
      statusEl.textContent = uploadedCount ? `${uploadedCount} foto berhasil diunggah.` : "";
      syncProductImagesGallery();
    });

    function saveProductForm() {
      const name = document.getElementById("pfName").value.trim();
      const category = document.getElementById("pfCategory").value.trim() || "Fresh Flower";
      let price = Number(document.getElementById("pfPrice").value || 0);
      const badge = document.getElementById("pfBadge").value.trim() || "Ready";
      const isActive = document.getElementById("pfActive").value === "true";
      const desc = document.getElementById("pfDesc").value.trim();
      const sku = document.getElementById("pfSku").value.trim().toUpperCase();
      const stock = Math.max(0, Number(document.getElementById("pfStock").value || 0));
      const minStock = Math.max(0, Number(document.getElementById("pfMinStock").value || 0));
      const unitCost = Math.max(0, Number(document.getElementById("pfUnitCost").value || 0));

      const cleanSizes = [];
      const seenNames = new Set();
      const seenPrices = new Set();
      for (let i = 0; i < draftProductSizes.length; i++) {
        const sz = draftProductSizes[i];
        const szName = String(sz.name || "").trim();
        const szPrice = Number(sz.price || 0);
        if (!szName || szPrice <= 0) {
          return showToast("Semua baris kategori ukuran harus memiliki nama ukuran dan harga > 0.");
        }
        if (seenNames.has(szName.toLowerCase())) {
          return showToast(`Nama ukuran "${szName}" duplikat.`);
        }
        if (seenPrices.has(szPrice)) {
          return showToast("Harga setiap kategori ukuran harus berbeda-beda.");
        }
        seenNames.add(szName.toLowerCase());
        seenPrices.add(szPrice);
        cleanSizes.push({
          id: sz.id || ("PSZ-" + (i + 1)),
          name: szName,
          desc: String(sz.desc || "").trim(),
          price: szPrice
        });
      }

      if (cleanSizes.length) {
        price = Math.min(...cleanSizes.map(s => s.price));
      }
      if (!name || price <= 0) return showToast("Nama dan harga produk wajib diisi!");

      const coverImg = draftProductImages[0] || null;
      const state = loadStore();
      let savedProd = null;
      if (editingProductId) {
        const target = state.catalogProducts.find(x => x.id === editingProductId);
        if (target) {
          target.name = name;
          target.category = category;
          target.price = price;
          target.badge = badge;
          target.isActive = isActive;
          target.desc = desc;
          target.imageDataUrl = coverImg;
          target.images = [...draftProductImages];
          target.sizes = cleanSizes;
          savedProd = target;
        }
        showToast(`Produk "${name}" & stok diperbarui!`);
      } else {
        savedProd = {
          id: "PRD-" + Date.now(),
          name,
          category,
          price,
          badge,
          gradient: "from-rose-100 to-amber-50",
          desc: desc || "Buket pilihan dari katalog toko.",
          imageDataUrl: coverImg,
          images: [...draftProductImages],
          sizes: cleanSizes,
          isActive
        };
        state.catalogProducts.push(savedProd);
        showToast(`Produk "${name}" ditambahkan & tersinkron ke stok!`);
      }

      if (savedProd) {
        syncCatalogProductToStock(state, savedProd, { sku, stock, minStock, unitCost });
      }

      saveStore(state);
      closeProductFormModal();
      renderPage();
    }

    // Budget Presets
    function addBudgetPreset() {
      const val = Number(document.getElementById("newPresetVal").value || 0);
      if (val < 10000) return showToast("Minimal Rp 10.000");
      const state = loadStore();
      if (!state.master.budgetPresets.includes(val)) {
        state.master.budgetPresets.push(val);
        state.master.budgetPresets.sort((a, b) => a - b);
        saveStore(state);
      }
      renderPage();
      showToast("Preset budget ditambahkan!");
    }
    function removeBudgetPreset(idx) {
      const state = loadStore();
      state.master.budgetPresets.splice(idx, 1);
      saveStore(state);
      renderPage();
    }

    // Custom Groups & Items
    function toggleGroupActive(groupId) {
      const state = loadStore();
      const g = state.master.customGroups.find(x => x.id === groupId);
      if (g) { g.isActive = g.isActive === false; saveStore(state); renderPage(); }
    }
    function deleteGroup(groupId) {
      const state = loadStore();
      state.master.customGroups = state.master.customGroups.filter(x => x.id !== groupId);
      selectedNodeId = state.master.customGroups[0]?.id || "NODE-BUDGET";
      saveStore(state);
      window.history.replaceState(null, "", `?node=${encodeURIComponent(selectedNodeId)}`);
      renderPage();
      showToast("Grup custom dihapus.");
    }
    function toggleItemStock(groupId, itemId) {
      const state = loadStore();
      const g = state.master.customGroups.find(x => x.id === groupId);
      const it = g?.items.find(x => x.id === itemId);
      if (it) { it.inStock = it.inStock === false; saveStore(state); renderPage(); }
    }
    function deleteGroupItem(groupId, itemId) {
      const state = loadStore();
      const g = state.master.customGroups.find(x => x.id === groupId);
      if (g) {
        g.items = g.items.filter(x => x.id !== itemId);
        saveStore(state);
        renderPage();
        showToast("Item dihapus.");
      }
    }

    let giTargetGroupId = null;
    let giEditingItemId = null;

    function openGroupItemModal(groupId, itemId) {
      const state = loadStore();
      const g = state.master.customGroups.find(x => x.id === groupId);
      if (!g) return;
      giTargetGroupId = groupId;
      giEditingItemId = itemId;
      const item = itemId ? g.items.find(x => x.id === itemId) : null;

      document.getElementById("giModalTitle").textContent = item ? `Edit Item — ${g.name}` : `Tambah Item — ${g.name}`;
      document.getElementById("giName").value = item ? item.name : "";
      document.getElementById("giDesc").value = item ? (item.desc || "") : "";

      const extraWrap = document.getElementById("giExtraFieldWrap");
      const filterGroup = g.filterByGroupId ? state.master.customGroups.find(x => x.id === g.filterByGroupId) : null;
      if (g.selectionMode === "COLOR_SWATCH") {
        extraWrap.innerHTML = `<div class="flex items-center gap-3"><label class="font-semibold text-stone-600">Warna Swatch:</label><input id="giHex" type="color" value="${item?.hex || '#e091a3'}" class="h-9 w-16 rounded-lg border border-stone-200" /></div>`;
      } else if (filterGroup) {
        extraWrap.innerHTML = `
          <label class="mb-1 block font-semibold text-stone-600">Kategori Jenis Buket</label>
          <select id="giParent" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm">
            <option value="">Tampil di Semua Jenis</option>
            ${filterGroup.items.map(p => `<option value="${p.id}" ${item?.parentItemId === p.id ? "selected" : ""}>Khusus ${p.name}</option>`).join("")}
          </select>`;
      } else if (g.id === "GRP-SIZE") {
        extraWrap.innerHTML = `
          <label class="mb-1 block font-semibold text-stone-600">Maksimal Slot Isian</label>
          <input id="giMaxSlots" type="number" min="1" value="${item?.maxSlots || 8}" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm" />`;
      } else {
        extraWrap.innerHTML = "";
      }

      const modeWrap = document.getElementById("giPricingModeWrap");
      if (g.id === "GRP-SIZE") {
        modeWrap.classList.add("hidden");
        document.getElementById("giPricingMode").value = "FLAT";
      } else {
        modeWrap.classList.remove("hidden");
        document.getElementById("giPricingMode").value = item?.pricingMode === "BY_SIZE" ? "BY_SIZE" : "FLAT";
      }

      document.getElementById("giFlatPrice").value = item ? (item.price || 0) : 0;

      const sizeGroup = state.master.customGroups.find(x => x.id === "GRP-SIZE");
      const sizeItems = sizeGroup ? sizeGroup.items : [];
      document.getElementById("giSizePriceInputs").innerHTML = sizeItems.map(sz => {
        const val = item?.priceBySize?.[sz.id] ?? (item?.price || 0);
        return `
          <div>
            <label class="mb-1 block text-[11px] font-semibold text-stone-600">${sz.name} (Rp)</label>
            <input type="number" min="0" step="500" data-size-price="${sz.id}" value="${val}"
              class="w-full rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs font-semibold outline-none focus:border-blush-500" />
          </div>
        `;
      }).join("");

      toggleGiPricingInputs();
      const m = document.getElementById("groupItemModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }

    function closeGroupItemModal() {
      const m = document.getElementById("groupItemModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }

    function toggleGiPricingInputs() {
      const mode = document.getElementById("giPricingMode").value;
      document.getElementById("giFlatPriceWrap").classList.toggle("hidden", mode === "BY_SIZE");
      document.getElementById("giBySizeWrap").classList.toggle("hidden", mode !== "BY_SIZE");
    }

    function saveGroupItemModal() {
      const name = document.getElementById("giName").value.trim();
      const desc = document.getElementById("giDesc").value.trim();
      const pricingMode = document.getElementById("giPricingMode").value;
      const flatPrice = Number(document.getElementById("giFlatPrice").value || 0);
      if (!name) return showToast("Nama item wajib diisi!");

      const state = loadStore();
      const g = state.master.customGroups.find(x => x.id === giTargetGroupId);
      if (!g) return;

      const priceBySize = {};
      if (pricingMode === "BY_SIZE") {
        document.querySelectorAll("[data-size-price]").forEach(inp => {
          priceBySize[inp.dataset.sizePrice] = Number(inp.value || 0);
        });
      }

      const payload = {
        id: giEditingItemId || ("ITM-" + Date.now()),
        name,
        desc,
        pricingMode,
        price: pricingMode === "BY_SIZE" ? (Object.values(priceBySize)[0] || 0) : flatPrice,
        priceBySize: pricingMode === "BY_SIZE" ? priceBySize : undefined,
        inStock: true
      };

      const hexEl = document.getElementById("giHex");
      const parentEl = document.getElementById("giParent");
      const maxSlotsEl = document.getElementById("giMaxSlots");
      if (hexEl) payload.hex = hexEl.value;
      if (parentEl && parentEl.value) payload.parentItemId = parentEl.value;
      if (maxSlotsEl) payload.maxSlots = Number(maxSlotsEl.value || 8);
      if (g.selectionMode === "MULTI_QTY") payload.slots = 1;

      if (giEditingItemId) {
        const idx = g.items.findIndex(x => x.id === giEditingItemId);
        if (idx >= 0) {
          payload.inStock = g.items[idx].inStock;
          payload.slots = g.items[idx].slots || payload.slots;
          g.items[idx] = payload;
        }
        showToast(`Item "${name}" diperbarui!`);
      } else {
        g.items.push(payload);
        showToast(`Item "${name}" ditambahkan ke ${g.name}!`);
      }

      saveStore(state);
      closeGroupItemModal();
      renderPage();
    }

    function openNewGroupModal() {
      const m = document.getElementById("newGroupModal");
      m.classList.remove("hidden");
      m.classList.add("flex");
    }
    function closeNewGroupModal() {
      const m = document.getElementById("newGroupModal");
      m.classList.add("hidden");
      m.classList.remove("flex");
    }
    function createNewCustomGroup() {
      const name = document.getElementById("ngName").value.trim();
      const subtitle = document.getElementById("ngSubtitle").value.trim();
      const selectionMode = document.getElementById("ngMode").value;
      const required = document.getElementById("ngRequired").checked;
      if (!name) return showToast("Nama grup custom wajib diisi!");

      const state = loadStore();
      const id = "GRP-" + Date.now();
      state.master.customGroups.push({
        id,
        name,
        subtitle: subtitle || "Pilihan tambahan dari toko",
        selectionMode,
        required,
        isActive: true,
        maxSelect: selectionMode === "COLOR_SWATCH" ? 2 : undefined,
        items: []
      });
      saveStore(state);
      document.getElementById("ngName").value = "";
      document.getElementById("ngSubtitle").value = "";
      closeNewGroupModal();
      selectedNodeId = id;
      window.history.replaceState(null, "", `?node=${encodeURIComponent(id)}`);
      renderPage();
      showToast(`Grup "${name}" berhasil dibuat!`);
    }

    renderPage();
  </script>
