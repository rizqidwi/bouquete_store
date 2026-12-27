// =========================================================
// BouquetStore PHP MVC Frontend State Bridge & Shared Helpers
// =========================================================
const BASE_URL = window.__BASE_URL__ || "";
const ADMIN_BASE = window.__ADMIN_BASE__ !== undefined ? window.__ADMIN_BASE__ : (BASE_URL + "/portal-admin");
const STORE_URL = window.__STORE_URL__ || (BASE_URL + "/");

function loadStore() {
  if (!window.__INITIAL_STATE__) {
    window.__INITIAL_STATE__ = {
      storeSetup: {},
      catalogProducts: [],
      master: { productCategories: [], budgetPresets: [], customGroups: [] },
      inventory: { items: [], movements: [] },
      cart: [],
      orders: [],
      accounting: { openingCashBalance: 0, openingBalanceDate: getTodayLocalIso(), cashTransactions: [] },
      crm: { pointsPerAmount: 10000, customers: [], vouchers: [], waTemplates: {} }
    };
  }
  return window.__INITIAL_STATE__;
}

async function apiPostJson(routePath, payload) {
  const res = await fetch(BASE_URL + routePath, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": window.__CSRF_TOKEN__ || ""
    },
    body: JSON.stringify(payload)
  });
  const data = await res.json().catch(() => ({ ok: false, message: "Respon server tidak valid." }));
  return { status: res.status, ok: res.ok && data.ok !== false, data };
}

function saveStore(state) {
  window.__INITIAL_STATE__ = state;
  if (window.__IS_ADMIN__) {
    return apiPostJson("/api/v1/admin/sync", { state })
      .then(res => {
        if (!res.ok) {
          showToast(res.data?.message || "Gagal menyimpan ke database!");
        } else if (res.data?.state) {
          window.__INITIAL_STATE__ = res.data.state;
        }
        return res;
      })
      .catch(() => {
        showToast("Koneksi server gagal saat menyimpan.");
        return { ok: false };
      });
  }
  return apiPostJson("/api/v1/cart", { cart: state.cart || [] }).catch(() => ({ ok: false }));
}

function getTodayLocalIso() {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, "0");
  const d = String(now.getDate()).padStart(2, "0");
  return `${y}-${m}-${d}`;
}

function formatRp(num) {
  return "Rp " + Math.round(Number(num || 0)).toLocaleString("id-ID");
}

function getItemEffectivePrice(item, selectedSizeId) {
  if (!item) return 0;
  if (item.pricingMode === "BY_SIZE" && item.priceBySize && selectedSizeId && item.priceBySize[selectedSizeId] !== undefined) {
    return Number(item.priceBySize[selectedSizeId]);
  }
  return Number(item.price || 0);
}

function calculateDpForTotal(storeSetup, totalAmount, choice = "DP", uniqueSeed = 128) {
  if (totalAmount <= 0) return { payNow: 0, remaining: 0, label: "Rp 0", forceFull: false };
  const forceFull = !storeSetup.requireDp || totalAmount <= storeSetup.minOrderForDp;
  if (forceFull || choice === "FULL") {
    return {
      payNow: totalAmount,
      remaining: 0,
      label: forceFull ? "Wajib Lunas 100%" : "Bayar Lunas 100%",
      forceFull
    };
  }
  let dp = 0;
  let label = "";
  if (storeSetup.dpType === "TIERED" && Array.isArray(storeSetup.dpTiers) && storeSetup.dpTiers.length) {
    const matched = storeSetup.dpTiers.find(t => totalAmount >= Number(t.minTotal) && totalAmount <= Number(t.maxTotal));
    if (matched) {
      if (matched.mode === "FIXED") {
        dp = Math.min(totalAmount, Number(matched.value || 0));
        label = `DP Range ${formatRp(matched.value)}`;
      } else {
        dp = Math.ceil((totalAmount * (Number(matched.value || 0) / 100)) / 500) * 500;
        label = `DP ${matched.value}%`;
      }
    } else {
      dp = Math.ceil((totalAmount * (Number(storeSetup.dpValue || 50) / 100)) / 500) * 500;
      label = `DP ${storeSetup.dpValue || 50}%`;
    }
  } else if (storeSetup.dpType === "PERCENT") {
    dp = Math.ceil((totalAmount * (storeSetup.dpValue / 100)) / 500) * 500;
    label = `DP ${storeSetup.dpValue}%`;
  } else {
    dp = Math.min(totalAmount, Number(storeSetup.dpValue || 0));
    label = `DP Tetap ${formatRp(storeSetup.dpValue)}`;
  }
  if (storeSetup.useUniqueCode && dp < totalAmount) {
    dp = Math.min(totalAmount, dp + uniqueSeed);
    label += " + Kode Unik";
  }
  return {
    payNow: dp,
    remaining: Math.max(0, totalAmount - dp),
    label,
    forceFull: false
  };
}

function renderQrisSvg(storeSetup) {
  if (storeSetup.qrisCustomImage) {
    return `<img src="${storeSetup.qrisCustomImage}" alt="QRIS Statis" class="mx-auto max-h-48 max-w-48 rounded-xl border border-stone-200 object-contain" />`;
  }
  let rects = "";
  const seedStr = (storeSetup.qrisMerchantName || "QRIS") + "STATIC";
  for (let r = 0; r < 17; r++) {
    for (let c = 0; c < 17; c++) {
      const inFinder = (r < 5 && c < 5) || (r < 5 && c > 11) || (r > 11 && c < 5);
      if (inFinder) continue;
      const hash = (r * 31 + c * 17 + seedStr.charCodeAt((r + c) % seedStr.length)) % 3;
      if (hash === 0) {
        rects += `<rect x="${12 + c * 8}" y="${12 + r * 8}" width="7" height="7" fill="#211915"/>`;
      }
    }
  }
  return `
    <svg width="164" height="164" viewBox="0 0 164 164" class="mx-auto rounded-xl border border-stone-200 bg-white p-1">
      <rect x="10" y="10" width="38" height="38" fill="none" stroke="#211915" stroke-width="5"/>
      <rect x="20" y="20" width="18" height="18" fill="#B05063"/>
      <rect x="114" y="10" width="38" height="38" fill="none" stroke="#211915" stroke-width="5"/>
      <rect x="124" y="20" width="18" height="18" fill="#211915"/>
      <rect x="10" y="114" width="38" height="38" fill="none" stroke="#211915" stroke-width="5"/>
      <rect x="20" y="124" width="18" height="18" fill="#211915"/>
      ${rects}
    </svg>
  `;
}

