<?php
/** @var string $baseUrl */
?>
<div class="mb-6">
        <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Pembayaran &amp; Down Payment</span>
        <h1 class="font-display text-2xl font-bold text-ink">Konfigurasi DP &amp; QRIS Statis</h1>
        <p class="mt-1 text-xs text-stone-500 sm:text-sm">Atur skema DP bertingkat berdasarkan range nominal belanja, persentase tetap, atau nominal tetap.</p>
      </div>

      <div class="grid items-start gap-6 lg:grid-cols-12">
        <!-- Left: DP Rule Configuration -->
        <section class="space-y-5 rounded-2xl border border-stone-200 bg-card p-6 shadow-sm lg:col-span-7">
          <h2 class="text-base font-bold">Aturan Down Payment (DP)</h2>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-600">Status Wajib DP</label>
              <select id="dpRequire" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500">
                <option value="true">Ya, Wajib Bayar DP di Awal</option>
                <option value="false">Tidak (Wajib Bayar Lunas 100%)</option>
              </select>
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-600">Batas Maksimal Order Wajib Lunas (Rp)</label>
              <input id="dpMinOrder" type="number" step="5000" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
              <span class="text-[11px] text-stone-400">Belanja di bawah/sama batas ini wajib bayar lunas 100%.</span>
            </div>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-600">Mode Perhitungan DP</label>
              <select id="dpType" onchange="toggleDpModePanels()" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm font-semibold outline-none focus:border-blush-500">
                <option value="TIERED">Berdasarkan Range Nominal Belanja (Custom Range)</option>
                <option value="PERCENT">Persentase Flat (%)</option>
                <option value="FIXED">Nominal Tetap (Rp)</option>
              </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="mb-1 block text-xs font-semibold text-stone-600">Kode Unik 3 Digit</label>
                <select id="dpUnique" class="w-full rounded-xl border border-stone-200 px-3 py-2.5 text-xs outline-none">
                  <option value="false">Nonaktif</option>
                  <option value="true">Aktif (+3 digit)</option>
                </select>
              </div>
              <div>
                <label class="mb-1 block text-xs font-semibold text-stone-600">Opsi Lunas 100%</label>
                <select id="dpAllowFull" class="w-full rounded-xl border border-stone-200 px-3 py-2.5 text-xs outline-none">
                  <option value="true">Izinkan</option>
                  <option value="false">Hanya DP</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Flat Percent/Fixed Panel -->
          <div id="dpFlatPanel" class="hidden rounded-2xl border border-stone-200 bg-stone-50 p-4">
            <label class="mb-1 block text-xs font-semibold text-stone-600">Nilai DP (% atau Nominal Rp)</label>
            <input id="dpFlatValue" type="number" class="w-full max-w-xs rounded-xl border border-stone-200 bg-card px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>

          <!-- Tiered Range DP Panel -->
          <div id="dpTierPanel" class="rounded-2xl border border-stone-200 bg-stone-50 p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
              <div>
                <div class="text-sm font-bold text-ink">Aturan Range DP Bertingkat</div>
                <div class="text-[11px] text-stone-500">Contoh: Range 100.000 - 200.000 DP 50%, Range 200.001 - 500.000 DP 75%</div>
              </div>
              <button type="button" onclick="addDpTierRow()" class="rounded-xl bg-blush-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-blush-700">
                + Tambah Range
              </button>
            </div>

            <div id="dpTiersList" class="space-y-2.5"></div>
          </div>

          <button id="saveDpBtn" type="button" class="w-full rounded-xl bg-blush-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-blush-600/20 hover:bg-blush-700">
            Simpan Konfigurasi DP &amp; QRIS
          </button>
        </section>

        <!-- Right: Live DP Simulator & QRIS Statis -->
        <div class="space-y-5 lg:col-span-5">
          <section class="rounded-2xl border border-stone-200 bg-card p-6 shadow-sm">
            <h2 class="mb-2 text-base font-bold">Simulasi Hitung DP</h2>
            <p class="mb-3 text-xs text-stone-500">Masukkan contoh total belanja untuk mengecek hasil perhitungan DP.</p>
            <input id="simTotalInput" type="number" step="5000" value="150000"
              class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm font-bold outline-none focus:border-blush-500" />
            <div id="simResultBox" class="mt-3 rounded-xl bg-blush-50 p-3.5 text-xs text-ink"></div>
          </section>

          <section class="space-y-4 rounded-2xl border border-stone-200 bg-card p-6 shadow-sm">
            <h2 class="text-base font-bold">QRIS Statis Toko</h2>
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-600">Nama Merchant QRIS</label>
              <input id="qrisMerchant" type="text" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
            </div>
            <div class="rounded-2xl border border-dashed border-stone-200 bg-stone-50 p-4 text-center">
              <div id="qrisPreviewWrap"></div>
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-600">Upload / Ganti Gambar QRIS Statis</label>
              <input id="qrisFileInput" type="file" accept="image/*" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
            </div>
          </section>
        </div>
      </div>
    

  <script>
    let draftTiers = [];
    let draftQrisImage = null;

    function initDpPage() {
      const state = renderAdminLayoutShell("dp");
      if (!state) return;
      const s = state.storeSetup;

      document.getElementById("dpRequire").value = String(s.requireDp);
      document.getElementById("dpMinOrder").value = s.minOrderForDp ?? 99999;
      document.getElementById("dpType").value = s.dpType || "TIERED";
      document.getElementById("dpUnique").value = String(s.useUniqueCode);
      document.getElementById("dpAllowFull").value = String(s.allowFullPayment !== false);
      document.getElementById("dpFlatValue").value = s.dpValue ?? 50;
      document.getElementById("qrisMerchant").value = s.qrisMerchantName || s.storeName;

      draftTiers = structuredClone(s.dpTiers || [
        { id: "TIER-1", minTotal: 100000, maxTotal: 200000, mode: "PERCENT", value: 50 },
        { id: "TIER-2", minTotal: 200001, maxTotal: 500000, mode: "PERCENT", value: 75 }
      ]);
      draftQrisImage = s.qrisCustomImage || null;

      toggleDpModePanels();
      renderTiers();
      renderQrisPreview(s);
      runSimulator();
    }

    function toggleDpModePanels() {
      const mode = document.getElementById("dpType").value;
      document.getElementById("dpTierPanel").classList.toggle("hidden", mode !== "TIERED");
      document.getElementById("dpFlatPanel").classList.toggle("hidden", mode === "TIERED");
      runSimulator();
    }

    function renderTiers() {
      const wrap = document.getElementById("dpTiersList");
      if (!draftTiers.length) {
        wrap.innerHTML = `<div class="rounded-xl border border-dashed border-stone-300 p-4 text-center text-xs text-stone-500">Belum ada range DP. Klik + Tambah Range.</div>`;
        return;
      }

      wrap.innerHTML = draftTiers.map((t, idx) => `
        <div class="grid items-end gap-2 rounded-xl border border-stone-200 bg-card p-3 sm:grid-cols-12">
          <div class="sm:col-span-3">
            <label class="mb-1 block text-[10px] font-semibold text-stone-500">Dari Nominal (Rp)</label>
            <input type="number" step="1000" value="${t.minTotal}" onchange="updateTier(${idx}, 'minTotal', this.value)"
              class="w-full rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold" />
          </div>
          <div class="sm:col-span-3">
            <label class="mb-1 block text-[10px] font-semibold text-stone-500">Sampai Nominal (Rp)</label>
            <input type="number" step="1000" value="${t.maxTotal}" onchange="updateTier(${idx}, 'maxTotal', this.value)"
              class="w-full rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold" />
          </div>
          <div class="sm:col-span-2">
            <label class="mb-1 block text-[10px] font-semibold text-stone-500">Tipe</label>
            <select onchange="updateTier(${idx}, 'mode', this.value)" class="w-full rounded-lg border border-stone-200 px-2 py-1.5 text-xs">
              <option value="PERCENT" ${t.mode === "PERCENT" ? "selected" : ""}>%</option>
              <option value="FIXED" ${t.mode === "FIXED" ? "selected" : ""}>Rp</option>
            </select>
          </div>
          <div class="sm:col-span-2">
            <label class="mb-1 block text-[10px] font-semibold text-stone-500">Nilai DP</label>
            <input type="number" value="${t.value}" onchange="updateTier(${idx}, 'value', this.value)"
              class="w-full rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-bold text-blush-700" />
          </div>
          <div class="sm:col-span-2 text-right">
            <button type="button" onclick="removeTier(${idx})" class="w-full rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">
              Hapus
            </button>
          </div>
        </div>
      `).join("");
    }

    function addDpTierRow() {
      const lastMax = draftTiers.length ? Number(draftTiers[draftTiers.length - 1].maxTotal) : 99999;
      draftTiers.push({
        id: "TIER-" + Date.now(),
        minTotal: lastMax + 1,
        maxTotal: lastMax + 300000,
        mode: "PERCENT",
        value: 75
      });
      renderTiers();
      runSimulator();
    }

    function updateTier(idx, field, val) {
      draftTiers[idx][field] = field === "mode" ? val : Number(val || 0);
      runSimulator();
    }

    function removeTier(idx) {
      draftTiers.splice(idx, 1);
      renderTiers();
      runSimulator();
    }

    function getDraftSetupSnapshot() {
      const s = loadStore().storeSetup;
      return {
        ...s,
        requireDp: document.getElementById("dpRequire").value === "true",
        minOrderForDp: Number(document.getElementById("dpMinOrder").value || 0),
        dpType: document.getElementById("dpType").value,
        dpValue: Number(document.getElementById("dpFlatValue").value || 50),
        dpTiers: draftTiers,
        useUniqueCode: document.getElementById("dpUnique").value === "true",
        allowFullPayment: document.getElementById("dpAllowFull").value === "true"
      };
    }

    function runSimulator() {
      const total = Number(document.getElementById("simTotalInput").value || 0);
      const calc = calculateDpForTotal(getDraftSetupSnapshot(), total, "DP");
      document.getElementById("simResultBox").innerHTML = `
        <div class="flex justify-between"><span>Skema Terpilih:</span><strong>${calc.label}</strong></div>
        <div class="mt-1 flex justify-between text-sm"><span>DP Dibayar Awal:</span><strong class="text-blush-700">${formatRp(calc.payNow)}</strong></div>
        <div class="mt-1 flex justify-between"><span>Sisa Pelunasan:</span><strong>${formatRp(calc.remaining)}</strong></div>
      `;
    }

    function renderQrisPreview(storeSetup) {
      const temp = { ...storeSetup, qrisCustomImage: draftQrisImage, qrisMerchantName: document.getElementById("qrisMerchant").value || storeSetup.qrisMerchantName };
      document.getElementById("qrisPreviewWrap").innerHTML = renderQrisSvg(temp);
    }

    document.getElementById("simTotalInput").addEventListener("input", runSimulator);
    document.getElementById("dpRequire").addEventListener("change", runSimulator);
    document.getElementById("dpMinOrder").addEventListener("input", runSimulator);
    document.getElementById("dpFlatValue").addEventListener("input", runSimulator);
    document.getElementById("dpUnique").addEventListener("change", runSimulator);

    document.getElementById("qrisFileInput").addEventListener("change", e => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = ev => {
        draftQrisImage = ev.target.result;
        renderQrisPreview(loadStore().storeSetup);
        showToast("Gambar QRIS dimuat! Klik Simpan Konfigurasi DP.");
      };
      reader.readAsDataURL(file);
    });

    document.getElementById("saveDpBtn").addEventListener("click", () => {
      const state = loadStore();
      const s = state.storeSetup;
      s.requireDp = document.getElementById("dpRequire").value === "true";
      s.minOrderForDp = Number(document.getElementById("dpMinOrder").value || 0);
      s.dpType = document.getElementById("dpType").value;
      s.dpValue = Number(document.getElementById("dpFlatValue").value || 50);
      s.dpTiers = [...draftTiers].sort((a, b) => a.minTotal - b.minTotal);
      s.useUniqueCode = document.getElementById("dpUnique").value === "true";
      s.allowFullPayment = document.getElementById("dpAllowFull").value === "true";
      s.qrisMerchantName = document.getElementById("qrisMerchant").value.trim() || s.storeName;
      s.qrisCustomImage = draftQrisImage;

      saveStore(state);
      initDpPage();
      showToast("Konfigurasi DP & QRIS Statis berhasil disimpan!");
    });

    initDpPage();
  </script>
