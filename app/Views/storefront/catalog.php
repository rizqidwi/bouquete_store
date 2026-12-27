<?php
use App\Core\View;
/** @var string $baseUrl */
?>
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
  <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-blush-900 via-blush-700 to-blush-500 p-7 text-white shadow-xl sm:p-12">
    <div class="pointer-events-none absolute -right-16 -top-16 h-72 w-72 rounded-full bg-amber-200/20 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-20 right-24 h-64 w-64 rounded-full bg-rose-300/20 blur-3xl"></div>
    <div class="pointer-events-none absolute right-10 top-1/2 hidden h-56 w-56 -translate-y-1/2 rounded-full border border-white/15 md:block"></div>
    <div class="pointer-events-none absolute right-20 top-1/2 hidden h-36 w-36 -translate-y-1/2 rounded-full border border-white/10 md:block"></div>

    <div class="relative z-10 max-w-3xl">
      <h1 class="font-display text-3xl font-bold leading-tight text-white sm:text-4xl">
        Buket Spesial untuk Setiap Momen, Siap Pesan atau Custom Sesuai Budget
      </h1>
      <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/85 sm:text-base">
        Pilih langsung dari koleksi buket jadi terlaris kami, atau rancang sendiri ukuran, jenis, isi, model &amp; warna wrapping sesuai budget yang Anda siapkan.
      </p>
      <div class="mt-7 flex flex-wrap gap-3">
        <a href="<?= View::e($baseUrl) ?>/custom-bouquet" class="inline-flex items-center rounded-xl bg-white px-5 py-3 text-sm font-bold text-blush-800 shadow-lg shadow-black/20 transition hover:opacity-95">
          Rancang Custom Buket
        </a>
        <a href="#katalog" class="inline-flex items-center rounded-xl border border-white/35 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20">
          Lihat Buket Jadi
        </a>
      </div>
    </div>
  </section>

  <section id="katalog" class="mt-8 sm:mt-10">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="font-display text-xl font-bold text-ink sm:text-2xl">Katalog Buket Jadi</h2>
        <p class="text-xs text-stone-500 sm:text-sm">Ketuk produk untuk lihat detail lengkap &amp; pesan cepat</p>
      </div>
      <div class="flex w-full gap-2 sm:w-auto">
        <input id="searchInput" type="search" placeholder="Cari buket (mawar, snack, uang...)"
          class="min-w-0 flex-1 rounded-xl border border-stone-200 bg-card px-3.5 py-2 text-xs shadow-sm outline-none transition focus:border-blush-500 focus:ring-2 focus:ring-blush-100 sm:w-64 sm:text-sm" />
        <select id="sortSelect" onchange="renderProducts()"
          class="shrink-0 rounded-xl border border-stone-200 bg-card px-2.5 py-2 text-xs font-semibold text-ink-soft outline-none focus:border-blush-500">
          <option value="DEFAULT">Urutan</option>
          <option value="PRICE_ASC">Termurah</option>
          <option value="PRICE_DESC">Termahal</option>
        </select>
      </div>
    </div>

    <div id="categoryChips" class="mt-4 flex flex-nowrap gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0"></div>
    <div id="productGrid" class="mt-4 grid grid-cols-2 gap-2.5 sm:mt-6 md:grid-cols-3 md:gap-4 xl:grid-cols-4 xl:gap-5"></div>
  </section>
</main>