function showToast(msg) {
  let box = document.getElementById("globalToast");
  if (!box) {
    box = document.createElement("div");
    box.id = "globalToast";
    box.className = "fixed bottom-20 right-4 z-50 hidden max-w-[calc(100vw-2rem)] rounded-xl bg-ink px-4 py-3 text-sm font-semibold text-card shadow-xl lg:bottom-5 lg:right-5";
    document.body.appendChild(box);
  }
  box.textContent = msg;
  box.classList.remove("hidden");
  clearTimeout(window.__toastTimer);
  window.__toastTimer = setTimeout(() => box.classList.add("hidden"), 2600);
}

// =========================================================
// Inventory / Stock Helpers
// =========================================================
function getStockItemByLink(state, linkedType, groupId, itemId) {
  const items = state.inventory?.items || [];
  if (linkedType === "CUSTOM_ITEM") {
    return items.find(x => x.linkedType === "CUSTOM_ITEM" && x.linkedGroupId === groupId && x.linkedId === itemId) || null;
  }
  if (linkedType === "CATALOG_PRODUCT") {
    return items.find(x => x.linkedType === "CATALOG_PRODUCT" && x.linkedId === itemId) || null;
  }
  return null;
}

function getCartReservedQty(state, linkedType, groupId, itemId, excludeCartId = null) {
  let reserved = 0;
  for (const c of (state.cart || [])) {
    if (excludeCartId && c.cartId === excludeCartId) continue;
    const cQty = Math.max(1, Number(c.qty || 1));
    if (linkedType === "CATALOG_PRODUCT" && c.mode === "READY" && c.productId === itemId) {
      reserved += cQty;
    } else if (linkedType === "CUSTOM_ITEM" && c.mode === "CUSTOM" && Array.isArray(c.details?.components)) {
      for (const comp of c.details.components) {
        if (comp.groupId === groupId && comp.itemId === itemId) {
          reserved += Math.max(1, Number(comp.qty || 1)) * cQty;
        }
      }
    }
  }
  return reserved;
}

function getEffectiveAvailableStock(state, linkedType, groupId, itemId, includeCart = true, excludeCartId = null) {
  const stockItem = getStockItemByLink(state, linkedType, groupId, itemId);
  if (!stockItem) return null;
  const reserved = includeCart ? getCartReservedQty(state, linkedType, groupId, itemId, excludeCartId) : 0;
  return Math.max(0, Number(stockItem.stock || 0) - reserved);
}

function buildCartStockDemand(cartList) {
  const demandMap = new Map();
  for (const c of (cartList || [])) {
    const cQty = Math.max(1, Number(c.qty || 1));
    if (c.mode === "READY" && c.productId) {
      const k = `CATALOG_PRODUCT::${c.productId}`;
      const prev = demandMap.get(k) || { linkedType: "CATALOG_PRODUCT", groupId: "", itemId: c.productId, qty: 0 };
      prev.qty += cQty;
      demandMap.set(k, prev);
    } else if (c.mode === "CUSTOM" && Array.isArray(c.details?.components)) {
      for (const comp of c.details.components) {
        const k = `CUSTOM_ITEM:${comp.groupId}:${comp.itemId}`;
        const prev = demandMap.get(k) || { linkedType: "CUSTOM_ITEM", groupId: comp.groupId, itemId: comp.itemId, qty: 0 };
        prev.qty += Math.max(1, Number(comp.qty || 1)) * cQty;
        demandMap.set(k, prev);
      }
    }
  }
  return [...demandMap.values()];
}

function validateCartStock(state, cartList = state.cart) {
  const demands = buildCartStockDemand(cartList);
  const shortages = [];
  for (const d of demands) {
    const stockItem = getStockItemByLink(state, d.linkedType, d.groupId, d.itemId);
    if (!stockItem) continue;
    const avail = Number(stockItem.stock || 0);
    if (d.qty > avail) {
      shortages.push({ stockItem, needed: d.qty, available: avail });
    }
  }
  return { ok: shortages.length === 0, shortages };
}

function adjustInventoryStock(state, stockItemId, delta, reason = "Penyesuaian Manual", refCode = "MANUAL") {
  if (!state.inventory) state.inventory = { items: [], movements: [] };
  const item = state.inventory.items.find(x => x.id === stockItemId);
  if (!item) return null;
  const nextStock = Math.max(0, Number(item.stock || 0) + Number(delta || 0));
  item.stock = nextStock;

  const now = new Date();
  const stamp = `${String(now.getDate()).padStart(2, "0")}/${String(now.getMonth() + 1).padStart(2, "0")}/${now.getFullYear()} ${String(now.getHours()).padStart(2, "0")}:${String(now.getMinutes()).padStart(2, "0")}`;
  state.inventory.movements.unshift({
    id: "MOV-" + Date.now() + "-" + Math.floor(Math.random() * 1000),
    createdAt: stamp,
    itemId: item.id,
    itemName: item.name,
    delta: Number(delta || 0),
    balanceAfter: nextStock,
    reason,
    refCode
  });

  if (item.linkedType === "CUSTOM_ITEM" && item.linkedGroupId && item.linkedId) {
    const grp = (state.master?.customGroups || []).find(g => g.id === item.linkedGroupId);
    const customIt = grp?.items.find(i => i.id === item.linkedId);
    if (customIt) customIt.inStock = nextStock > 0;
  } else if (item.linkedType === "CATALOG_PRODUCT" && item.linkedId) {
    const prod = (state.catalogProducts || []).find(p => p.id === item.linkedId);
    if (prod) prod.stockLinkedZero = nextStock <= 0;
  }
  return item;
}

function generateNextBrgSku(state) {
  const existing = new Set((state.inventory?.items || []).map(x => String(x.sku || "").toUpperCase()));
  let idx = 1;
  while (existing.has(`BRG-${String(idx).padStart(3, "0")}`)) idx++;
  return `BRG-${String(idx).padStart(3, "0")}`;
}

function syncCatalogProductToStock(state, product, stockOpts = {}) {
  if (!state.inventory) state.inventory = { items: [], movements: [] };
  const existing = getStockItemByLink(state, "CATALOG_PRODUCT", "", product.id);
  const targetStock = stockOpts.stock !== undefined ? Math.max(0, Number(stockOpts.stock || 0)) : null;
  const targetMin = Math.max(0, Number(stockOpts.minStock ?? existing?.minStock ?? 3));
  const targetCost = Math.max(0, Number(stockOpts.unitCost ?? existing?.unitCost ?? 0));
  const cleanSku = String(stockOpts.sku || existing?.sku || generateNextBrgSku(state)).trim().toUpperCase();
  const displayName = `${product.name} (Ready)`;

  if (existing) {
    const oldStock = Number(existing.stock || 0);
    existing.sku = cleanSku;
    existing.name = displayName;
    existing.itemType = "BARANG";
    existing.minStock = targetMin;
    existing.unitCost = targetCost;
    if (targetStock !== null && targetStock !== oldStock) {
      adjustInventoryStock(state, existing.id, targetStock - oldStock, "Update Stok dari Produk Jadi", "SYNC-PRD");
    } else {
      product.stockLinkedZero = Number(existing.stock || 0) <= 0;
    }
    return existing;
  }

  const newId = "STK-" + Date.now() + "-" + Math.floor(Math.random() * 1000);
  const created = {
    id: newId,
    sku: cleanSku,
    name: displayName,
    itemType: "BARANG",
    unit: "buket",
    stock: 0,
    minStock: targetMin,
    unitCost: targetCost,
    linkedType: "CATALOG_PRODUCT",
    linkedGroupId: "",
    linkedId: product.id
  };
  state.inventory.items.unshift(created);
  adjustInventoryStock(state, newId, targetStock !== null ? targetStock : 0, "Stok Awal Produk Jadi", "INIT");
  return created;
}

