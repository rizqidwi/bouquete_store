<?php
use App\Core\View;
?>
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
  <div class="mb-6">
    <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Checkout &amp; Konfirmasi DP</span>
    <h1 class="font-display text-2xl font-bold text-ink">Keranjang, Pembayaran QRIS Statis &amp; Kirim ke WhatsApp</h1>
  </div>

  <div class="grid items-start gap-6 lg:grid-cols-12">
    <div class="space-y-5 lg:col-span-7">
      <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-base font-bold text-ink">Daftar Pesanan Anda</h2>
          <div class="flex gap-2">
            <a href="<?= View::e($baseUrl) ?>/" class="rounded-lg border border-stone-200 bg-card px-3 py-1.5 text-xs font-semibold hover:border-blush-500">+ Buket Jadi</a>
            <a href="<?= View::e($baseUrl) ?>/custom-bouquet" class="rounded-lg border border-stone-200 bg-card px-3 py-1.5 text-xs font-semibold hover:border-blush-500">+ Custom Buket</a>
          </div>
        </div>
        <div id="cartList" class="space-y-3"></div>
      </section>

      <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
        <h2 class="mb-4 text-base font-bold text-ink">Data Pemesan &amp; Jadwal Pengambilan</h2>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Nama Pemesan *</label>
            <input id="custName" type="text" placeholder="Contoh: Rina Putri" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Nomor WhatsApp *</label>
            <input id="custWa" type="text" placeholder="0812..." class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Metode Pengambilan</label>
            <select id="custFulfillment" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500">
              <option value="Ambil di Toko">Ambil di Toko</option>
              <option value="Kirim Kurir Instan">Kirim Kurir Instan</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Jadwal Ambil / Kirim</label>
            <input id="custSchedule" type="datetime-local" value="" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div id="addressWrap" class="hidden sm:col-span-2">
            <label class="mb-1 block text-xs font-semibold text-stone-600">Alamat Pengiriman Lengkap</label>
            <textarea id="custAddress" rows="2" placeholder="Masukkan alamat lengkap penerima..." class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-blush-500"></textarea>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Momen Acara (Opsional - Pengingat)</label>
            <input id="custOccasionLabel" type="text" placeholder="Contoh: Wisuda / Anniversary / Ultah" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Tanggal Momen (Opsional)</label>
            <input id="custOccasionDate" type="date" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
        </div>
      </section>
    </div>

    <div class="space-y-5 lg:col-span-5">
      <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-base font-bold text-ink">Pembayaran QRIS Statis</h2>
          <span id="dpRuleBadge" class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">Wajib DP</span>
        </div>

        <div class="mb-4 rounded-xl border border-stone-200 bg-stone-50 p-3">
          <label class="mb-1 block text-xs font-semibold text-stone-600">Punya Kode Voucher? (Contoh: REPEAT10)</label>
          <div class="flex gap-2">
            <input id="voucherCodeInput" type="text" placeholder="Masukkan kode promo" class="flex-1 rounded-xl border border-stone-200 bg-card px-3 py-2 text-xs uppercase outline-none focus:border-blush-500" />
            <button type="button" onclick="applyCheckoutVoucher()" class="rounded-xl bg-ink px-3.5 py-2 text-xs font-bold text-card hover:opacity-90">Terapkan</button>
          </div>
          <div id="voucherStatusMsg" class="mt-1.5 text-[11px] text-stone-500"></div>
          <div id="activeVouchersHint" class="mt-2 flex flex-wrap gap-1.5"></div>
        </div>

        <div id="paymentChoices" class="mb-4"></div>

        <div class="rounded-2xl border-2 border-dashed border-stone-200 bg-stone-50 p-5 text-center">
          <div id="qrisMerchantName" class="text-sm font-extrabold tracking-wide text-ink"></div>
          <div class="mb-3 text-[11px] text-stone-500">QRIS Statis Resmi Toko</div>
          <div id="qrisSvgWrap"></div>
          <div class="mt-3 text-xs text-stone-500">Nominal wajib ditransfer sekarang:</div>
          <div id="payNowDisplay" class="my-1 text-2xl font-extrabold text-blush-700">Rp 0</div>
          <button id="copyNominalBtn" type="button" class="rounded-lg border border-stone-300 bg-card px-3 py-1.5 text-xs font-semibold hover:border-blush-500">
            Salin Nominal
          </button>
          <div class="mt-3 text-xs text-stone-600">
            Sisa pelunasan saat ambil/kirim: <strong id="remainingDisplay">Rp 0</strong>
          </div>
        </div>

        <div class="mt-4">
          <label class="mb-1 block text-xs font-semibold text-stone-600">Upload Bukti Pembayaran QRIS *</label>
          <input id="proofInput" type="file" accept="image/jpeg,image/png,image/webp,image/*" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
          <div class="mt-2 flex items-center gap-2.5">
            <img id="proofPreviewImg" src="" alt="Preview Bukti" class="hidden h-12 w-12 rounded-lg border border-stone-200 object-cover" />
            <span id="proofLabel" class="text-xs text-stone-500">Belum ada bukti diupload</span>
          </div>
        </div>

        <button id="submitWaBtn" type="button" class="mt-5 w-full rounded-xl bg-sage-600 px-4 py-3 text-sm font-bold text-white shadow-md transition hover:bg-sage-700">
          Buat Pesanan &amp; Kirim ke WhatsApp Toko
        </button>
      </section>

      <section id="waSuccessCard" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm">
        <div class="mb-2 flex items-center justify-between">
          <h3 class="text-sm font-bold text-emerald-900">Pesanan Berhasil Dibuat!</h3>
          <span id="orderCodeBadge" class="rounded-full bg-card px-3 py-0.5 text-xs font-extrabold text-emerald-800"></span>
        </div>
        <p class="mb-3 text-xs text-emerald-800">Anda sedang dialihkan ke WhatsApp toko. Jika tidak otomatis terbuka, klik tombol di bawah:</p>
        <div id="waProofPreviewWrap" class="mb-3 hidden items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-card p-2.5">
          <div class="flex items-center gap-2.5">
            <img id="waProofThumb" src="" alt="Bukti Pembayaran" class="h-12 w-12 rounded-lg border border-stone-200 object-cover" />
            <div>
              <div class="text-[11px] font-bold text-emerald-900">Bukti Pembayaran Terkirim</div>
              <div id="waProofName" class="text-[10px] text-stone-500"></div>
            </div>
          </div>
          <a id="waProofLink" href="#" target="_blank" rel="noopener" class="rounded-lg border border-emerald-300 px-2.5 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-50">
            Lihat Bukti
          </a>
        </div>
        <pre id="waPreviewBox" class="max-h-60 overflow-y-auto whitespace-pre-wrap rounded-xl border border-emerald-200 bg-card p-3 font-mono text-[11px] text-ink"></pre>
        <div class="mt-3 flex gap-2">
          <a id="waOpenLink" href="#" target="_blank" rel="noopener" class="flex-1 rounded-xl bg-sage-600 px-4 py-2.5 text-center text-xs font-bold text-white hover:bg-sage-700">
            Buka WhatsApp Sekarang
          </a>
          <button id="copyWaBtn" type="button" class="rounded-xl border border-emerald-300 bg-card px-3.5 py-2.5 text-xs font-semibold text-emerald-900">Salin</button>
        </div>
      </section>
    </div>
  </div>