<!-- Modal Detail Produk E-Commerce -->
<div id="productModal" onclick="if(event.target===this) closeProductModal()" class="fixed inset-0 z-50 hidden items-end justify-center bg-black/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
  <div class="flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-t-3xl border border-stone-200 bg-card shadow-2xl sm:rounded-3xl md:grid md:grid-cols-12">
    <!-- Left: Visual Produk & Galeri Foto -->
    <div class="relative flex flex-col bg-stone-100 md:col-span-5">
      <button type="button" onclick="closeProductModal()" aria-label="Tutup Detail"
        class="absolute right-3 top-3 z-20 inline-flex h-8 w-8 items-center justify-center rounded-full bg-card/90 text-xs font-bold text-ink shadow-md backdrop-blur hover:bg-card md:hidden">
        ✕
      </button>
      <div class="relative flex-1">
        <div id="modalHero" class="h-56 w-full sm:h-64 md:h-full md:min-h-[320px]"></div>
        <button id="modalPrevImgBtn" type="button" onclick="stepModalImage(-1)" aria-label="Foto Sebelumnya"
          class="hidden absolute left-2 top-1/2 z-10 -translate-y-1/2 rounded-full bg-card/90 px-2.5 py-1.5 text-xs font-bold text-ink shadow hover:bg-card">‹</button>
        <button id="modalNextImgBtn" type="button" onclick="stepModalImage(1)" aria-label="Foto Berikutnya"
          class="hidden absolute right-2 top-1/2 z-10 -translate-y-1/2 rounded-full bg-card/90 px-2.5 py-1.5 text-xs font-bold text-ink shadow hover:bg-card">›</button>
      </div>
      <div id="modalThumbs" class="hidden flex-wrap gap-1.5 border-t border-stone-200 bg-card/90 p-2.5"></div>
    </div>

    <!-- Right: Info E-Commerce & Aksi -->
    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto md:col-span-7">
      <div class="flex-1 p-5 sm:p-6">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span id="modalCategory" class="rounded-full bg-blush-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-blush-700"></span>
              <span id="modalBadge" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800"></span>
            </div>
            <h3 id="modalName" class="mt-2 font-display text-xl font-bold leading-snug text-ink sm:text-2xl"></h3>
          </div>
          <button type="button" onclick="closeProductModal()" class="hidden shrink-0 rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-500 hover:bg-stone-100 hover:text-ink md:inline-flex">
            Tutup
          </button>
        </div>

        <div class="mt-3 flex flex-wrap items-baseline justify-between gap-2 rounded-2xl bg-cream p-3.5">
          <div>
            <div class="text-[11px] font-medium text-stone-500">Harga Satuan</div>
            <div id="modalPrice" class="text-2xl font-extrabold text-blush-700"></div>
          </div>
          <div id="modalStockInfo" class="text-xs font-bold"></div>
        </div>

        <div class="mt-3 flex flex-wrap gap-1.5 text-[10px] font-semibold text-stone-600">
          <span class="rounded-lg border border-stone-200 bg-card px-2 py-1">✓ Bisa DP / Lunas QRIS</span>
          <span class="rounded-lg border border-stone-200 bg-card px-2 py-1">✓ Gratis Kartu Ucapan</span>
          <span class="rounded-lg border border-stone-200 bg-card px-2 py-1">✓ Siap Ambil / Kurir Instan</span>
        </div>

        <div class="mt-4">
          <div class="text-xs font-bold text-ink">Deskripsi Produk</div>
          <p id="modalDesc" class="mt-1 text-xs leading-relaxed text-stone-600 sm:text-sm"></p>
        </div>

        <div id="modalSizesWrap" class="mt-4 hidden">
          <label class="mb-1.5 block text-xs font-bold text-ink">Pilih Kategori Ukuran *</label>
          <div id="modalSizesGrid" class="grid grid-cols-2 gap-2"></div>
        </div>

        <div class="mt-4 flex items-center justify-between rounded-xl border border-stone-200 px-3.5 py-2.5">
          <span class="text-xs font-semibold text-ink-soft">Jumlah Pesan</span>
          <div class="flex items-center gap-2">
            <button type="button" onclick="changeModalQty(-1)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-sm font-bold text-ink hover:bg-stone-100">−</button>
            <span id="modalQtyVal" class="min-w-[28px] text-center text-sm font-extrabold text-ink">1</span>
            <button type="button" onclick="changeModalQty(1)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-sm font-bold text-ink hover:bg-stone-100">+</button>
          </div>
        </div>

        <div class="mt-3.5 space-y-3">
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Isi Kartu Ucapan (Opsional)</label>
            <textarea id="modalGreetingInput" rows="2" placeholder="Contoh: Happy Graduation ya! Semoga sukses selalu."
              class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs outline-none focus:border-blush-500 sm:text-sm"></textarea>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Catatan untuk Toko / Florist (Opsional)</label>
            <textarea id="modalNoteInput" rows="2" placeholder="Contoh: Request pita warna gold / ambil jam 10 pagi."
              class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs outline-none focus:border-blush-500 sm:text-sm"></textarea>
          </div>
        </div>
      </div>

      <!-- Sticky Bottom Checkout Bar -->
      <div class="sticky bottom-0 border-t border-stone-200 bg-card/95 p-4 backdrop-blur sm:px-6">
        <div class="mb-2.5 flex items-center justify-between text-xs">
          <span class="text-stone-500">Subtotal Item</span>
          <strong id="modalSubtotal" class="text-base font-extrabold text-ink"></strong>
        </div>
        <div class="flex gap-2">
          <button id="modalAddBtn" type="button" onclick="submitProductDetail(false)"
            class="flex-1 rounded-xl border border-blush-300 bg-blush-50 px-3 py-2.5 text-xs font-bold text-blush-700 transition hover:bg-blush-100 sm:text-sm">
            + Keranjang
          </button>
          <button id="modalBuyNowBtn" type="button" onclick="submitProductDetail(true)"
            class="flex-1 rounded-xl bg-blush-600 px-3 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-blush-700 sm:text-sm">
            Beli Sekarang
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<footer class="mt-16 border-t border-stone-200 bg-card py-6 text-center text-xs text-stone-500">
  <span id="footerStoreInfo"></span>
