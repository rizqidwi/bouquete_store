<?php
/** @var string $baseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Identitas &amp; Tampilan</span>
          <h1 class="font-display text-2xl font-bold text-ink">Setup Toko, Logo &amp; Tema Warna</h1>
        </div>
      </div>

      <div class="grid gap-6 lg:grid-cols-2">
        <!-- Profil Toko, WhatsApp & Struk -->
        <section class="space-y-4 rounded-2xl border border-stone-200 bg-card p-6 shadow-sm">
          <h2 class="text-base font-bold">Profil Toko, WhatsApp &amp; Struk</h2>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Nama Toko</label>
            <input id="sName" type="text" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Tagline Toko</label>
            <input id="sTagline" type="text" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Alamat Toko</label>
            <input id="sAddress" type="text" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-600">No. WhatsApp Penerima Order (628...)</label>
              <input id="sWa" type="text" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-semibold text-stone-600">Jam Operasional</label>
              <input id="sHours" type="text" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500" />
            </div>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Lebar Kertas Printer Bluetooth</label>
            <select id="sPaper" class="w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm outline-none focus:border-blush-500">
              <option value="58">58 mm (Printer Thermal Mini)</option>
              <option value="80">80 mm (Printer Thermal Kasir)</option>
            </select>
          </div>
          <div>
            <label class="mb-1 block text-xs font-semibold text-stone-600">Teks Footer Struk</label>
            <textarea id="sFooter" rows="2" class="w-full rounded-xl border border-stone-200 px-3.5 py-2 text-sm outline-none focus:border-blush-500"></textarea>
          </div>

          <div class="border-t border-stone-100 pt-4">
            <div class="mb-2 flex items-center justify-between gap-2">
              <h3 class="text-sm font-bold text-ink">Logo pada Struk Thermal</h3>
              <select id="sShowReceiptLogo" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold outline-none">
                <option value="true">Tampilkan di Struk</option>
                <option value="false">Sembunyikan</option>
              </select>
            </div>
            <p class="mb-3 text-[11px] text-stone-500">Unggah logo khusus struk (disarankan hitam-putih) atau salin dari Logo Toko.</p>
            <div class="flex flex-wrap items-center gap-4">
              <div id="receiptLogoPreviewWrap" class="flex h-16 w-20 items-center justify-center rounded-xl border border-dashed border-stone-300 bg-stone-50 p-1.5 text-center text-[10px] text-stone-400">
                Belum ada
              </div>
              <div class="flex-1 space-y-2">
                <input id="sReceiptLogoFile" type="file" accept="image/*" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
                <div class="flex flex-wrap gap-2">
                  <button type="button" onclick="useStoreLogoForReceipt()" class="rounded-lg border border-stone-200 bg-card px-2.5 py-1 text-xs font-semibold text-ink-soft hover:border-blush-500">
                    Pakai Logo Toko
                  </button>
                  <button type="button" onclick="removeReceiptLogo()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                    Hapus Logo Struk
                  </button>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Logo Toko & Warna Website -->
        <section class="space-y-5 rounded-2xl border border-stone-200 bg-card p-6 shadow-sm">
          <div>
            <h2 class="text-base font-bold">Logo Toko (Tampil di Website &amp; Admin)</h2>
            <p class="mt-0.5 text-xs text-stone-500">Jika logo tidak diunggah, sistem menampilkan monogram inisial nama toko.</p>
            <div class="mt-3 flex flex-wrap items-center gap-4">
              <div id="logoPreviewWrap"></div>
              <div class="flex-1 space-y-2">
                <input id="sLogoFile" type="file" accept="image/*" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
                <button type="button" onclick="removeStoreLogo()" class="rounded-lg border border-stone-200 px-3 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                  Hapus Logo (Pakai Monogram)
                </button>
              </div>
            </div>
          </div>

          <div class="border-t border-stone-100 pt-5">
            <h2 class="text-base font-bold">Template &amp; Warna Website</h2>
            <p class="mt-0.5 text-xs text-stone-500">Pilih preset template atau atur warna utama, latar halaman, dan card secara selaras di seluruh halaman Customer &amp; Admin.</p>

            <div class="mt-3 mb-4">
              <label class="mb-2 block text-xs font-semibold text-stone-600">Preset Template Warna</label>
              <div id="themePresetsWrap" class="flex flex-wrap gap-2"></div>
            </div>

            <div class="grid gap-3.5 sm:grid-cols-3">
              <div>
                <label class="mb-1 block text-xs font-semibold text-stone-600">Warna Utama (Aksen)</label>
                <div class="flex items-center gap-2 rounded-xl border border-stone-200 bg-card px-2.5 py-1.5">
                  <input id="sPrimaryColor" type="color" class="h-7 w-10 shrink-0 cursor-pointer rounded border-0 bg-transparent" />
                  <input id="sPrimaryHexText" type="text" class="w-full font-mono text-xs uppercase outline-none" />
                </div>
              </div>
              <div>
                <label class="mb-1 block text-xs font-semibold text-stone-600">Warna Latar (Background)</label>
                <div class="flex items-center gap-2 rounded-xl border border-stone-200 bg-card px-2.5 py-1.5">
                  <input id="sBgColor" type="color" class="h-7 w-10 shrink-0 cursor-pointer rounded border-0 bg-transparent" />
                  <input id="sBgHexText" type="text" class="w-full font-mono text-xs uppercase outline-none" />
                </div>
              </div>
              <div>
                <label class="mb-1 block text-xs font-semibold text-stone-600">Warna Card &amp; Panel</label>
                <div class="flex items-center gap-2 rounded-xl border border-stone-200 bg-card px-2.5 py-1.5">
                  <input id="sCardColor" type="color" class="h-7 w-10 shrink-0 cursor-pointer rounded border-0 bg-transparent" />
                  <input id="sCardHexText" type="text" class="w-full font-mono text-xs uppercase outline-none" />
                </div>
              </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-stone-200 bg-stone-50 px-3 py-2">
              <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-stone-700">
                <input id="sAutoCardSync" type="checkbox" class="h-4 w-4 rounded accent-blush-600" />
                <span>Selaraskan warna card otomatis saat warna latar diubah</span>
              </label>
              <button type="button" onclick="syncCardFromBgNow()" class="rounded-lg border border-stone-200 bg-card px-2.5 py-1 text-[11px] font-semibold text-ink-soft hover:border-blush-500">
                Samakan dari Latar
              </button>
            </div>

            <!-- Live Mini Preview Banner -->
            <div class="mt-4 rounded-2xl border border-stone-200 bg-cream p-4">
              <div class="mb-2 flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500">Preview Template (Latar + Card + Aksen)</span>
                <span class="rounded-full bg-blush-100 px-2.5 py-0.5 text-[10px] font-bold text-blush-700">Best Seller</span>
              </div>
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-200 bg-card p-3.5 shadow-sm">
                <div>
                  <div class="text-sm font-bold text-ink" id="themePreviewStoreName">Bloom &amp; Craft Atelier</div>
                  <div class="mt-0.5 text-xs font-semibold text-blush-700">Contoh Teks Aksen &amp; Harga • Rp 185.000</div>
                  <div class="mt-1.5 inline-block rounded-lg border border-stone-200 bg-stone-50 px-2 py-0.5 text-[11px] text-stone-600">Sub-panel dalam card</div>
                </div>
                <span class="rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white">Tombol Utama</span>
              </div>
            </div>
          </div>

          <button id="saveSetupBtn" class="w-full rounded-xl bg-blush-600 px-4 py-3 text-sm font-bold text-white shadow-md shadow-blush-600/20 hover:bg-blush-700">
            Simpan Setup Toko &amp; Tema
          </button>
        </section>
      </div>
    

  <script>
    const THEME_PRESETS = [
      { name: "Blush Rose", primary: "#B05063", bg: "#FAF7F2", card: "#FFFDFB" },
      { name: "Soft Blush", primary: "#B05063", bg: "#F6E5EA", card: "#FFF5F7" },
      { name: "Sage Botanical", primary: "#3E6B4F", bg: "#ECF3EE", card: "#F9FCFA" },
      { name: "Warm Terracotta", primary: "#C2593F", bg: "#FAEFE7", card: "#FFF8F3" },
      { name: "Royal Plum", primary: "#7C3AED", bg: "#F2EBFC", card: "#FAF6FF" },
      { name: "Midnight Navy", primary: "#1E3A5F", bg: "#E8EFF7", card: "#F7FAFE" },
      { name: "Champagne Gold", primary: "#9A7434", bg: "#F6EFE0", card: "#FFFBF2" },
      { name: "Velvet Dark", primary: "#D97789", bg: "#161214", card: "#231C20" },
      { name: "Espresso Dark", primary: "#C89B54", bg: "#171411", card: "#241F1A" }
    ];

    let draftLogoDataUrl = null;
    let draftReceiptLogoDataUrl = null;

    function populateForm() {
      const state = renderAdminLayoutShell("setup");
      if (!state) return;
      const s = state.storeSetup;

      document.getElementById("sName").value = s.storeName;
      document.getElementById("sTagline").value = s.tagline;
      document.getElementById("sAddress").value = s.address;
      document.getElementById("sWa").value = s.whatsappNumber;
      document.getElementById("sHours").value = s.openHours || "";
      document.getElementById("sPaper").value = String(s.paperWidth);
      document.getElementById("sFooter").value = s.receiptFooter;
      document.getElementById("sShowReceiptLogo").value = String(s.showLogoOnReceipt !== false);

      draftLogoDataUrl = s.storeLogoDataUrl || null;
      draftReceiptLogoDataUrl = s.receiptLogoDataUrl || null;
      renderLogoPreview(s);
      renderReceiptLogoPreview();

      const primary = s.themePrimaryHex || "#B05063";
      const bg = s.themeBgHex || "#FAF7F2";
      const card = s.themeCardHex || (window.deriveCardHex ? window.deriveCardHex(bg, primary) : "#FFFDFB");
      document.getElementById("sPrimaryColor").value = primary;
      document.getElementById("sPrimaryHexText").value = primary;
      document.getElementById("sBgColor").value = bg;
      document.getElementById("sBgHexText").value = bg;
      document.getElementById("sCardColor").value = card;
      document.getElementById("sCardHexText").value = card;
      document.getElementById("sAutoCardSync").checked = s.themeAutoCard !== false;
      document.getElementById("themePreviewStoreName").textContent = s.storeName;

      document.getElementById("themePresetsWrap").innerHTML = THEME_PRESETS.map(tp => `
        <button type="button" onclick="applyPresetTheme('${tp.primary}', '${tp.bg}', '${tp.card}')"
          class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-card px-3 py-1.5 text-xs font-semibold text-ink hover:border-blush-500">
          <span class="inline-flex items-center -space-x-1">
            <span class="h-3.5 w-3.5 rounded-full border border-black/20" style="background:${tp.bg}"></span>
            <span class="h-3.5 w-3.5 rounded-full border border-black/20" style="background:${tp.card}"></span>
            <span class="h-3.5 w-3.5 rounded-full border border-black/20" style="background:${tp.primary}"></span>
          </span>
          <span>${tp.name}</span>
        </button>
      `).join("");
    }

    function renderLogoPreview(storeSetup) {
      const tempSetup = { ...storeSetup, storeLogoDataUrl: draftLogoDataUrl };
      document.getElementById("logoPreviewWrap").innerHTML = renderStoreLogoMark(tempSetup, "h-16 w-16 rounded-2xl text-xl");
    }

    function renderReceiptLogoPreview() {
      const el = document.getElementById("receiptLogoPreviewWrap");
      const src = draftReceiptLogoDataUrl || draftLogoDataUrl;
      if (src) {
        el.innerHTML = `<img src="${src}" alt="Logo Struk" class="max-h-14 max-w-full object-contain grayscale contrast-125" />`;
      } else {
        el.textContent = "Belum ada";
      }
    }

    function previewCurrentThemeVars() {
      const primary = document.getElementById("sPrimaryColor").value;
      const bg = document.getElementById("sBgColor").value;
      const card = document.getElementById("sCardColor").value;
      if (window.applyBrandTheme) window.applyBrandTheme(primary, bg, card);
    }

    function syncCardFromBgNow() {
      const primary = document.getElementById("sPrimaryColor").value;
      const bg = document.getElementById("sBgColor").value;
      const card = window.deriveCardHex ? window.deriveCardHex(bg, primary) : "#FFFDFB";
      document.getElementById("sCardColor").value = card;
      document.getElementById("sCardHexText").value = card;
      document.getElementById("sAutoCardSync").checked = true;
      previewCurrentThemeVars();
    }

    function applyPresetTheme(primary, bg, card) {
      document.getElementById("sPrimaryColor").value = primary;
      document.getElementById("sPrimaryHexText").value = primary;
      document.getElementById("sBgColor").value = bg;
      document.getElementById("sBgHexText").value = bg;
      document.getElementById("sCardColor").value = card;
      document.getElementById("sCardHexText").value = card;
      previewCurrentThemeVars();
    }

    document.getElementById("sPrimaryColor").addEventListener("input", e => {
      document.getElementById("sPrimaryHexText").value = e.target.value.toUpperCase();
      if (document.getElementById("sAutoCardSync").checked) {
        syncCardFromBgNow();
      } else {
        previewCurrentThemeVars();
      }
    });
    document.getElementById("sPrimaryHexText").addEventListener("change", e => {
      const val = e.target.value.trim().toUpperCase();
      if (/^#[0-9A-F]{6}$/.test(val)) {
        document.getElementById("sPrimaryColor").value = val;
        if (document.getElementById("sAutoCardSync").checked) syncCardFromBgNow();
        else previewCurrentThemeVars();
      }
    });
    document.getElementById("sBgColor").addEventListener("input", e => {
      document.getElementById("sBgHexText").value = e.target.value.toUpperCase();
      if (document.getElementById("sAutoCardSync").checked) {
        syncCardFromBgNow();
      } else {
        previewCurrentThemeVars();
      }
    });
    document.getElementById("sBgHexText").addEventListener("change", e => {
      const val = e.target.value.trim().toUpperCase();
      if (/^#[0-9A-F]{6}$/.test(val)) {
        document.getElementById("sBgColor").value = val;
        if (document.getElementById("sAutoCardSync").checked) syncCardFromBgNow();
        else previewCurrentThemeVars();
      }
    });
    document.getElementById("sCardColor").addEventListener("input", e => {
      document.getElementById("sCardHexText").value = e.target.value.toUpperCase();
      document.getElementById("sAutoCardSync").checked = false;
      previewCurrentThemeVars();
    });
    document.getElementById("sCardHexText").addEventListener("change", e => {
      const val = e.target.value.trim().toUpperCase();
      if (/^#[0-9A-F]{6}$/.test(val)) {
        document.getElementById("sCardColor").value = val;
        document.getElementById("sAutoCardSync").checked = false;
        previewCurrentThemeVars();
      }
    });
    document.getElementById("sAutoCardSync").addEventListener("change", e => {
      if (e.target.checked) syncCardFromBgNow();
    });

    document.getElementById("sLogoFile").addEventListener("change", e => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = ev => {
        const img = new Image();
        img.onload = () => {
          const maxDim = 256;
          let w = img.width, h = img.height;
          if (w > maxDim || h > maxDim) {
            if (w > h) { h = Math.round((h * maxDim) / w); w = maxDim; }
            else { w = Math.round((w * maxDim) / h); h = maxDim; }
          }
          const canvas = document.createElement("canvas");
          canvas.width = w;
          canvas.height = h;
          canvas.getContext("2d").drawImage(img, 0, 0, w, h);
          draftLogoDataUrl = canvas.toDataURL("image/png");
          renderLogoPreview(loadStore().storeSetup);
          showToast("Logo dimuat! Klik Simpan Setup Toko untuk menerapkan.");
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });

    function removeStoreLogo() {
      draftLogoDataUrl = null;
      document.getElementById("sLogoFile").value = "";
      renderLogoPreview(loadStore().storeSetup);
      renderReceiptLogoPreview();
      showToast("Logo dihapus, kembali ke monogram inisial.");
    }

    document.getElementById("sReceiptLogoFile").addEventListener("change", e => {
      const file = e.target.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = ev => {
        const img = new Image();
        img.onload = () => {
          const maxDim = 240;
          let w = img.width, h = img.height;
          if (w > maxDim || h > maxDim) {
            if (w > h) { h = Math.round((h * maxDim) / w); w = maxDim; }
            else { w = Math.round((w * maxDim) / h); h = maxDim; }
          }
          const canvas = document.createElement("canvas");
          canvas.width = w;
          canvas.height = h;
          canvas.getContext("2d").drawImage(img, 0, 0, w, h);
          draftReceiptLogoDataUrl = canvas.toDataURL("image/png");
          renderReceiptLogoPreview();
          showToast("Logo struk dimuat! Klik Simpan Setup Toko.");
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });

    function useStoreLogoForReceipt() {
      if (!draftLogoDataUrl) return showToast("Upload Logo Toko terlebih dahulu.");
      draftReceiptLogoDataUrl = draftLogoDataUrl;
      renderReceiptLogoPreview();
      showToast("Logo Toko disalin untuk logo struk!");
    }

    function removeReceiptLogo() {
      draftReceiptLogoDataUrl = null;
      document.getElementById("sReceiptLogoFile").value = "";
      renderReceiptLogoPreview();
      showToast("Logo khusus struk dihapus.");
    }

    document.getElementById("saveSetupBtn").addEventListener("click", () => {
      const state = loadStore();
      const s = state.storeSetup;
      s.storeName = document.getElementById("sName").value.trim() || s.storeName;
      s.tagline = document.getElementById("sTagline").value.trim();
      s.address = document.getElementById("sAddress").value.trim();
      s.whatsappNumber = document.getElementById("sWa").value.trim();
      s.openHours = document.getElementById("sHours").value.trim();
      s.paperWidth = Number(document.getElementById("sPaper").value);
      s.receiptFooter = document.getElementById("sFooter").value.trim();
      s.storeLogoDataUrl = draftLogoDataUrl;
      s.receiptLogoDataUrl = draftReceiptLogoDataUrl;
      s.showLogoOnReceipt = document.getElementById("sShowReceiptLogo").value === "true";
      s.themePrimaryHex = document.getElementById("sPrimaryColor").value;
      s.themeBgHex = document.getElementById("sBgColor").value;
      s.themeCardHex = document.getElementById("sCardColor").value;
      s.themeAutoCard = document.getElementById("sAutoCardSync").checked;

      saveStore(state);
      populateForm();
      showToast("Setup Toko, Logo & Tema berhasil disimpan!");
    });

    populateForm();
  </script>