function unlinkOrDeleteProductStock(state, productId) {
  if (!state.inventory?.items) return;
  state.inventory.items = state.inventory.items.filter(
    x => !(x.linkedType === "CATALOG_PRODUCT" && x.linkedId === productId)
  );
}

function syncStockBarangToCatalog(state, stockItem, prodOpts = {}) {
  if (!Array.isArray(state.catalogProducts)) state.catalogProducts = [];
  const cleanName = String(stockItem.name || "").replace(/\s*\(Ready\)\s*$/i, "").trim();
  const stockZero = Number(stockItem.stock || 0) <= 0;

  if (stockItem.linkedType === "CATALOG_PRODUCT" && stockItem.linkedId) {
    const prod = state.catalogProducts.find(p => p.id === stockItem.linkedId);
    if (prod) {
      if (cleanName) prod.name = cleanName;
      if (prodOpts.category) prod.category = prodOpts.category;
      if (Number(prodOpts.price || 0) > 0) prod.price = Number(prodOpts.price);
      prod.stockLinkedZero = stockZero;
      return prod;
    }
  }

  if (stockItem.itemType === "BARANG" && prodOpts.autoCreateCatalog) {
    const newProd = {
      id: "PRD-" + Date.now(),
      name: cleanName || stockItem.name,
      category: prodOpts.category || (state.master?.productCategories?.[0] || "Fresh Flower"),
      price: Math.max(1000, Number(prodOpts.price || 0)),
      badge: "Ready Stock",
      gradient: "from-rose-100 to-amber-50",
      desc: `Buket pilihan ${cleanName || stockItem.name}.`,
      imageDataUrl: null,
      images: [],
      sizes: [],
      isActive: true,
      stockLinkedZero: stockZero
    };
    state.catalogProducts.push(newProd);
    stockItem.linkedType = "CATALOG_PRODUCT";
    stockItem.linkedGroupId = "";
    stockItem.linkedId = newProd.id;
    return newProd;
  }

  return null;
}

// =========================================================
// Date/Time & Voucher Helpers
// =========================================================
function formatDateTimeId(dtStr) {
  if (!dtStr) return "";
  const d = new Date(dtStr);
  if (Number.isNaN(d.getTime())) return String(dtStr);
  const dd = String(d.getDate()).padStart(2, "0");
  const mm = String(d.getMonth() + 1).padStart(2, "0");
  const yyyy = d.getFullYear();
  const hh = String(d.getHours()).padStart(2, "0");
  const min = String(d.getMinutes()).padStart(2, "0");
  return `${dd}/${mm}/${yyyy} ${hh}:${min}`;
}

function checkDateTimeRange(startAt, endAt, now = new Date()) {
  const s = startAt ? new Date(startAt) : null;
  const e = endAt ? new Date(endAt) : null;
  const hasStart = s && !Number.isNaN(s.getTime());
  const hasEnd = e && !Number.isNaN(e.getTime());

  if (!hasStart && !hasEnd) return { valid: true, status: "ALWAYS", label: "Tanpa batas tanggal & waktu" };
  const rangeText = `${hasStart ? formatDateTimeId(startAt) : "Sekarang"} s/d ${hasEnd ? formatDateTimeId(endAt) : "Seterusnya"}`;
  if (hasStart && now < s) return { valid: false, status: "UPCOMING", label: `Terjadwal (${rangeText})` };
  if (hasEnd && now > e) return { valid: false, status: "EXPIRED", label: `Berakhir (${rangeText})` };
  return { valid: true, status: "ACTIVE", label: rangeText };
}

function formatVoucherMinPurchase(voucher) {
  const minOrder = Number(voucher?.minOrder || 0);
  const minQty = Math.max(1, Number(voucher?.minQty || 1));
  const parts = [minOrder > 0 ? formatRp(minOrder) : "Tanpa min. nominal"];
  if (minQty > 1) parts.push(`Min. ${minQty} item`);
  return parts.join(" • ");
}

function validateVoucherEligibility(voucher, subtotal, totalQty = 1, now = new Date()) {
  if (!voucher || !voucher.isActive) {
    return { valid: false, reason: "INACTIVE", message: "Kode voucher tidak ditemukan atau nonaktif." };
  }
  const rangeInfo = checkDateTimeRange(voucher.startAt, voucher.endAt, now);
  if (!rangeInfo.valid) {
    return {
      valid: false,
      reason: rangeInfo.status,
      message: rangeInfo.status === "UPCOMING"
        ? `Voucher ${voucher.code} belum berlaku (mulai ${formatDateTimeId(voucher.startAt)}).`
        : `Voucher ${voucher.code} sudah berakhir pada ${formatDateTimeId(voucher.endAt)}.`
    };
  }
  const minOrder = Number(voucher.minOrder || 0);
  if (subtotal < minOrder) {
    return {
      valid: false,
      reason: "MIN_ORDER",
      message: `Minimal pembelian untuk voucher ${voucher.code} adalah ${formatRp(minOrder)} (kurang ${formatRp(minOrder - subtotal)}).`
    };
  }
  const minQty = Math.max(1, Number(voucher.minQty || 1));
  if (totalQty < minQty) {
    return {
      valid: false,
      reason: "MIN_QTY",
      message: `Minimal pembelian untuk voucher ${voucher.code} adalah ${minQty} item.`
    };
  }
  return { valid: true, reason: "OK", message: `Voucher ${voucher.code} diterapkan (${voucher.title}).` };
}

// =========================================================
// Shared Navigation Renderers (PHP MVC Routes)
// =========================================================
function getAdminSession() {
  return window.__ADMIN_USER__ || null;
}

function requireAdminAuth() {
  return window.__ADMIN_USER__ || null;
}