</footer>

<script>
  let selectedCategory = "Semua";
  let searchQuery = "";
  let activeProductId = null;
  let activeModalQty = 1;
  let activeModalImages = [];
  let activeModalImgIdx = 0;
  let activeSelectedSize = null;

  function initPage() {
    const state = loadStore();
    renderCustomerNavbar("catalog");
    const s = state.storeSetup;
    document.getElementById("footerStoreInfo").textContent = `${s.storeName} — ${s.address} (${s.openHours})`;
    renderProducts();
  }

  function renderProducts() {
    const state = loadStore();
    const activeProducts = state.catalogProducts.filter(p => p.isActive !== false);
    const categories = ["Semua", ...new Set(activeProducts.map(p => p.category))];

    document.getElementById("categoryChips").innerHTML = categories.map(cat => `
      <button onclick="setCat('${cat}')" class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition ${
        selectedCategory === cat
          ? "bg-ink text-card"
          : "border border-stone-200 bg-card text-stone-600 hover:border-blush-500"
      }">${cat}</button>
    `).join("");

    const q = searchQuery.trim().toLowerCase();
    let filtered = activeProducts.filter(p => {
      const matchCat = selectedCategory === "Semua" || p.category === selectedCategory;
      const matchQ = !q || p.name.toLowerCase().includes(q) || (p.desc || "").toLowerCase().includes(q);
      return matchCat && matchQ;
    });

    const sortMode = document.getElementById("sortSelect")?.value || "DEFAULT";
    if (sortMode === "PRICE_ASC") {
      filtered = [...filtered].sort((a, b) => Number(a.price) - Number(b.price));
    } else if (sortMode === "PRICE_DESC") {
      filtered = [...filtered].sort((a, b) => Number(b.price) - Number(a.price));
    }

    const grid = document.getElementById("productGrid");
    if (!filtered.length) {
      grid.innerHTML = `<div class="col-span-full rounded-2xl border border-dashed border-stone-300 bg-card p-10 text-center text-sm text-stone-500">Produk tidak ditemukan. Coba kata kunci lain atau buat di <a href="${BASE_URL}/custom-bouquet" class="font-bold text-blush-600 underline">Custom Buket</a>.</div>`;
      return;
    }

    grid.innerHTML = filtered.map(p => {
      const avail = getEffectiveAvailableStock(state, "CATALOG_PRODUCT", "", p.id, true);
      const outOfStock = avail !== null && avail <= 0;
      const imgs = (Array.isArray(p.images) && p.images.length) ? p.images : (p.imageDataUrl ? [p.imageDataUrl] : []);
      const sizes = Array.isArray(p.sizes) ? p.sizes : [];
      const priceDisplay = sizes.length > 1 ? `Mulai ${formatRp(p.price)}` : formatRp(p.price);
      const stockPill = avail === null
        ? ""
        : outOfStock
          ? `<span class="absolute bottom-2 right-2 rounded-full bg-rose-600/95 px-2 py-0.5 text-[10px] font-bold text-white shadow">Habis</span>`
          : `<span class="absolute bottom-2 right-2 rounded-full bg-ink/75 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-sm">Stok ${avail}</span>`;
      const photoCountPill = imgs.length > 1
        ? `<span class="absolute right-2 top-2 z-10 rounded-full bg-ink/75 px-2 py-0.5 text-[10px] font-bold text-white backdrop-blur-sm">${imgs.length} foto</span>`
        : "";

      return `
      <article onclick="openProductModal('${p.id}')" class="group flex cursor-pointer flex-col overflow-hidden rounded-2xl border border-stone-200/80 bg-card shadow-sm transition hover:-translate-y-0.5 hover:border-blush-300 hover:shadow-md ${outOfStock ? 'opacity-75' : ''}">
        ${imgs[0]
          ? `<div class="relative aspect-square overflow-hidden bg-stone-100 sm:aspect-[4/3]">
               <span class="absolute left-2 top-2 z-10 rounded-full border border-stone-200/70 bg-card/95 px-2 py-0.5 text-[10px] font-bold text-ink shadow-sm">${p.badge || "Ready"}</span>
               ${photoCountPill}
               ${stockPill}
               <img src="${imgs[0]}" alt="${p.name}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
             </div>`
          : `<div class="relative flex aspect-square flex-col items-center justify-center bg-gradient-to-br from-blush-100 via-blush-50 to-card px-3 text-center sm:aspect-[4/3] sm:px-5">
               <span class="absolute left-2 top-2 rounded-full border border-stone-200/70 bg-card/95 px-2 py-0.5 text-[10px] font-bold text-ink shadow-sm">${p.badge || "Ready"}</span>
               ${stockPill}
               <span class="text-[10px] font-bold uppercase tracking-widest text-blush-700">${p.category}</span>
               <span class="mt-1 line-clamp-2 font-display text-sm font-bold text-ink transition group-hover:scale-105 sm:text-lg">${p.name}</span>
             </div>`
        }
        <div class="flex flex-1 flex-col p-2.5 sm:p-4">
          <div class="flex items-center justify-between gap-1">
            <span class="truncate text-[10px] font-bold uppercase tracking-wider text-blush-600">${p.category}</span>
            ${sizes.length > 1 ? `<span class="shrink-0 rounded bg-blush-50 px-1.5 py-0.5 text-[9px] font-bold text-blush-700">${sizes.length} Ukuran</span>` : ""}
          </div>
          <h3 class="mt-0.5 line-clamp-2 text-xs font-bold leading-snug text-ink sm:font-display sm:text-base">${p.name}</h3>
          <p class="mt-1 hidden text-xs leading-relaxed text-stone-500 sm:line-clamp-2">${p.desc || ""}</p>
          <div class="mt-auto flex items-center justify-between gap-1.5 border-t border-stone-100 pt-2.5 sm:pt-3">
            <div class="min-w-0 truncate text-sm font-extrabold text-blush-700 sm:text-base">${priceDisplay}</div>
            <button type="button" ${outOfStock ? "disabled" : ""} onclick="event.stopPropagation(); openProductModal('${p.id}')"
              class="shrink-0 rounded-lg px-2.5 py-1.5 text-[11px] font-bold transition sm:rounded-xl sm:px-3 sm:py-1.5 sm:text-xs ${
                outOfStock ? "cursor-not-allowed bg-stone-200 text-stone-500" : "bg-blush-600 text-white hover:bg-blush-700"
              }">${outOfStock ? "Habis" : "Detail"}</button>
          </div>
        </div>
      </article>
      `;
    }).join("");
  }

  function setCat(cat) { selectedCategory = cat; renderProducts(); }
  document.getElementById("searchInput").addEventListener("input", e => { searchQuery = e.target.value; renderProducts(); });

  function getActiveUnitPrice(product) {
    if (activeSelectedSize) return Number(activeSelectedSize.price || 0);
    return Number(product?.price || 0);
  }

  function updateModalSubtotal() {
    const state = loadStore();
    const p = state.catalogProducts.find(x => x.id === activeProductId);
    if (!p) return;
    const unitPrice = getActiveUnitPrice(p);
    document.getElementById("modalPrice").textContent = formatRp(unitPrice);
    document.getElementById("modalQtyVal").textContent = String(activeModalQty);
    document.getElementById("modalSubtotal").textContent = formatRp(unitPrice * activeModalQty);
  }

  function renderModalGallery(product) {
    const heroEl = document.getElementById("modalHero");
    const thumbsEl = document.getElementById("modalThumbs");
    const prevBtn = document.getElementById("modalPrevImgBtn");
    const nextBtn = document.getElementById("modalNextImgBtn");

    if (activeModalImages.length) {
      const currentSrc = activeModalImages[activeModalImgIdx] || activeModalImages[0];
      heroEl.className = "h-56 w-full overflow-hidden bg-stone-100 sm:h-64 md:h-full md:min-h-[320px]";
      heroEl.innerHTML = `<img src="${currentSrc}" alt="${product.name}" class="h-full w-full object-cover" />`;
    } else {
      heroEl.className = "flex h-52 w-full flex-col items-center justify-center bg-gradient-to-br from-blush-100 via-blush-50 to-card px-6 text-center md:h-full md:min-h-[320px]";
      heroEl.innerHTML = `<span class="text-xs font-bold uppercase tracking-widest text-blush-700">${product.category}</span><span class="mt-1.5 font-display text-2xl font-bold text-ink">${product.name}</span>`;
    }

    const multi = activeModalImages.length > 1;
    prevBtn.classList.toggle("hidden", !multi);
    nextBtn.classList.toggle("hidden", !multi);
    if (multi) {
      thumbsEl.innerHTML = activeModalImages.map((src, idx) => `
        <button type="button" onclick="selectModalImage(${idx})" class="h-12 w-12 overflow-hidden rounded-lg border-2 transition ${idx === activeModalImgIdx ? 'border-blush-600 ring-1 ring-blush-200' : 'border-stone-200 opacity-75 hover:opacity-100'}">
          <img src="${src}" alt="Foto ${idx + 1}" class="h-full w-full object-cover" />
        </button>
      `).join("");
      thumbsEl.classList.remove("hidden");
      thumbsEl.classList.add("flex");
    } else {
      thumbsEl.innerHTML = "";
      thumbsEl.classList.add("hidden");
      thumbsEl.classList.remove("flex");
    }
  }

  function selectModalImage(idx) {
    const state = loadStore();
    const p = state.catalogProducts.find(x => x.id === activeProductId);
    if (!p || !activeModalImages.length) return;
    activeModalImgIdx = Math.max(0, Math.min(activeModalImages.length - 1, idx));
    renderModalGallery(p);
  }

  function stepModalImage(delta) {
    if (!activeModalImages.length) return;
    const next = (activeModalImgIdx + delta + activeModalImages.length) % activeModalImages.length;
    selectModalImage(next);
  }

  function renderModalSizes(product) {
    const wrap = document.getElementById("modalSizesWrap");
    const grid = document.getElementById("modalSizesGrid");
    const sizes = Array.isArray(product.sizes) ? product.sizes : [];

    if (!sizes.length) {
      wrap.classList.add("hidden");
      grid.innerHTML = "";
      return;
    }

    wrap.classList.remove("hidden");
    grid.innerHTML = sizes.map(sz => {
      const selected = activeSelectedSize && activeSelectedSize.id === sz.id;
      return `
        <button type="button" onclick="selectProductSize('${sz.id}')"
          class="rounded-xl border p-2.5 text-left transition ${
            selected ? 'border-blush-600 bg-blush-50 ring-2 ring-blush-200' : 'border-stone-200 bg-card hover:border-blush-400'
          }">
          <div class="text-xs font-bold text-ink">${sz.name}</div>
          ${sz.desc ? `<div class="text-[10px] text-stone-500">${sz.desc}</div>` : ""}
          <div class="mt-1 text-xs font-extrabold text-blush-700">${formatRp(sz.price)}</div>
        </button>
      `;
    }).join("");
  }

  function selectProductSize(sizeId) {
    const state = loadStore();
    const p = state.catalogProducts.find(x => x.id === activeProductId);
    if (!p || !Array.isArray(p.sizes)) return;
    const found = p.sizes.find(s => s.id === sizeId);
    if (!found) return;
    activeSelectedSize = found;
    renderModalSizes(p);
    updateModalSubtotal();
  }

  function changeModalQty(delta) {
    const state = loadStore();
    const p = state.catalogProducts.find(x => x.id === activeProductId);
    if (!p) return;
    const avail = getEffectiveAvailableStock(state, "CATALOG_PRODUCT", "", p.id, true);
    const maxQty = avail === null ? 99 : Math.max(1, avail);
    activeModalQty = Math.min(maxQty, Math.max(1, activeModalQty + delta));
    if (avail !== null && activeModalQty === avail && delta > 0) {
      showToast(`Stok tersisa ${avail} buket.`);
    }
    updateModalSubtotal();
  }

  function openProductModal(id) {
    const state = loadStore();
    const p = state.catalogProducts.find(x => x.id === id);
    if (!p) return;
    activeProductId = id;
    activeModalQty = 1;
    activeModalImages = (Array.isArray(p.images) && p.images.length) ? [...p.images] : (p.imageDataUrl ? [p.imageDataUrl] : []);
    activeModalImgIdx = 0;
    const sizes = Array.isArray(p.sizes) ? p.sizes : [];
    activeSelectedSize = sizes.length ? sizes[0] : null;

    const avail = getEffectiveAvailableStock(state, "CATALOG_PRODUCT", "", p.id, true);
    const outOfStock = avail !== null && avail <= 0;

    renderModalGallery(p);
    renderModalSizes(p);

    document.getElementById("modalCategory").textContent = p.category;
    document.getElementById("modalBadge").textContent = p.badge || "Ready Stock";
    document.getElementById("modalName").textContent = p.name;
    document.getElementById("modalDesc").textContent = p.desc || "Rangkaian buket pilihan dirangkai fresh oleh florist berpengalaman.";

    const stockEl = document.getElementById("modalStockInfo");
    if (avail === null) {
      stockEl.innerHTML = `<span class="rounded-full bg-sage-100 px-2.5 py-1 text-[11px] font-bold text-sage-700">● Tersedia (Made to Order)</span>`;
    } else if (outOfStock) {
      stockEl.innerHTML = `<span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-bold text-rose-700">✕ Stok Habis</span>`;
    } else {
      stockEl.innerHTML = `<span class="rounded-full bg-sage-100 px-2.5 py-1 text-[11px] font-bold text-sage-700">● Stok Tersedia: ${avail}</span>`;
    }

    const addBtn = document.getElementById("modalAddBtn");
    const buyBtn = document.getElementById("modalBuyNowBtn");
    addBtn.disabled = outOfStock;
    buyBtn.disabled = outOfStock;
    addBtn.classList.toggle("opacity-50", outOfStock);
    buyBtn.classList.toggle("opacity-50", outOfStock);
    buyBtn.textContent = outOfStock ? "Stok Habis" : "Beli Sekarang";

    document.getElementById("modalGreetingInput").value = "";
    document.getElementById("modalNoteInput").value = "";
    updateModalSubtotal();

    const modal = document.getElementById("productModal");
    modal.classList.remove("hidden");
    modal.classList.add("flex");
    document.body.classList.add("overflow-hidden");
  }

  function closeProductModal() {
    const modal = document.getElementById("productModal");
    modal.classList.add("hidden");
    modal.classList.remove("flex");
    document.body.classList.remove("overflow-hidden");
  }

  async function submitProductDetail(goCheckout = false) {
    const state = loadStore();
    const p = state.catalogProducts.find(x => x.id === activeProductId);
    if (!p) return;
    const avail = getEffectiveAvailableStock(state, "CATALOG_PRODUCT", "", p.id, true);
    if (avail !== null && avail <= 0) {
      return showToast(`Maaf, stok "${p.name}" sedang habis.`);
    }
    if (avail !== null && activeModalQty > avail) {
      return showToast(`Maksimal stok tersedia saat ini ${avail} buket.`);
    }
    const greetingCard = document.getElementById("modalGreetingInput").value.trim();
    const floristNote = document.getElementById("modalNoteInput").value.trim();
    const unitPrice = getActiveUnitPrice(p);
    const sizeName = activeSelectedSize ? activeSelectedSize.name : "";

    state.cart.push({
      cartId: "CART-" + Date.now(),
      mode: "READY",
      productId: p.id,
      name: p.name,
      qty: activeModalQty,
      unitPrice,
      details: {
        category: p.category,
        sizeId: activeSelectedSize ? activeSelectedSize.id : null,
        sizeName,
        greetingCard,
        floristNote
      }
    });
    window.__INITIAL_STATE__ = state;
    if (typeof apiPostJson === "function") {
      await apiPostJson("/api/v1/cart", { cart: state.cart }).catch(() => {});
    }
    closeProductModal();
    renderCustomerNavbar("catalog");
    renderProducts();
    if (goCheckout) {
      window.location.href = `${BASE_URL}/checkout`;
      return;
    }
    showToast(`"${p.name}"${sizeName ? ` (${sizeName})` : ""} (x${activeModalQty}) ditambahkan ke keranjang!`);
  }

  initPage();
</script>
