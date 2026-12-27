<?php
use App\Core\View;
?>
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
  <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
    <div>
      <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Custom Bouquet Builder</span>
      <h1 class="font-display text-2xl font-bold text-ink">Rancang Buket Sesuai Budget Anda</h1>
      <p class="mt-0.5 text-xs text-stone-500 sm:text-sm">Seluruh pilihan, harga, dan stok bahan di bawah mengikuti Master Data &amp; Stok toko.</p>
    </div>
    <button onclick="resetDraft()" class="rounded-xl border border-stone-200 bg-card px-4 py-2 text-xs font-semibold text-stone-700 hover:border-blush-500 hover:text-blush-700">
      Reset Racikan
    </button>
  </div>

  <div class="grid items-start gap-6 lg:grid-cols-12">
    <div class="space-y-5 lg:col-span-8">
      <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
        <div class="mb-3 flex items-center justify-between">
          <h2 class="flex items-center gap-2.5 text-base font-bold">
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blush-100 text-xs font-extrabold text-blush-700">1</span>
            Target Budget Anda
          </h2>
          <span id="budgetBadge" class="rounded-full bg-blush-50 px-3 py-1 text-xs font-bold text-blush-700">Rp 150.000</span>
        </div>
        <div id="budgetPresetsWrap" class="mb-3 flex flex-wrap gap-2"></div>
        <label class="mb-1 block text-xs font-semibold text-stone-500">Atau masukkan nominal budget sendiri (Rp)</label>
        <input id="budgetInput" type="number" min="25000" step="5000"
          class="w-full rounded-xl border border-stone-200 px-4 py-2.5 text-sm font-semibold outline-none focus:border-blush-500 focus:ring-2 focus:ring-blush-100" />
      </section>

      <div id="dynamicGroupsContainer" class="space-y-5"></div>

      <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
        <h2 class="mb-3 flex items-center gap-2.5 text-base font-bold">
          <span id="greetingStepNum" class="flex h-6 w-6 items-center justify-center rounded-full bg-blush-100 text-xs font-extrabold text-blush-700">8</span>
          Kartu Ucapan &amp; Catatan Florist
        </h2>
        <div class="space-y-3">
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Isi Kartu Ucapan (Untuk Penerima - Opsional)</label>
            <textarea id="greetingInput" rows="2" placeholder="Contoh: Happy Graduation Sinta! Semoga sukses selalu."
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500"></textarea>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Catatan untuk Toko / Florist (Opsional)</label>
            <textarea id="floristNoteInput" rows="2" placeholder="Contoh: Tolong rangkai lebih rimbun, pita warna gold, ambil jam 10 pagi."
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500"></textarea>
          </div>
        </div>
      </section>
    </div>

    <aside class="lg:sticky lg:top-24 lg:col-span-4">
      <div class="rounded-3xl border border-stone-200 bg-card p-6 shadow-md">
        <h3 class="font-display text-lg font-bold text-ink">Ringkasan Custom Buket</h3>

        <div class="mt-4 space-y-1.5 text-sm">
          <div class="flex justify-between">
            <span class="text-stone-500">Target Budget</span>
            <strong id="sumBudget">Rp 150.000</strong>
          </div>
          <div class="flex items-baseline justify-between">
            <span class="text-stone-500">Total Estimasi</span>
            <strong id="sumTotal" class="text-xl font-extrabold text-blush-700">Rp 0</strong>
          </div>
        </div>

        <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-stone-100">
          <div id="budgetBar" class="h-full rounded-full transition-all duration-300" style="width:0%"></div>
        </div>

        <div class="mt-2.5 flex items-center justify-between">
          <span id="budgetStatusPill" class="rounded-full px-2.5 py-0.5 text-xs font-bold"></span>
          <span id="budgetDiffLabel" class="text-xs font-medium text-stone-500"></span>
        </div>

        <div id="summaryDetails" class="my-4 space-y-2 border-y border-dashed border-stone-200 py-4 text-xs leading-relaxed text-stone-700"></div>

        <div id="dpEstimateInfo" class="mb-4 rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900"></div>

        <button id="addToCartBtn" class="w-full rounded-xl bg-blush-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-blush-600/20 transition hover:bg-blush-700">
          + Masukkan ke Keranjang &amp; Checkout
        </button>
      </div>
    </aside>
  </div>