function renderStoreLogoMark(storeSetup, sizeCls = "h-11 w-11 rounded-2xl text-base") {
  const initials = (storeSetup.storeName || "BS").split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join("");
  if (storeSetup.storeLogoDataUrl) {
    return `<img src="${storeSetup.storeLogoDataUrl}" alt="${storeSetup.storeName}" class="${sizeCls} border border-stone-200 bg-white object-cover shadow-sm" />`;
  }
  return `<div class="flex ${sizeCls} items-center justify-center bg-gradient-to-br from-blush-500 to-blush-700 font-display font-bold text-white shadow-md shadow-blush-500/20">${initials}</div>`;
}

function renderCustomerNavbar(activePage) {
  const state = loadStore();
  const s = state.storeSetup;
  if (window.applyBrandTheme) window.applyBrandTheme(s.themePrimaryHex, s.themeBgHex, s.themeCardHex);
  const cartCount = (state.cart || []).reduce((acc, it) => acc + Number(it.qty || 1), 0);

  const navLink = (href, label, key, extra = "") => {
    const isActive = activePage === key;
    return `<a href="${href}" class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition ${
      isActive
        ? "bg-blush-600 text-white shadow-sm"
        : "border border-stone-200 bg-card text-ink-soft hover:border-blush-500 hover:text-blush-600"
    }">${label}${extra}</a>`;
  };

  const el = document.getElementById("customerNavbar");
  if (!el) return;
  el.innerHTML = `
    <header class="sticky top-0 z-40 border-b border-stone-200/80 bg-card/90 backdrop-blur-md">
      <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <a href="${BASE_URL}/" class="flex items-center gap-3">
          ${renderStoreLogoMark(s, "h-11 w-11 rounded-2xl text-base")}
          <div>
            <div class="font-display text-lg font-bold tracking-tight text-ink">${s.storeName}</div>
            <div class="text-xs text-stone-500">${s.tagline}</div>
          </div>
        </a>
        <nav class="flex flex-wrap items-center gap-2">
          ${navLink(`${BASE_URL}/`, "Katalog Buket", "catalog")}
          ${navLink(`${BASE_URL}/custom-bouquet`, "Custom Sesuai Budget", "custom")}
          ${navLink(`${BASE_URL}/checkout`, "Keranjang & Checkout", "checkout", `<span class="rounded-full px-2 py-0.5 text-xs font-bold ${activePage === "checkout" ? "bg-white text-blush-800" : "bg-blush-100 text-blush-700"}">${cartCount}</span>`)}
        </nav>
      </div>
    </header>
  `;
}

function getSidebarMenuState() {
  try {
    return JSON.parse(localStorage.getItem("bouquetstore_sidebar_menus") || '{"openMenu":null}');
  } catch {
    return { openMenu: null };
  }
}

function normalizeToIsoDate(dateStr) {
  if (!dateStr) return getTodayLocalIso();
  const part = String(dateStr).trim().replace("T", " ").split(/\s+/)[0];
  if (/^\d{4}-\d{2}-\d{2}$/.test(part)) return part;
  if (/^\d{2}\/\d{2}\/\d{4}$/.test(part)) {
    const [d, m, y] = part.split("/");
    return `${y}-${m}-${d}`;
  }
  return getTodayLocalIso();
}

function getAllCashEntries(state) {
  const manual = (state.accounting?.cashTransactions || []).map(tx => ({
    ...tx,
    source: "MANUAL",
    monthKey: tx.date.slice(0, 7)
  }));

  const orderCashIns = (state.orders || [])
    .filter(o => o.dpStatus !== "Dibatalkan" && Number(o.dpPaid || 0) > 0)
    .map(o => {
      const isoDate = normalizeToIsoDate(o.createdAt || o.schedule);
      return {
        id: `ORD-${o.orderCode}`,
        date: isoDate,
        monthKey: isoDate.slice(0, 7),
        type: "IN",
        pnlGroup: "SALES",
        category: o.remainingAmount === 0 ? "Pelunasan Order" : "Pembayaran DP Order",
        description: `${o.orderCode} - ${o.customerName} (${o.dpStatus})`,
        account: "QRIS Statis",
        amount: Number(o.dpPaid || 0),
        source: "ORDER"
      };
    });

  return [...orderCashIns, ...manual].sort((a, b) => b.date.localeCompare(a.date));
}

function normalizeWaIntl(wa) {
  const digits = String(wa || "").replace(/\D/g, "");
  if (digits.startsWith("0")) return "62" + digits.slice(1);
  if (digits.startsWith("8")) return "62" + digits;
  return digits;
}

function getCustomerAnalytics(state) {
  const orders = state.orders || [];
  const customers = state.crm?.customers || [];

  return customers.map(c => {
    const cleanWa = normalizeWaIntl(c.wa);
    const custOrders = orders.filter(o => o.dpStatus !== "Dibatalkan" && normalizeWaIntl(o.customerWa) === cleanWa);
    const totalSpent = custOrders.reduce((acc, o) => acc + Number(o.totalAmount || 0), 0);
    const orderCount = custOrders.length;
    const lastOrder = custOrders[0] || null;
    const customCount = custOrders.filter(o => o.items.some(i => i.mode === "CUSTOM")).length;
    const readyCount = custOrders.filter(o => o.items.some(i => i.mode === "READY")).length;

    let segment = "Baru";
    if (totalSpent >= 300000 || orderCount >= 3) segment = "VIP";
    else if (orderCount >= 2) segment = "Repeat Buyer";

    return {
      ...c,
      cleanWa,
      orders: custOrders,
      orderCount,
      totalSpent,
      lastOrderDate: lastOrder ? normalizeToIsoDate(lastOrder.createdAt || lastOrder.schedule) : "-",
      preferenceSummary: customCount > readyCount ? "Cenderung Custom" : readyCount > 0 ? "Produk Jadi" : "Belum ada order",
      segment
    };
  });
}

function syncSidebarSubmenusDOM(openMenu) {
  for (const k of ["master", "custom", "accounting", "crm"]) {
    const isOpen = openMenu === k;
    const subEl = document.getElementById(`sidebar-sub-${k}`);
    const lblEl = document.getElementById(`sidebar-lbl-${k}`);
    if (subEl) subEl.classList.toggle("hidden", !isOpen);
    if (lblEl) lblEl.textContent = isOpen ? "Tutup" : "Buka";
  }
}

function toggleAdminSidebarMenu(key) {
  const st = getSidebarMenuState();
  const nextOpen = st.openMenu === key ? null : key;
  localStorage.setItem("bouquetstore_sidebar_menus", JSON.stringify({ openMenu: nextOpen }));
  syncSidebarSubmenusDOM(nextOpen);
}