</main>

<script>
  let paymentChoice = "DP";
  let proofFileName = "";
  let proofImageData = "";
  let appliedVoucher = null;
  const uniqueSeed = 128;

  function getDefaultScheduleValue() {
    const dt = new Date(Date.now() + 2 * 60 * 60 * 1000);
    const y = dt.getFullYear();
    const m = String(dt.getMonth() + 1).padStart(2, "0");
    const d = String(dt.getDate()).padStart(2, "0");
    const hh = String(dt.getHours()).padStart(2, "0");
    const mm = String(Math.floor(dt.getMinutes() / 15) * 15).padStart(2, "0");
    return `${y}-${m}-${d}T${hh}:${mm}`;
  }

  (function initDefaultSchedule() {
    const el = document.getElementById("custSchedule");
    if (el && !el.value) {
      el.value = getDefaultScheduleValue();
    }
  })();

  function getDiscountedTotals(state) {
    const subtotal = state.cart.reduce((acc, it) => acc + it.unitPrice * it.qty, 0);
    const totalQty = state.cart.reduce((acc, it) => acc + Number(it.qty || 0), 0);
    let discount = 0;
    const check = appliedVoucher ? validateVoucherEligibility(appliedVoucher, subtotal, totalQty) : { valid: false };
    if (appliedVoucher && check.valid) {
      discount = appliedVoucher.type === "PERCENT"
        ? Math.round(subtotal * (Number(appliedVoucher.value || 0) / 100))
        : Math.min(subtotal, Number(appliedVoucher.value || 0));
    }
    return { subtotal, totalQty, discount, grandTotal: Math.max(0, subtotal - discount), voucherCheck: check };
  }

  function selectPromoChip(code) {
    document.getElementById("voucherCodeInput").value = code;
    applyCheckoutVoucher();
  }

  function applyCheckoutVoucher() {
    const code = document.getElementById("voucherCodeInput").value.trim().toUpperCase();
    const msgEl = document.getElementById("voucherStatusMsg");
    if (!code) {
      appliedVoucher = null;
      msgEl.textContent = "";
      return renderCheckout();
    }
    const state = loadStore();
    const found = (state.crm?.vouchers || []).find(v => v.isActive && v.code.toUpperCase() === code);
    const subtotal = state.cart.reduce((acc, it) => acc + it.unitPrice * it.qty, 0);
    const totalQty = state.cart.reduce((acc, it) => acc + Number(it.qty || 0), 0);
    const check = validateVoucherEligibility(found, subtotal, totalQty);
    if (!check.valid) {
      appliedVoucher = null;
      msgEl.textContent = check.message;
      msgEl.className = `mt-1.5 text-[11px] font-semibold ${check.reason === "MIN_ORDER" || check.reason === "MIN_QTY" ? "text-amber-700" : "text-rose-600"}`;
    } else {
      appliedVoucher = found;
      msgEl.textContent = check.message;
      msgEl.className = "mt-1.5 text-[11px] font-semibold text-sage-700";
    }
    renderCheckout();
  }

  function renderCheckout() {
    const state = loadStore();
    renderCustomerNavbar("checkout");

    const listEl = document.getElementById("cartList");
    if (!state.cart.length) {
      listEl.innerHTML = `<div class="rounded-xl border border-dashed border-stone-300 p-6 text-center text-sm text-stone-500">Keranjang masih kosong. Silakan pilih buket dari <a href="${BASE_URL}/" class="font-bold text-blush-600 underline">Katalog</a> atau <a href="${BASE_URL}/custom-bouquet" class="font-bold text-blush-600 underline">Custom Buket</a>.</div>`;
    } else {
      listEl.innerHTML = state.cart.map((item, idx) => {
        const d = item.details || {};
        let detail = "";
        if (item.mode === "CUSTOM") {
          detail = `<div class="mt-1 text-xs text-stone-500">${d.summaryText || `Budget: ${formatRp(d.budget)}`}</div>`;
        } else {
          const readyParts = [`Kategori: ${d.category || "-"}`];
          if (d.sizeName) readyParts.push(`Ukuran: <strong>${d.sizeName}</strong>`);
          const gCard = d.greetingCard ?? d.note ?? "-";
          const fNote = d.floristNote ?? "-";
          detail = `
            <div class="mt-1 text-xs text-stone-500">${readyParts.join(" • ")}</div>
            <div class="mt-0.5 text-xs text-stone-500">Kartu Ucapan: "${gCard || "-"}" • Catatan: "${fNote || "-"}"</div>
          `;
        }

        return `
          <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-stone-200 p-4">
            <div class="min-w-[200px] flex-1">
              <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold ${item.mode === "CUSTOM" ? "bg-amber-100 text-amber-800" : "bg-sage-100 text-sage-700"}">
                ${item.mode === "CUSTOM" ? "CUSTOM BUKET" : "BUKET JADI"}
              </span>
              <div class="mt-1 text-sm font-bold text-ink">${item.name}</div>
              ${detail}
            </div>
            <div class="text-right">
              <div class="text-sm font-extrabold text-blush-700">${formatRp(item.unitPrice * item.qty)}</div>
              <div class="mt-2 inline-flex items-center gap-2">
                <button onclick="updateQty(${idx}, -1)" class="h-7 w-7 rounded-lg border border-stone-200 bg-stone-50 font-bold">-</button>
                <span class="text-xs font-bold">${item.qty}</span>
                <button onclick="updateQty(${idx}, 1)" class="h-7 w-7 rounded-lg border border-stone-200 bg-stone-50 font-bold">+</button>
                <button onclick="removeItem(${idx})" class="ml-1 rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
              </div>
            </div>
          </div>
        `;
      }).join("");
    }

    const { grandTotal, voucherCheck } = getDiscountedTotals(state);
    if (appliedVoucher && !voucherCheck.valid) {
      const msgEl = document.getElementById("voucherStatusMsg");
      msgEl.textContent = voucherCheck.message;
      msgEl.className = "mt-1.5 text-[11px] font-semibold text-amber-700";
      appliedVoucher = null;
    }

    const activePromos = (state.crm?.vouchers || []).filter(v => v.isActive && checkDateTimeRange(v.startAt, v.endAt).valid);
    const hintEl = document.getElementById("activeVouchersHint");
    if (hintEl) {
      hintEl.innerHTML = activePromos.map(v => `
        <button type="button" onclick="selectPromoChip('${v.code}')"
          class="rounded-lg border border-stone-200 bg-card px-2 py-1 text-[10px] font-semibold text-stone-600 hover:border-blush-500 hover:text-blush-700">
          <span class="font-mono font-bold text-blush-700">${v.code}</span> • Min. ${formatVoucherMinPurchase(v)}
        </button>
      `).join("");
    }

    const dpCalc = calculateDpForTotal(state.storeSetup, grandTotal, paymentChoice, uniqueSeed);
    const payBox = document.getElementById("paymentChoices");

    if (dpCalc.forceFull || !state.storeSetup.allowFullPayment) {
      payBox.innerHTML = `<div class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900">Ketentuan aktif: <strong>${dpCalc.label}</strong> (${formatRp(dpCalc.payNow)})</div>`;
    } else {
      const dpOnly = calculateDpForTotal(state.storeSetup, grandTotal, "DP", uniqueSeed);
      payBox.innerHTML = `
        <div class="grid grid-cols-2 gap-2.5">
          <button type="button" onclick="setPayChoice('DP')" class="rounded-xl border p-3 text-left transition ${paymentChoice === 'DP' ? 'border-blush-600 bg-blush-50 ring-2 ring-blush-200' : 'border-stone-200'}">
            <div class="text-xs font-bold">Bayar DP (${dpOnly.label})</div>
            <div class="mt-0.5 text-sm font-extrabold text-blush-700">${formatRp(dpOnly.payNow)}</div>
          </button>
          <button type="button" onclick="setPayChoice('FULL')" class="rounded-xl border p-3 text-left transition ${paymentChoice === 'FULL' ? 'border-blush-600 bg-blush-50 ring-2 ring-blush-200' : 'border-stone-200'}">
            <div class="text-xs font-bold">Bayar Lunas 100%</div>
            <div class="mt-0.5 text-sm font-extrabold text-blush-700">${formatRp(grandTotal)}</div>
          </button>
        </div>
      `;
    }

    document.getElementById("dpRuleBadge").textContent = dpCalc.label;
    document.getElementById("qrisMerchantName").textContent = state.storeSetup.qrisMerchantName;
    document.getElementById("qrisSvgWrap").innerHTML = renderQrisSvg(state.storeSetup);
    document.getElementById("payNowDisplay").textContent = formatRp(dpCalc.payNow);
    document.getElementById("remainingDisplay").textContent = formatRp(dpCalc.remaining);
  }

  function setPayChoice(c) { paymentChoice = c; renderCheckout(); }

  function updateQty(idx, delta) {
    const state = loadStore();
    const nextQty = Math.max(1, state.cart[idx].qty + delta);
    if (delta > 0) {
      const testCart = structuredClone(state.cart);
      testCart[idx].qty = nextQty;
      const stockCheck = validateCartStock(state, testCart);
      if (!stockCheck.ok) {
        const s = stockCheck.shortages[0];
        return showToast(`Stok "${s.stockItem.name}" hanya tersisa ${s.available} ${s.stockItem.unit} (butuh ${s.needed}).`);
      }
    }
    state.cart[idx].qty = nextQty;
    saveStore(state);
    renderCheckout();
  }

  function removeItem(idx) {
    const state = loadStore();
    state.cart.splice(idx, 1);
    saveStore(state);
    renderCheckout();
  }

  document.getElementById("custFulfillment").addEventListener("change", e => {
    document.getElementById("addressWrap").classList.toggle("hidden", e.target.value === "Ambil di Toko");
  });

  document.getElementById("copyNominalBtn").addEventListener("click", () => {
    const state = loadStore();
    const { grandTotal } = getDiscountedTotals(state);
    const dpCalc = calculateDpForTotal(state.storeSetup, grandTotal, paymentChoice, uniqueSeed);
    navigator.clipboard?.writeText(String(dpCalc.payNow));
    showToast(`Nominal ${formatRp(dpCalc.payNow)} disalin!`);
  });

  document.getElementById("proofInput").addEventListener("change", e => {
    const f = e.target.files[0];
    const labelEl = document.getElementById("proofLabel");
    const previewEl = document.getElementById("proofPreviewImg");
    if (!f) {
      proofFileName = "";
      proofImageData = "";
      labelEl.textContent = "Belum ada bukti diupload";
      previewEl.classList.add("hidden");
      previewEl.src = "";
      return;
    }
    if (!String(f.type || "").startsWith("image/")) {
      e.target.value = "";
      proofFileName = "";
      proofImageData = "";
      labelEl.textContent = "File harus berupa gambar (JPG/PNG/WebP)";
      previewEl.classList.add("hidden");
      return showToast("Mohon pilih file gambar bukti pembayaran (JPG/PNG/WebP).");
    }

    const reader = new FileReader();
    reader.onload = ev => {
      const img = new Image();
      img.onload = () => {
        const maxDim = 1200;
        let w = img.width;
        let h = img.height;
        if (w > maxDim || h > maxDim) {
          if (w > h) {
            h = Math.round((h * maxDim) / w);
            w = maxDim;
          } else {
            w = Math.round((w * maxDim) / h);
            h = maxDim;
          }
        }
        const canvas = document.createElement("canvas");
        canvas.width = w;
        canvas.height = h;
        canvas.getContext("2d").drawImage(img, 0, 0, w, h);
        proofImageData = canvas.toDataURL("image/jpeg", 0.82);
        proofFileName = f.name;
        labelEl.textContent = `Terupload: ${f.name}`;
        previewEl.src = proofImageData;
        previewEl.classList.remove("hidden");
      };
      img.onerror = () => {
        e.target.value = "";
        proofFileName = "";
        proofImageData = "";
        previewEl.classList.add("hidden");
        showToast("Gambar tidak dapat dibaca. Silakan pilih file lain.");
      };
      img.src = ev.target.result;
    };
    reader.readAsDataURL(f);
  });

  document.getElementById("submitWaBtn").addEventListener("click", async () => {
    const state = loadStore();
    if (!state.cart.length) return showToast("Keranjang masih kosong!");
    const name = document.getElementById("custName").value.trim();
    const wa = document.getElementById("custWa").value.trim();
    if (!name || !wa) return showToast("Nama & nomor WA wajib diisi!");
    if (!proofFileName || !proofImageData) return showToast("Upload bukti bayar QRIS terlebih dahulu.");

    const stockCheck = validateCartStock(state, state.cart);
    if (!stockCheck.ok) {
      const s = stockCheck.shortages[0];
      return showToast(`Stok "${s.stockItem.name}" tidak mencukupi (tersisa ${s.available} ${s.stockItem.unit}, butuh ${s.needed}).`);
    }

    const fulfillment = document.getElementById("custFulfillment").value;
    const address = document.getElementById("custAddress").value.trim() || "-";
    const scheduleRaw = document.getElementById("custSchedule").value || getDefaultScheduleValue();
    const scheduleMysql = scheduleRaw.replace("T", " ") + ":00";
    const occLabel = document.getElementById("custOccasionLabel").value.trim();
    const occDate = document.getElementById("custOccasionDate").value;

    const apiItems = state.cart.map(c => {
      const d = c.details || {};
      let detailsText = "";
      if (c.mode === "CUSTOM") {
        detailsText = d.summaryText || `Budget: ${formatRp(d.budget)}`;
      } else {
        const parts = [`Kategori: ${d.category || "-"}`];
        if (d.sizeName) parts.push(`Ukuran: ${d.sizeName}`);
        parts.push(`Kartu Ucapan: "${(d.greetingCard ?? d.note) || "-"}"`);
        parts.push(`Catatan: "${d.floristNote || "-"}"`);
        detailsText = parts.join(" | ");
      }
      return {
        mode: c.mode,
        product_code: c.productId || null,
        name: c.name,
        qty: c.qty,
        unit_price: c.unitPrice,
        details_text: detailsText,
        components: d.components || []
      };
    });

    const submitBtn = document.getElementById("submitWaBtn");
    const origBtnText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = "Memproses Pesanan...";

    let res;
    try {
      res = await apiPostJson("/api/v1/orders", {
        customer_name: name,
        customer_wa: wa,
        fulfillment_type: fulfillment,
        delivery_address: address,
        schedule_at: scheduleMysql,
        voucher_code: appliedVoucher ? appliedVoucher.code : "",
        payment_choice: paymentChoice,
        proof_label: proofFileName,
        proof_image_data: proofImageData,
        occasion_label: occLabel,
        occasion_date: occDate,
        items: apiItems
      });
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = origBtnText;
    }

    if (!res.ok) {
      if (res.data?.shortages?.length) {
        const s = res.data.shortages[0];
        return showToast(`Stok "${s.name}" tersisa ${s.available} ${s.unit} (butuh ${s.needed}).`);
      }
      return showToast(res.data?.message || "Gagal membuat pesanan.");
    }

    const { discount, grandTotal } = getDiscountedTotals(state);
    const dpCalc = res.data.dp;
    const orderCode = res.data.order_code;
    const proofUrlRel = res.data.proof_url || "";
    const proofFullUrl = proofUrlRel
      ? (proofUrlRel.startsWith("http")
        ? proofUrlRel
        : `${window.location.origin}${proofUrlRel.startsWith("/") ? "" : "/"}${proofUrlRel}`)
      : "";

    const waMsg = [
      `Halo *${state.storeSetup.storeName}*, saya konfirmasi pesanan baru:`,
      ``,
      `*No. Order:* ${orderCode}`,
      `*Nama:* ${name}`,
      `*No. WA:* ${wa}`,
      `*Pengambilan:* ${fulfillment} (${scheduleRaw.replace("T", " ")})`,
      fulfillment !== "Ambil di Toko" ? `*Alamat:* ${address}` : null,
      ``,
      `*Detail Pesanan:*`,
      ...apiItems.map((it, i) => `${i + 1}. [${it.mode}] ${it.name} x${it.qty} (${formatRp(it.unit_price * it.qty)})\n   ${it.details_text}`),
      ``,
      discount > 0 ? `*Voucher (${appliedVoucher.code}):* -${formatRp(discount)}` : null,
      `*Total Belanja:* ${formatRp(grandTotal)}`,
      `*Pembayaran (${dpCalc.label}):* ${formatRp(dpCalc.pay_now)} (QRIS Statis - Bukti: ${proofFileName})`,
      proofFullUrl ? `*Link Bukti Pembayaran:* ${proofFullUrl}` : null,
      `*Sisa Pelunasan:* ${formatRp(dpCalc.remaining)}`,
      ``,
      `Mohon dicek & diproses ya kak. Terima kasih!`
    ].filter(Boolean).join("\n");

    const storeWa = typeof normalizeWaIntl === "function"
      ? normalizeWaIntl(state.storeSetup.whatsappNumber)
      : String(state.storeSetup.whatsappNumber || "").replace(/\D/g, "");
    const waUrl = `https://wa.me/${storeWa}?text=${encodeURIComponent(waMsg)}`;

    state.cart = [];
    appliedVoucher = null;
    document.getElementById("voucherCodeInput").value = "";
    document.getElementById("voucherStatusMsg").textContent = "";

    document.getElementById("orderCodeBadge").textContent = orderCode;
    document.getElementById("waPreviewBox").textContent = waMsg;
    document.getElementById("waOpenLink").href = waUrl;

    const waProofWrap = document.getElementById("waProofPreviewWrap");
    const proofDisplaySrc = proofUrlRel || proofImageData;
    if (waProofWrap && proofDisplaySrc) {
      document.getElementById("waProofThumb").src = proofDisplaySrc;
      document.getElementById("waProofName").textContent = proofFileName || orderCode;
      const waProofLink = document.getElementById("waProofLink");
      if (proofUrlRel) {
        waProofLink.href = proofUrlRel;
        waProofLink.classList.remove("hidden");
      } else {
        waProofLink.classList.add("hidden");
      }
      waProofWrap.classList.remove("hidden");
      waProofWrap.classList.add("flex");
    }

    document.getElementById("waSuccessCard").classList.remove("hidden");

    proofFileName = "";
    proofImageData = "";
    document.getElementById("proofInput").value = "";
    document.getElementById("proofLabel").textContent = "Belum ada bukti diupload";
    const proofPreviewEl = document.getElementById("proofPreviewImg");
    proofPreviewEl.src = "";
    proofPreviewEl.classList.add("hidden");
    renderCheckout();
    renderCustomerNavbar("checkout");
    showToast(`Pesanan ${orderCode} dibuat! Mengalihkan ke WhatsApp...`);

    const popup = window.open(waUrl, "_blank", "noopener");
    if (!popup || popup.closed) {
      setTimeout(() => { window.location.href = waUrl; }, 150);
    }
  });

  document.getElementById("copyWaBtn").addEventListener("click", () => {
    navigator.clipboard?.writeText(document.getElementById("waPreviewBox").textContent);
    showToast("Pesan WhatsApp disalin!");
  });

  renderCheckout();
</script>