</main>

<script>
  let store = loadStore();
  let draft = {
    budget: 150000,
    selections: {},
    greetingText: "",
    floristNote: ""
  };

  function getItemStockInfo(groupId, itemId) {
    const stockItem = getStockItemByLink(store, "CUSTOM_ITEM", groupId, itemId);
    if (!stockItem) return { linked: false, avail: null, unit: "", minStock: 0, outOfStock: false };
    const avail = getEffectiveAvailableStock(store, "CUSTOM_ITEM", groupId, itemId, true);
    return {
      linked: true,
      avail,
      unit: stockItem.unit || "pcs",
      minStock: Number(stockItem.minStock || 0),
      outOfStock: avail <= 0
    };
  }

  function renderStockBadgeHtml(stInfo) {
    if (!stInfo.linked) return "";
    if (stInfo.outOfStock) return `<span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700">Stok Habis</span>`;
    if (stInfo.avail <= stInfo.minStock) return `<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Sisa ${stInfo.avail} ${stInfo.unit}</span>`;
    return `<span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold text-stone-600">Stok: ${stInfo.avail} ${stInfo.unit}</span>`;
  }

  function initDefaultSelections() {
    const groups = (store.master.customGroups || []).filter(g => g.isActive !== false);
    for (const g of groups) {
      if (draft.selections[g.id] !== undefined) continue;
      const avail = g.items.filter(it => it.inStock !== false && !getItemStockInfo(g.id, it.id).outOfStock);
      if (g.selectionMode === "SINGLE") {
        draft.selections[g.id] = g.id === "GRP-SIZE" && avail[2] ? avail[2].id : (avail[0]?.id || null);
      } else if (g.selectionMode === "COLOR_SWATCH") {
        draft.selections[g.id] = avail[0] ? [avail[0].id] : [];
      } else if (g.selectionMode === "MULTI_QTY") {
        const obj = {};
        if (g.id === "GRP-FILLING" && avail[0]) {
          const stInfo = getItemStockInfo(g.id, avail[0].id);
          const initQty = stInfo.linked ? Math.min(2, stInfo.avail) : 2;
          if (initQty > 0) obj[avail[0].id] = initQty;
        }
        draft.selections[g.id] = obj;
      } else {
        draft.selections[g.id] = [];
      }
    }
  }

  function getVisibleItemsForGroup(group) {
    let items = group.items.filter(it => it.inStock !== false);
    if (group.filterByGroupId) {
      const parentSel = draft.selections[group.filterByGroupId];
      if (parentSel) items = items.filter(it => !it.parentItemId || it.parentItemId === parentSel);
    }
    return items;
  }

  function getMaxSlotsLimit() {
    const sizeGroup = (store.master.customGroups || []).find(g => g.id === "GRP-SIZE");
    if (!sizeGroup) return 99;
    const sz = sizeGroup.items.find(x => x.id === draft.selections["GRP-SIZE"]);
    return sz?.maxSlots || 99;
  }

  function computeSummary() {
    const groups = (store.master.customGroups || []).filter(g => g.isActive !== false);
    const selectedSizeId = draft.selections["GRP-SIZE"];
    let total = 0;
    const groupSummaries = [];
    const missingRequired = [];
    const selectedComponents = [];

    for (const g of groups) {
      const visibleItems = getVisibleItemsForGroup(g);
      const sel = draft.selections[g.id];

      if (g.selectionMode === "SINGLE") {
        const candidate = visibleItems.find(x => x.id === sel && !getItemStockInfo(g.id, x.id).outOfStock)
          || visibleItems.find(x => !getItemStockInfo(g.id, x.id).outOfStock);
        if (candidate) {
          const effPrice = getItemEffectivePrice(candidate, selectedSizeId);
          total += effPrice;
          groupSummaries.push({ groupName: g.name, text: candidate.name, subtotal: effPrice });
          selectedComponents.push({ groupId: g.id, itemId: candidate.id, name: candidate.name, qty: 1 });
        } else if (g.required) {
          missingRequired.push(g.name);
        }
      } else if (g.selectionMode === "MULTI_QTY") {
        const qtyMap = sel || {};
        const chosenList = [];
        let grpSub = 0;
        for (const it of visibleItems) {
          const stInfo = getItemStockInfo(g.id, it.id);
          let q = Number(qtyMap[it.id] || 0);
          if (stInfo.linked) q = Math.min(q, stInfo.avail);
          if (q > 0) {
            grpSub += getItemEffectivePrice(it, selectedSizeId) * q;
            chosenList.push(`${it.name} x${q}`);
            selectedComponents.push({ groupId: g.id, itemId: it.id, name: it.name, qty: q });
          }
        }
        total += grpSub;
        if (chosenList.length) groupSummaries.push({ groupName: g.name, text: chosenList.join(", "), subtotal: grpSub });
        else if (g.required) missingRequired.push(g.name);
      } else {
        const ids = Array.isArray(sel) ? sel : [];
        const chosenItems = visibleItems.filter(it => ids.includes(it.id) && !getItemStockInfo(g.id, it.id).outOfStock);
        const grpSub = chosenItems.reduce((acc, it) => acc + getItemEffectivePrice(it, selectedSizeId), 0);
        total += grpSub;
        if (chosenItems.length) {
          groupSummaries.push({ groupName: g.name, text: chosenItems.map(x => x.name).join(", "), subtotal: grpSub });
          for (const x of chosenItems) selectedComponents.push({ groupId: g.id, itemId: x.id, name: x.name, qty: 1 });
        } else if (g.required) {
          missingRequired.push(g.name);
        }
      }
    }

    return { budget: Number(draft.budget || 0), total, groupSummaries, missingRequired, selectedComponents };
  }

  function renderAll() {
    store = loadStore();
    initDefaultSelections();
    renderCustomerNavbar("custom");

    document.getElementById("budgetBadge").textContent = formatRp(draft.budget);
    document.getElementById("budgetInput").value = draft.budget;
    document.getElementById("budgetPresetsWrap").innerHTML = (store.master.budgetPresets || []).map(val => `
      <button type="button" onclick="setBudget(${val})" class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition ${
        Number(draft.budget) === val ? "bg-ink text-card" : "border border-stone-200 bg-stone-50 text-stone-700 hover:border-blush-500"
      }">${formatRp(val)}</button>
    `).join("");

    const groups = (store.master.customGroups || []).filter(g => g.isActive !== false);
    document.getElementById("greetingStepNum").textContent = groups.length + 2;

    const maxSlots = getMaxSlotsLimit();
    const selectedSizeId = draft.selections["GRP-SIZE"];
    document.getElementById("dynamicGroupsContainer").innerHTML = groups.map((g, idx) => {
      const stepNum = idx + 2;
      const items = getVisibleItemsForGroup(g);
      const sel = draft.selections[g.id];
      let bodyHtml = "";
      let headerExtra = `<span class="text-xs text-stone-500">${g.subtitle || ""}</span>`;

      if (g.selectionMode === "SINGLE") {
        bodyHtml = `<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">` +
          items.map(it => {
            const stInfo = getItemStockInfo(g.id, it.id);
            const active = !stInfo.outOfStock && sel === it.id;
            const effPrice = getItemEffectivePrice(it, selectedSizeId);
            return `
              <button type="button" ${stInfo.outOfStock ? "disabled" : ""} onclick="selectSingle('${g.id}', '${it.id}')" class="rounded-xl border p-3.5 text-left transition ${
                stInfo.outOfStock
                  ? "cursor-not-allowed border-stone-200 bg-stone-50 opacity-60"
                  : active ? "border-blush-600 bg-blush-50 ring-2 ring-blush-200" : "border-stone-200 bg-card hover:border-blush-400"
              }">
                <div class="flex items-start justify-between gap-1.5">
                  <div class="text-sm font-bold text-ink">${it.name}</div>
                  ${renderStockBadgeHtml(stInfo)}
                </div>
                <div class="mt-0.5 text-[11px] text-stone-500">${it.desc || ""}${it.maxSlots ? ` • Maks ${it.maxSlots} slot` : ""}</div>
                <div class="mt-1.5 text-xs font-bold text-blush-700">${effPrice > 0 ? formatRp(effPrice) : "Termasuk"}</div>
              </button>
            `;
          }).join("") + `</div>`;
      } else if (g.selectionMode === "MULTI_QTY") {
        const qtyMap = sel || {};
        const slotsUsed = items.reduce((acc, it) => acc + Number(qtyMap[it.id] || 0) * Number(it.slots || 1), 0);
        if (g.id === "GRP-FILLING") {
          headerExtra = `<span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-ink-soft">Slot: ${slotsUsed} / ${maxSlots}</span>`;
        }
        bodyHtml = items.length ? `<div class="space-y-2.5">` + items.map(it => {
          const stInfo = getItemStockInfo(g.id, it.id);
          const q = stInfo.linked ? Math.min(Number(qtyMap[it.id] || 0), stInfo.avail) : Number(qtyMap[it.id] || 0);
          const effPrice = getItemEffectivePrice(it, selectedSizeId);
          const atMaxStock = stInfo.linked && q >= stInfo.avail;
          return `
            <div class="flex items-center justify-between rounded-xl border border-stone-200 px-3.5 py-2.5 ${stInfo.outOfStock ? 'bg-stone-50 opacity-65' : ''}">
              <div>
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-sm font-semibold text-ink">${it.name}</span>
                  ${renderStockBadgeHtml(stInfo)}
                </div>
                <div class="text-xs text-stone-500">${formatRp(effPrice)} ${it.desc ? "• " + it.desc : ""}</div>
              </div>
              <div class="flex items-center gap-2.5">
                <button type="button" ${q <= 0 ? "disabled" : ""} onclick="changeMultiQty('${g.id}', '${it.id}', -1)" class="h-8 w-8 rounded-lg border border-stone-200 bg-stone-50 font-bold hover:bg-stone-100 disabled:opacity-40">-</button>
                <span class="w-5 text-center text-sm font-bold">${q}</span>
                <button type="button" ${stInfo.outOfStock || atMaxStock ? "disabled" : ""} onclick="changeMultiQty('${g.id}', '${it.id}', 1)" class="h-8 w-8 rounded-lg border border-stone-200 bg-stone-50 font-bold hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-40">+</button>
              </div>
            </div>
          `;
        }).join("") + `</div>` : `<p class="rounded-xl border border-dashed border-stone-300 p-4 text-center text-xs text-stone-500">Belum ada item aktif pada kategori ini.</p>`;
      } else if (g.selectionMode === "COLOR_SWATCH") {
        const ids = Array.isArray(sel) ? sel : [];
        bodyHtml = `<div class="flex flex-wrap gap-2.5">` + items.map(it => {
          const stInfo = getItemStockInfo(g.id, it.id);
          const active = !stInfo.outOfStock && ids.includes(it.id);
          const effPrice = getItemEffectivePrice(it, selectedSizeId);
          return `
            <button type="button" ${stInfo.outOfStock ? "disabled" : ""} onclick="toggleMultiCheck('${g.id}', '${it.id}', ${g.maxSelect || 2})" class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition ${
              stInfo.outOfStock
                ? "cursor-not-allowed border-stone-200 bg-stone-50 text-stone-400 opacity-60"
                : active ? "border-blush-600 bg-blush-50 text-blush-700 ring-1 ring-blush-400" : "border-stone-200 bg-card text-stone-700 hover:border-blush-400"
            }">
              <span class="h-4 w-4 rounded-full border border-black/15" style="background:${it.hex || '#ccc'}"></span>
              <span>${it.name}${effPrice > 0 ? ` (+${formatRp(effPrice)})` : ""}${stInfo.outOfStock ? " (Habis)" : ""}</span>
            </button>
          `;
        }).join("") + `</div>`;
      } else {
        const ids = Array.isArray(sel) ? sel : [];
        bodyHtml = items.length ? `<div class="space-y-2">` + items.map(it => {
          const stInfo = getItemStockInfo(g.id, it.id);
          const checked = !stInfo.outOfStock && ids.includes(it.id);
          const effPrice = getItemEffectivePrice(it, selectedSizeId);
          return `
            <label class="flex items-center justify-between rounded-xl border border-stone-200 px-3.5 py-2.5 ${stInfo.outOfStock ? 'cursor-not-allowed bg-stone-50 opacity-60' : 'cursor-pointer hover:bg-stone-50'}">
              <span class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                <input type="checkbox" ${checked ? "checked" : ""} ${stInfo.outOfStock ? "disabled" : ""} onchange="toggleMultiCheck('${g.id}', '${it.id}', 99)" class="h-4 w-4 rounded accent-blush-600" />
                <span>${it.name} ${it.desc ? `<span class="text-xs font-normal text-stone-500">(${it.desc})</span>` : ""}</span>
                ${renderStockBadgeHtml(stInfo)}
              </span>
              <span class="text-xs font-bold text-blush-700">${effPrice > 0 ? "+" + formatRp(effPrice) : "Gratis"}</span>
            </label>
          `;
        }).join("") + `</div>` : `<p class="rounded-xl border border-dashed border-stone-300 p-4 text-center text-xs text-stone-500">Belum ada item aktif pada kategori ini.</p>`;
      }

      return `
        <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
          <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2.5 text-base font-bold">
              <span class="flex h-6 w-6 items-center justify-center rounded-full bg-blush-100 text-xs font-extrabold text-blush-700">${stepNum}</span>
              ${g.name}
            </h2>
            ${headerExtra}
          </div>
          ${bodyHtml}
        </section>
      `;
    }).join("");

    document.getElementById("greetingInput").value = draft.greetingText || "";
    document.getElementById("floristNoteInput").value = draft.floristNote || "";
    renderSummary(computeSummary());
  }

  function renderSummary(summary) {
    document.getElementById("sumBudget").textContent = formatRp(summary.budget);
    document.getElementById("sumTotal").textContent = formatRp(summary.total);

    const pct = summary.budget > 0 ? Math.min(100, Math.round((summary.total / summary.budget) * 100)) : 100;
    const bar = document.getElementById("budgetBar");
    const pill = document.getElementById("budgetStatusPill");
    const diffEl = document.getElementById("budgetDiffLabel");
    const diff = summary.budget - summary.total;

    bar.style.width = pct + "%";
    if (diff < 0) {
      bar.className = "h-full rounded-full bg-rose-600 transition-all duration-300";
      pill.className = "rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-700";
      pill.textContent = "Melebihi Budget";
      diffEl.textContent = `Lebih ${formatRp(Math.abs(diff))}`;
    } else {
      bar.className = "h-full rounded-full bg-sage-600 transition-all duration-300";
      pill.className = "rounded-full bg-sage-100 px-2.5 py-0.5 text-xs font-bold text-sage-700";
      pill.textContent = summary.total >= summary.budget * 0.85 ? "Pas & Optimal" : "Sesuai Budget";
      diffEl.textContent = `Sisa ${formatRp(diff)}`;
    }

    const summaryRows = summary.groupSummaries.map(gs => `<div><strong>${gs.groupName}:</strong> ${gs.text}</div>`);
    if (draft.greetingText && draft.greetingText.trim()) {
      summaryRows.push(`<div><strong>Kartu Ucapan:</strong> "${draft.greetingText.trim()}"</div>`);
    }
    if (draft.floristNote && draft.floristNote.trim()) {
      summaryRows.push(`<div><strong>Catatan Florist:</strong> "${draft.floristNote.trim()}"</div>`);
    }
    document.getElementById("summaryDetails").innerHTML = summaryRows.length
      ? summaryRows.join("")
      : `<div class="text-stone-400">Belum ada komponen terpilih</div>`;

    const dpCalc = calculateDpForTotal(store.storeSetup, summary.total, "DP");
    document.getElementById("dpEstimateInfo").innerHTML =
      `Estimasi pembayaran awal (${dpCalc.label}): <strong>${formatRp(dpCalc.payNow)}</strong>`;
  }

  function setBudget(val) { draft.budget = val; renderAll(); }
  document.getElementById("budgetInput").addEventListener("input", e => { draft.budget = Math.max(0, Number(e.target.value || 0)); renderAll(); });

  function selectSingle(groupId, itemId) {
    if (getItemStockInfo(groupId, itemId).outOfStock) return showToast("Stok item ini sedang habis.");
    draft.selections[groupId] = itemId;
    for (const g of store.master.customGroups) {
      if (g.filterByGroupId === groupId) {
        draft.selections[g.id] = g.selectionMode === "MULTI_QTY" ? {} : [];
        const vis = getVisibleItemsForGroup(g).filter(x => !getItemStockInfo(g.id, x.id).outOfStock);
        if (g.selectionMode === "MULTI_QTY" && vis[0]) draft.selections[g.id][vis[0].id] = 1;
      }
    }
    renderAll();
  }

  function changeMultiQty(groupId, itemId, delta) {
    const grp = store.master.customGroups.find(g => g.id === groupId);
    const item = grp?.items.find(x => x.id === itemId);
    if (!grp || !item) return;

    const qtyMap = draft.selections[groupId] || {};
    const next = Math.max(0, Number(qtyMap[itemId] || 0) + delta);
    const stInfo = getItemStockInfo(groupId, itemId);
    if (delta > 0 && stInfo.linked && next > stInfo.avail) return showToast(`Stok "${item.name}" tersisa ${stInfo.avail} ${stInfo.unit}.`);

    if (delta > 0 && groupId === "GRP-FILLING") {
      const vis = getVisibleItemsForGroup(grp);
      const used = vis.reduce((acc, it) => acc + Number(qtyMap[it.id] || 0) * Number(it.slots || 1), 0);
      const limit = getMaxSlotsLimit();
      if (used + Number(item.slots || 1) > limit) return showToast(`Maksimal ${limit} slot untuk ukuran terpilih.`);
    }
    qtyMap[itemId] = next;
    draft.selections[groupId] = qtyMap;
    renderAll();
  }

  function toggleMultiCheck(groupId, itemId, maxSel) {
    const grp = store.master.customGroups.find(g => g.id === groupId);
    const arr = Array.isArray(draft.selections[groupId]) ? [...draft.selections[groupId]] : [];
    const idx = arr.indexOf(itemId);
    if (idx >= 0) {
      if (grp?.required && arr.length === 1) return showToast(`Minimal pilih 1 item untuk ${grp.name}.`);
      arr.splice(idx, 1);
    } else {
      if (getItemStockInfo(groupId, itemId).outOfStock) return showToast("Stok item ini sedang habis.");
      if (maxSel && arr.length >= maxSel) arr.shift();
      arr.push(itemId);
    }
    draft.selections[groupId] = arr;
    renderAll();
  }

  document.getElementById("greetingInput").addEventListener("input", e => { draft.greetingText = e.target.value; renderSummary(computeSummary()); });
  document.getElementById("floristNoteInput").addEventListener("input", e => { draft.floristNote = e.target.value; renderSummary(computeSummary()); });
  function resetDraft() { draft = { budget: 150000, selections: {}, greetingText: "", floristNote: "" }; renderAll(); }

  document.getElementById("addToCartBtn").addEventListener("click", async () => {
    const summary = computeSummary();
    if (summary.missingRequired.length) return showToast(`Mohon lengkapi pilihan wajib: ${summary.missingRequired.join(", ")}`);
    store = loadStore();
    for (const comp of summary.selectedComponents) {
      const avail = getEffectiveAvailableStock(store, "CUSTOM_ITEM", comp.groupId, comp.itemId, true);
      if (avail !== null && comp.qty > avail) return showToast(`Stok "${comp.name}" tidak mencukupi (tersisa ${avail}).`);
    }

    const greetingCard = (draft.greetingText || "").trim();
    const floristNote = (draft.floristNote || "").trim();
    const summaryText = [
      `Budget: ${formatRp(summary.budget)}`,
      ...summary.groupSummaries.map(gs => `${gs.groupName}: ${gs.text}`),
      `Kartu Ucapan: "${greetingCard || "-"}"`,
      `Catatan: "${floristNote || "-"}"`
    ].join(" | ");

    store.cart.push({
      cartId: "CART-" + Date.now(),
      mode: "CUSTOM",
      name: `Custom Buket (${summary.groupSummaries.slice(0, 2).map(x => x.text).join(" - ") || "Racikan"})`,
      qty: 1,
      unitPrice: summary.total,
      details: {
        budget: summary.budget,
        components: summary.selectedComponents,
        greetingCard,
        floristNote,
        summaryText
      }
    });
    await apiPostJson("/api/v1/cart", { cart: store.cart });
    window.location.href = `${BASE_URL}/checkout`;
  });

  renderAll();
</script>