function toggleAdminMobileDrawer(forceOpen) {
  const sidebar = document.getElementById("adminSidebar");
  const backdrop = document.getElementById("adminSidebarBackdrop");
  if (!sidebar) return;
  const isOpen = typeof forceOpen === "boolean"
    ? forceOpen
    : sidebar.classList.contains("-translate-x-full");
  sidebar.classList.toggle("-translate-x-full", !isOpen);
  sidebar.classList.toggle("translate-x-0", isOpen);
  if (backdrop) backdrop.classList.toggle("hidden", !isOpen);
  document.body.classList.toggle("overflow-hidden", isOpen && window.innerWidth < 1024);
}

function renderAdminLayoutShell(activePage, activeSubNode = null) {
  const sess = requireAdminAuth();
  if (!sess) return null;
  const state = loadStore();
  if (window.applyBrandTheme) window.applyBrandTheme(state.storeSetup.themePrimaryHex, state.storeSetup.themeBgHex, state.storeSetup.themeCardHex);
  const pendingCount = (state.orders || []).filter(o => o.dpStatus === "Menunggu Verifikasi DP").length;
  const lowStockCount = (state.inventory?.items || []).filter(i => Number(i.stock || 0) <= Number(i.minStock || 0)).length;

  const isMasterActive = activePage === "master" && (activeSubNode === "NODE-PRODUCTS" || activeSubNode === "NODE-CATEGORIES" || activeSubNode === "NODE-SIZES");
  const isCustomActive = activePage === "master" && !isMasterActive;
  const isAccountingActive = activePage === "accounting";
  const isCrmActive = activePage === "crm";
  const openMenu = isMasterActive ? "master" : isCustomActive ? "custom" : isAccountingActive ? "accounting" : isCrmActive ? "crm" : null;
  localStorage.setItem("bouquetstore_sidebar_menus", JSON.stringify({ openMenu }));

  const item = (href, label, key, badge = "") => {
    const active = activePage === key;
    return `<a href="${href}" class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition ${
      active
        ? "bg-blush-600 text-white shadow-sm"
        : "text-stone-600 hover:bg-stone-100 hover:text-ink"
    }">
      <span>${label}</span>
      ${badge}
    </a>`;
  };

  const subItem = (href, label, targetPage, nodeKey, countBadge = "") => {
    const active = activePage === targetPage && activeSubNode === nodeKey;
    return `<a href="${href}" class="flex items-center justify-between rounded-lg px-3 py-2 text-xs transition ${
      active
        ? "bg-blush-50 font-bold text-blush-700 ring-1 ring-blush-200"
        : "font-medium text-stone-600 hover:bg-stone-100 hover:text-ink"
    }">
      <span class="truncate pr-2">${label}</span>
      ${countBadge}
    </a>`;
  };

  const customGroups = state.master.customGroups || [];
  const sidebar = document.getElementById("adminSidebar");
  if (sidebar) {
    sidebar.innerHTML = `
      <div class="flex h-full flex-col justify-between p-4">
        <div>
          <div class="mb-6 flex items-center justify-between gap-2 px-2">
            <div class="flex items-center gap-3">
              ${renderStoreLogoMark(state.storeSetup, "h-10 w-10 rounded-xl text-sm")}
              <div>
                <div class="text-sm font-bold text-ink">${state.storeSetup.storeName}</div>
                <div class="text-[11px] font-medium text-stone-500">Admin Panel</div>
              </div>
            </div>
            <button type="button" onclick="toggleAdminMobileDrawer(false)" aria-label="Tutup Menu"
              class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-stone-200 text-xs font-bold text-stone-500 hover:bg-stone-100 lg:hidden">
              ✕
            </button>
          </div>

          <div class="space-y-1.5">
            ${item(ADMIN_BASE || "/", "Dashboard", "dashboard")}
            ${item(`${ADMIN_BASE}/orders`, "Pemesanan", "orders", pendingCount ? `<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">${pendingCount}</span>` : "")}
            ${item(`${ADMIN_BASE}/stock`, "Stok Barang & Bahan", "stock", lowStockCount ? `<span class="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">${lowStockCount}</span>` : "")}

            <div class="pt-1">
              <button type="button" onclick="toggleAdminSidebarMenu('master')"
                class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition ${
                  isMasterActive ? "bg-ink text-card" : "text-stone-700 hover:bg-stone-100"
                }">
                <span>Master Data</span>
                <span id="sidebar-lbl-master" class="text-[10px] font-bold opacity-75">${openMenu === "master" ? "Tutup" : "Buka"}</span>
              </button>
              <div id="sidebar-sub-master" class="${openMenu === "master" ? "" : "hidden"} ml-3 mt-1 space-y-1 border-l-2 border-stone-200 pl-2.5">
                ${subItem(`${ADMIN_BASE}/master?node=NODE-PRODUCTS`, "Produk Buket Jadi", "master", "NODE-PRODUCTS", `<span class="rounded-full bg-stone-100 px-1.5 py-0.5 text-[10px] text-stone-600">${state.catalogProducts.length}</span>`)}
                ${subItem(`${ADMIN_BASE}/master?node=NODE-CATEGORIES`, "Kategori Produk", "master", "NODE-CATEGORIES")}
                ${subItem(`${ADMIN_BASE}/master?node=NODE-SIZES`, "Kategori Ukuran", "master", "NODE-SIZES")}
              </div>
            </div>

            <div class="pt-1">
              <button type="button" onclick="toggleAdminSidebarMenu('custom')"
                class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition ${
                  isCustomActive ? "bg-ink text-card" : "text-stone-700 hover:bg-stone-100"
                }">
                <span>Custom</span>
                <span id="sidebar-lbl-custom" class="text-[10px] font-bold opacity-75">${openMenu === "custom" ? "Tutup" : "Buka"}</span>
              </button>
              <div id="sidebar-sub-custom" class="${openMenu === "custom" ? "" : "hidden"} ml-3 mt-1 space-y-1 border-l-2 border-stone-200 pl-2.5">
                ${subItem(`${ADMIN_BASE}/master?node=NODE-BUDGET`, "Preset Budget", "master", "NODE-BUDGET")}
                ${customGroups.map(g => subItem(`${ADMIN_BASE}/master?node=${encodeURIComponent(g.id)}`, g.name, "master", g.id, `<span class="rounded-full bg-stone-100 px-1.5 py-0.5 text-[10px] text-stone-600">${g.items.length}</span>`)).join("")}
              </div>
            </div>

            <div class="pt-1">
              <button type="button" onclick="toggleAdminSidebarMenu('accounting')"
                class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition ${
                  isAccountingActive ? "bg-ink text-card" : "text-stone-700 hover:bg-stone-100"
                }">
                <span>Akuntansi</span>
                <span id="sidebar-lbl-accounting" class="text-[10px] font-bold opacity-75">${openMenu === "accounting" ? "Tutup" : "Buka"}</span>
              </button>
              <div id="sidebar-sub-accounting" class="${openMenu === "accounting" ? "" : "hidden"} ml-3 mt-1 space-y-1 border-l-2 border-stone-200 pl-2.5">
                ${subItem(`${ADMIN_BASE}/accounting?tab=cash`, "Transaksi Kas", "accounting", "cash")}
                ${subItem(`${ADMIN_BASE}/accounting?tab=sales`, "Laporan Penjualan", "accounting", "sales")}
                ${subItem(`${ADMIN_BASE}/accounting?tab=cashflow`, "Pemasukan & Pengeluaran", "accounting", "cashflow")}
                ${subItem(`${ADMIN_BASE}/accounting?tab=monthly_cash`, "Laporan Kas Bulanan", "accounting", "monthly_cash")}
                ${subItem(`${ADMIN_BASE}/accounting?tab=pnl`, "Laba Rugi Per Bulan", "accounting", "pnl")}
              </div>
            </div>

            <div class="pt-1">
              <button type="button" onclick="toggleAdminSidebarMenu('crm')"
                class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition ${
                  isCrmActive ? "bg-ink text-card" : "text-stone-700 hover:bg-stone-100"
                }">
                <span>CRM</span>
                <span id="sidebar-lbl-crm" class="text-[10px] font-bold opacity-75">${openMenu === "crm" ? "Tutup" : "Buka"}</span>
              </button>
              <div id="sidebar-sub-crm" class="${openMenu === "crm" ? "" : "hidden"} ml-3 mt-1 space-y-1 border-l-2 border-stone-200 pl-2.5">
                ${subItem(`${ADMIN_BASE}/crm?tab=customers`, "Data Pelanggan", "crm", "customers", `<span class="rounded-full bg-stone-100 px-1.5 py-0.5 text-[10px] text-stone-600">${(state.crm?.customers || []).length}</span>`)}
                ${subItem(`${ADMIN_BASE}/crm?tab=reminders`, "Momen & Follow-Up WA", "crm", "reminders")}
                ${subItem(`${ADMIN_BASE}/crm?tab=vouchers`, "Voucher & Loyalitas", "crm", "vouchers")}
              </div>
            </div>

            <div class="space-y-1 pt-1">
              ${item(`${ADMIN_BASE}/setup`, "Setup Toko", "setup")}
              ${item(`${ADMIN_BASE}/dp`, "Konfigurasi DP", "dp")}
              ${item(`${ADMIN_BASE}/bots`, "Bot Telegram", "bots")}
              ${item(`${ADMIN_BASE}/system`, "Versi & Server", "system")}
            </div>
          </div>

          <div class="mt-6 border-t border-stone-200 pt-4">
            <a href="${STORE_URL}" class="flex items-center rounded-xl px-3.5 py-2 text-xs font-semibold text-stone-500 hover:bg-stone-100 hover:text-ink">
              Lihat Storefront Pelanggan
            </a>
          </div>
        </div>

        <div class="mt-6 rounded-xl border border-stone-200 bg-cream p-3">
          <div class="text-xs font-bold text-ink">${sess.username}</div>
          <div class="text-[11px] text-stone-500">${sess.role || "Owner / Admin"}</div>
          <a href="${ADMIN_BASE}/logout" class="mt-2.5 block w-full rounded-lg border border-stone-300 bg-card px-3 py-1.5 text-center text-xs font-semibold text-rose-700 transition hover:bg-rose-50">
            Keluar (Logout)
          </a>
        </div>
      </div>
    `;
  }

  let bottomNav = document.getElementById("adminMobileBottomNav");
  if (!bottomNav && document.body) {
    bottomNav = document.createElement("nav");
    bottomNav.id = "adminMobileBottomNav";
    bottomNav.setAttribute("aria-label", "Navigasi Cepat Admin");
    bottomNav.className = "fixed inset-x-0 bottom-0 z-40 border-t border-stone-200 bg-card/95 px-1.5 pt-1.5 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] backdrop-blur lg:hidden print:hidden";
    bottomNav.style.paddingBottom = "max(0.375rem, env(safe-area-inset-bottom))";
    document.body.appendChild(bottomNav);
  }
  if (bottomNav) {
    const bItem = (href, label, key, svgPath, badge = "") => {
      const isAct = activePage === key;
      return `
        <a href="${href}" class="relative flex flex-1 flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[10px] font-semibold transition ${
          isAct ? "bg-blush-50 text-blush-700 font-bold" : "text-stone-500 hover:text-ink"
        }">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="${svgPath}"/></svg>
          <span class="truncate max-w-[60px]">${label}</span>
          ${badge}
        </a>
      `;
    };
    const pendingBadge = pendingCount
      ? `<span class="absolute right-2.5 top-0.5 rounded-full bg-amber-500 px-1.5 py-0 text-[9px] font-extrabold text-white">${pendingCount}</span>`
      : "";
    const lowBadge = lowStockCount
      ? `<span class="absolute right-2.5 top-0.5 rounded-full bg-rose-600 px-1.5 py-0 text-[9px] font-extrabold text-white">${lowStockCount}</span>`
      : "";
    bottomNav.innerHTML = `
      <div class="mx-auto flex max-w-md items-center justify-between gap-1">
        ${bItem(ADMIN_BASE || "/", "Home", "dashboard", "M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6")}
        ${bItem(`${ADMIN_BASE}/orders`, "Order", "orders", "M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2", pendingBadge)}
        ${bItem(`${ADMIN_BASE}/stock`, "Stok", "stock", "M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4", lowBadge)}
        ${bItem(`${ADMIN_BASE}/accounting?tab=cash`, "Kas", "accounting", "M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z")}
        <button type="button" onclick="toggleAdminMobileDrawer(true)"
          class="flex flex-1 flex-col items-center justify-center gap-0.5 rounded-xl py-1.5 text-[10px] font-semibold text-stone-600 transition hover:bg-stone-100 hover:text-ink">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
          <span>Menu</span>
        </button>
      </div>
    `;
  }
  return state;
}

function buildEscPosBytes(storeSetup, ord) {
  const lines = [
    storeSetup.storeName.toUpperCase(),
    storeSetup.address,
    "WA: " + storeSetup.whatsappNumber,
    "--------------------------------",
    `No     : ${ord.orderCode}`,
    `Pemesan: ${ord.customerName}`,
    `Jadwal : ${ord.fulfillment} (${ord.schedule})`,
    "--------------------------------",
    ...ord.items.flatMap(it => [
      `${it.name} x${it.qty}`,
      `  ${it.detailsText}`,
      `  Subtotal: ${formatRp(it.subtotal)}`
    ]),
    "--------------------------------",
    `TOTAL        : ${formatRp(ord.totalAmount)}`,
    `DP (QRIS)    : ${formatRp(ord.dpPaid)}`,
    `STATUS       : ${ord.dpStatus}`,
    `SISA TAGIHAN : ${formatRp(ord.remainingAmount)}`,
    "--------------------------------",
    storeSetup.receiptFooter,
    "\n\n\n"
  ].join("\n");

  const encoder = new TextEncoder();
  const init = new Uint8Array([0x1b, 0x40]);
  const body = encoder.encode(lines);
  const cut = new Uint8Array([0x1d, 0x56, 0x41, 0x10]);
  const payload = new Uint8Array(init.length + body.length + cut.length);
  payload.set(init, 0);
  payload.set(body, init.length);
  payload.set(cut, init.length + body.length);
  return payload;
}

// =========================================================
// Shared Table Pagination Helpers
// =========================================================
const TABLE_PAGE_STATE = {};

function getTablePagingState(tableKey, defaultPerPage = 5) {
  if (!TABLE_PAGE_STATE[tableKey]) {
    TABLE_PAGE_STATE[tableKey] = { page: 1, perPage: defaultPerPage };
  }
  return TABLE_PAGE_STATE[tableKey];
}

function setTablePage(tableKey, page) {
  const st = getTablePagingState(tableKey);
  st.page = Math.max(1, Number(page || 1));
}

function setTablePerPage(tableKey, perPage) {
  const st = getTablePagingState(tableKey);
  st.perPage = Math.max(1, Number(perPage || 5));
  st.page = 1;
}

function paginateRows(tableKey, rows, defaultPerPage = 5) {
  const list = Array.isArray(rows) ? rows : [];
  const totalItems = list.length;
  const st = getTablePagingState(tableKey, defaultPerPage);
  const totalPages = Math.max(1, Math.ceil(totalItems / st.perPage));
  const page = Math.min(Math.max(1, st.page), totalPages);
  st.page = page;
  const startIdx = (page - 1) * st.perPage;
  return {
    items: list.slice(startIdx, startIdx + st.perPage),
    page,
    perPage: st.perPage,
    totalItems,
    totalPages,
    startNum: totalItems ? startIdx + 1 : 0,
    endNum: Math.min(totalItems, startIdx + st.perPage)
  };
}

function renderPaginationControls(tableKey, paging, rerenderFnName, perPageOptions = [5, 10, 20, 50]) {
  if (!paging || paging.totalItems === 0) return "";

  const pages = [];
  for (let p = 1; p <= paging.totalPages; p++) {
    if (p === 1 || p === paging.totalPages || Math.abs(p - paging.page) <= 1) {
      pages.push(p);
    } else if (pages[pages.length - 1] !== "...") {
      pages.push("...");
    }
  }

  const pageButtons = pages.map(p => {
    if (p === "...") return `<span class="px-1.5 text-[11px] text-stone-400">...</span>`;
    const active = p === paging.page;
    return `<button type="button" onclick="setTablePage('${tableKey}', ${p}); ${rerenderFnName}()"
      class="min-w-[28px] rounded-lg px-2 py-1 text-[11px] font-bold transition ${
        active
          ? "bg-blush-600 text-white shadow-sm"
          : "border border-stone-200 bg-card text-stone-600 hover:border-blush-500 hover:text-blush-700"
      }">${p}</button>`;
  }).join("");

  return `
    <div class="no-print mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-3 text-xs">
      <div class="flex flex-wrap items-center gap-2.5 text-stone-500">
        <span>Menampilkan <strong class="text-ink">${paging.startNum}–${paging.endNum}</strong> dari <strong class="text-ink">${paging.totalItems}</strong> data</span>
        <select onchange="setTablePerPage('${tableKey}', this.value); ${rerenderFnName}()"
          class="rounded-lg border border-stone-200 bg-card px-2 py-1 text-[11px] font-semibold text-ink outline-none focus:border-blush-500">
          ${perPageOptions.map(n => `<option value="${n}" ${paging.perPage === n ? "selected" : ""}>${n} / halaman</option>`).join("")}
        </select>
      </div>
      <div class="flex flex-wrap items-center gap-1">
        <button type="button" ${paging.page <= 1 ? "disabled" : ""} onclick="setTablePage('${tableKey}', ${paging.page - 1}); ${rerenderFnName}()"
          class="rounded-lg border border-stone-200 bg-card px-2.5 py-1 text-[11px] font-semibold text-stone-600 hover:border-blush-500 disabled:cursor-not-allowed disabled:opacity-40">
          Prev
        </button>
        ${pageButtons}
        <button type="button" ${paging.page >= paging.totalPages ? "disabled" : ""} onclick="setTablePage('${tableKey}', ${paging.page + 1}); ${rerenderFnName}()"
          class="rounded-lg border border-stone-200 bg-card px-2.5 py-1 text-[11px] font-semibold text-stone-600 hover:border-blush-500 disabled:cursor-not-allowed disabled:opacity-40">
          Next
        </button>
      </div>
    </div>
  `;
}

function escapeHtml(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function ensurePaymentProofModal() {
  let modal = document.getElementById("globalPaymentProofModal");
  if (modal) return modal;

  modal = document.createElement("div");
  modal.id = "globalPaymentProofModal";
  modal.className = "no-print fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-sm";
  modal.innerHTML = `
    <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-3 flex items-start justify-between gap-3">
        <div>
          <h2 class="text-base font-bold text-ink">Bukti Pembayaran Pembeli</h2>
          <p id="gpmOrderSubtitle" class="text-xs text-stone-500"></p>
        </div>
        <button type="button" onclick="closePaymentProofModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-600 hover:bg-stone-100">
          Tutup
        </button>
      </div>

      <div id="gpmMetaCard" class="mb-4 grid gap-2 rounded-2xl border border-stone-200 bg-cream/60 p-3.5 text-xs sm:grid-cols-2"></div>

      <div id="gpmImageWrap" class="mb-4 rounded-2xl border border-stone-200 bg-stone-100 p-3 text-center"></div>

      <div class="flex flex-wrap items-center justify-between gap-2">
        <a id="gpmOpenTabLink" href="#" target="_blank" rel="noopener"
          class="hidden rounded-xl border border-stone-200 bg-card px-3.5 py-2 text-xs font-semibold text-stone-700 hover:border-blush-500 hover:text-blush-700">
          Buka Gambar Penuh
        </a>
        <div class="ml-auto flex flex-wrap gap-2">
          <button id="gpmCancelBtn" type="button"
            class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
            Batalkan Pesanan
          </button>
          <button id="gpmVerifyBtn" type="button"
            class="hidden rounded-xl bg-sage-600 px-4 py-2 text-xs font-bold text-white hover:bg-sage-700">
            Verifikasi Pembayaran
          </button>
          <button type="button" onclick="closePaymentProofModal()"
            class="rounded-xl border border-stone-200 px-3.5 py-2 text-xs font-semibold text-stone-600 hover:bg-stone-50">
            Tutup
          </button>
        </div>
      </div>
    </div>
  `;
  modal.addEventListener("click", e => {
    if (e.target === modal) closePaymentProofModal();
  });
  document.body.appendChild(modal);
  return modal;
}

function closePaymentProofModal() {
  const modal = document.getElementById("globalPaymentProofModal");
  if (!modal) return;
  modal.classList.add("hidden");
  modal.classList.remove("flex");
}

function openPaymentProofModal(orderCode, onVerifiedFnName = "") {
  const state = loadStore();
  const ord = (state.orders || []).find(o => o.orderCode === orderCode);
  if (!ord) {
    showToast("Data pesanan tidak ditemukan.");
    return;
  }

  const modal = ensurePaymentProofModal();
  const badgeCls = getOrderStatusBadgeClass(ord.dpStatus);

  document.getElementById("gpmOrderSubtitle").textContent = `${ord.orderCode} • ${ord.customerName} (${ord.customerWa})`;
  document.getElementById("gpmMetaCard").innerHTML = `
    <div>
      <div class="text-[11px] text-stone-500">Status Pembayaran</div>
      <div class="mt-0.5"><span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold ${badgeCls}">${escapeHtml(ord.dpStatus)}</span></div>
      <div class="mt-1.5 text-[11px] text-stone-500">Jadwal: <strong class="text-ink">${escapeHtml(ord.schedule)}</strong></div>
    </div>
    <div class="sm:text-right">
      <div>Total: <strong class="text-ink">${formatRp(ord.totalAmount)}</strong></div>
      <div>Dibayar (QRIS): <strong class="text-sage-700">${formatRp(ord.dpPaid)}</strong></div>
      <div>Sisa: <strong class="text-blush-700">${formatRp(ord.remainingAmount)}</strong></div>
    </div>
  `;

  const imgWrap = document.getElementById("gpmImageWrap");
  const openTabLink = document.getElementById("gpmOpenTabLink");
  if (ord.proofUrl) {
    const safeUrl = escapeHtml(ord.proofUrl);
    imgWrap.innerHTML = `
      <img src="${safeUrl}" alt="Bukti Pembayaran ${escapeHtml(ord.orderCode)}"
        onclick="this.classList.toggle('max-h-[55vh]'); this.classList.toggle('cursor-zoom-out'); this.classList.toggle('cursor-zoom-in');"
        onerror="this.replaceWith(Object.assign(document.createElement('div'), { className: 'py-8 text-xs text-rose-600', textContent: 'Gambar bukti pembayaran tidak ditemukan di server.' }))"
        class="mx-auto max-h-[55vh] w-auto cursor-zoom-in rounded-xl border border-stone-200 bg-white object-contain shadow-sm" />
      <div class="mt-2 text-[11px] text-stone-500">File: ${escapeHtml(ord.proofLabel || ord.orderCode)} • Klik gambar untuk perbesar</div>
    `;
    openTabLink.href = ord.proofUrl;
    openTabLink.classList.remove("hidden");
  } else {
    imgWrap.innerHTML = `
      <div class="py-8 text-xs text-stone-500">
        Belum ada file gambar bukti pembayaran tersimpan.<br/>
        <span class="text-[11px] text-stone-400">Keterangan: ${escapeHtml(ord.proofLabel || "-")}</span>
      </div>
    `;
    openTabLink.classList.add("hidden");
  }

  const cancelBtn = document.getElementById("gpmCancelBtn");
  if (cancelBtn) {
    if (ord.dpStatus !== "Dibatalkan") {
      cancelBtn.classList.remove("hidden");
      cancelBtn.onclick = () => cancelOrderAction(ord.orderCode, onVerifiedFnName);
    } else {
      cancelBtn.classList.add("hidden");
      cancelBtn.onclick = null;
    }
  }

  const verifyBtn = document.getElementById("gpmVerifyBtn");
  if (ord.dpStatus.includes("Menunggu")) {
    verifyBtn.classList.remove("hidden");
    verifyBtn.onclick = () => {
      const freshState = loadStore();
      const targetOrd = (freshState.orders || []).find(o => o.orderCode === orderCode);
      if (!targetOrd) return;
      targetOrd.dpStatus = targetOrd.remainingAmount === 0 ? "Lunas" : "DP Terverifikasi";
      saveStore(freshState);
      closePaymentProofModal();
      if (onVerifiedFnName && typeof window[onVerifiedFnName] === "function") {
        window[onVerifiedFnName]();
      }
      showToast(`${orderCode} berhasil diverifikasi!`);
    };
  } else {
    verifyBtn.classList.add("hidden");
    verifyBtn.onclick = null;
  }

  modal.classList.remove("hidden");
  modal.classList.add("flex");
}

function getOrderStatusBadgeClass(status) {
  if (status === "Lunas") return "bg-sage-100 text-sage-700";
  if (status === "DP Terverifikasi") return "bg-blush-100 text-blush-700";
  if (status === "Dibatalkan") return "bg-rose-100 text-rose-700";
  return "bg-amber-100 text-amber-800";
}

async function cancelOrderAction(orderCode, onDoneFnName = "") {
  if (!orderCode) return;
  const okConfirm = window.confirm(
    `Batalkan pesanan ${orderCode}?\nStok produk/bahan yang sudah terpotong akan dikembalikan otomatis ke inventori.`
  );
  if (!okConfirm) return;

  const res = await apiPostJson(`/api/v1/orders/${encodeURIComponent(orderCode)}/cancel`, {});
  if (!res.ok) {
    showToast(res.data?.message || "Gagal membatalkan pesanan.");
    return;
  }

  if (res.data?.state) {
    window.__INITIAL_STATE__ = res.data.state;
  } else {
    const state = loadStore();
    const ord = (state.orders || []).find(o => o.orderCode === orderCode);
    if (ord) {
      ord.dpStatus = "Dibatalkan";
      ord.dpPaid = 0;
      ord.remainingAmount = 0;
    }
  }

  closePaymentProofModal();
  if (onDoneFnName && typeof window[onDoneFnName] === "function") {
    window[onDoneFnName]();
  }
  const restoredCount = Array.isArray(res.data?.restored) ? res.data.restored.length : 0;
  showToast(
    restoredCount > 0
      ? `Pesanan ${orderCode} dibatalkan (${restoredCount} item stok dikembalikan).`
      : `Pesanan ${orderCode} berhasil dibatalkan.`
  );
}
