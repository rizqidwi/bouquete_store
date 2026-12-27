<?php
/** @var string $baseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Operasional Harian</span>
          <h1 class="font-display text-2xl font-bold text-ink">Pemesanan &amp; Verifikasi DP</h1>
        </div>
        <div id="statsRow" class="flex flex-wrap gap-3"></div>
      </div>

      <!-- Full-width Orders Table -->
      <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-base font-bold">Daftar Pemesanan</h2>
            <div id="typeFilterChips" class="flex flex-wrap gap-1.5">
              <button type="button" onclick="setOrderTypeFilter('ALL')" data-type-chip="ALL" class="rounded-full bg-ink px-3 py-1 text-xs font-semibold text-card">Semua Jenis</button>
              <button type="button" onclick="setOrderTypeFilter('CUSTOM')" data-type-chip="CUSTOM" class="rounded-full border border-stone-200 bg-card px-3 py-1 text-xs font-semibold text-stone-600 hover:border-blush-500">Pesanan Custom</button>
              <button type="button" onclick="setOrderTypeFilter('READY')" data-type-chip="READY" class="rounded-full border border-stone-200 bg-card px-3 py-1 text-xs font-semibold text-stone-600 hover:border-blush-500">Pesanan Produk Jadi</button>
            </div>
          </div>
          <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
            <input id="orderSearchInput" type="search" placeholder="Cari kode / nama pemesan..."
              class="w-full rounded-xl border border-stone-200 px-3 py-1.5 text-xs outline-none focus:border-blush-500 sm:w-52" />
            <select id="statusFilter" class="w-full rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold outline-none focus:border-blush-500 sm:w-auto">
              <option value="ALL">Semua Status</option>
              <option value="Menunggu Verifikasi DP">Menunggu Verifikasi DP</option>
              <option value="DP Terverifikasi">DP Terverifikasi</option>
              <option value="Lunas">Lunas</option>
            </select>
          </div>
        </div>

        <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat detail lengkap →</p>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[760px] border-collapse text-left text-xs">
            <thead>
              <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                <th class="whitespace-nowrap p-3 font-semibold">Order &amp; Pemesan</th>
                <th class="whitespace-nowrap p-3 font-semibold">Detail Item</th>
                <th class="whitespace-nowrap p-3 font-semibold">Total / DP / Sisa</th>
                <th class="whitespace-nowrap p-3 font-semibold">Status Pembayaran</th>
                <th class="whitespace-nowrap p-3 font-semibold">Aksi</th>
              </tr>
            </thead>
            <tbody id="ordersTableBody" class="divide-y divide-stone-100"></tbody>
          </table>
        </div>
        <div id="ordersPaginationWrap"></div>
      </section>
    

  <!-- Pop-up Modal Struk Printer Bluetooth -->
  <div id="receiptModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 p-4 backdrop-blur-sm">
    <div class="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-3xl bg-card p-6 shadow-2xl">
      <div class="mb-3 flex items-start justify-between gap-3">
        <div>
          <h2 class="text-base font-bold text-ink">Struk Printer Bluetooth</h2>
          <p id="modalOrderSubtitle" class="text-xs text-stone-500"></p>
        </div>
        <button onclick="closeReceiptModal()" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-600 hover:bg-stone-100">
          Tutup
        </button>
      </div>

      <div class="mb-3">
        <span id="btStatusPill" class="inline-block rounded-full bg-stone-100 px-3 py-1 text-[11px] font-bold text-stone-600">
          Printer: Belum Terhubung
        </span>
      </div>

      <div class="mb-4 flex flex-wrap gap-2">
        <button id="connectBtBtn" class="rounded-xl bg-blush-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blush-700">
          Hubungkan Bluetooth
        </button>
        <button id="printBtBtn" class="rounded-xl bg-sage-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-sage-700">
          Cetak ESC/POS
        </button>
        <button onclick="window.print()" class="rounded-xl border border-stone-200 px-3.5 py-2 text-xs font-semibold hover:bg-stone-50">
          Print Browser
        </button>
      </div>

      <div class="rounded-2xl bg-stone-100 p-4">
        <div id="receiptPrintArea" class="mx-auto border border-stone-300 bg-white p-3 font-mono text-[11px] leading-snug text-black shadow-sm"></div>
      </div>

      <div id="btLogBox" class="mt-3 rounded-xl bg-cream p-3 text-[11px] text-stone-600">
        Web Bluetooth API mendukung printer thermal 58mm/80mm melalui HTTPS atau localhost. Gunakan <strong>Print Browser</strong> sebagai fallback universal.
      </div>
    </div>
  </div>

  <script>
    let selectedOrderCode = null;
    let selectedOrderType = "ALL";
    let btCharacteristic = null;

    function initDashboard() {
      const state = renderAdminLayoutShell("orders");
      if (!state) return;
      renderStats(state);
      renderOrders(state);
    }

    function renderStats(state) {
      const totalOrders = state.orders.length;
      const waitCount = state.orders.filter(o => o.dpStatus.includes("Menunggu")).length;
      const omzet = state.orders.reduce((acc, o) => acc + o.totalAmount, 0);
      document.getElementById("statsRow").innerHTML = `
        <div class="rounded-xl border border-stone-200 bg-card px-4 py-2 text-xs">
          <span class="text-stone-500">Total Order:</span> <strong class="text-ink">${totalOrders}</strong>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-xs">
          <span class="text-amber-700">Perlu Cek DP:</span> <strong class="text-amber-900">${waitCount}</strong>
        </div>
        <div class="rounded-xl border border-stone-200 bg-card px-4 py-2 text-xs">
          <span class="text-stone-500">Nilai Order:</span> <strong class="text-blush-700">${formatRp(omzet)}</strong>
        </div>
      `;
    }

    function setOrderTypeFilter(type) {
      selectedOrderType = type;
      setTablePage("admin_orders", 1);
      document.querySelectorAll("[data-type-chip]").forEach(btn => {
        const active = btn.dataset.typeChip === type;
        btn.className = active
          ? "rounded-full bg-ink px-3 py-1 text-xs font-semibold text-card"
          : "rounded-full border border-stone-200 bg-card px-3 py-1 text-xs font-semibold text-stone-600 hover:border-blush-500";
      });
      renderOrders(loadStore());
    }

    function refreshOrdersTable() {
      renderOrders(loadStore());
    }

    function renderOrders(state) {
      const filter = document.getElementById("statusFilter").value;
      const q = document.getElementById("orderSearchInput").value.trim().toLowerCase();
      const list = state.orders.filter(o => {
        const matchType = selectedOrderType === "ALL" || o.items.some(it => it.mode === selectedOrderType);
        const matchStatus = filter === "ALL" || o.dpStatus === filter;
        const matchQ = !q || o.orderCode.toLowerCase().includes(q) || o.customerName.toLowerCase().includes(q);
        return matchType && matchStatus && matchQ;
      });

      const tbody = document.getElementById("ordersTableBody");
      const pagWrap = document.getElementById("ordersPaginationWrap");
      if (!list.length) {
        tbody.innerHTML = `<tr><td colspan="5" class="p-6 text-center text-xs text-stone-500">Tidak ada pemesanan yang cocok.</td></tr>`;
        pagWrap.innerHTML = "";
        return;
      }

      const pg = paginateRows("admin_orders", list, 5);
      tbody.innerHTML = pg.items.map(o => {
        const badgeCls = o.dpStatus === "Lunas" || o.dpStatus === "DP Terverifikasi"
          ? "bg-sage-100 text-sage-700"
          : "bg-amber-100 text-amber-800";

        return `
          <tr class="hover:bg-stone-50">
            <td class="p-3 align-top">
              <div class="font-bold text-ink">${o.orderCode}</div>
              <div class="font-semibold text-stone-700">${o.customerName}</div>
              <div class="text-[11px] text-stone-400">${o.customerWa}</div>
            </td>
            <td class="p-3 align-top">
              ${o.items.map(it => `
                <div class="mb-1">
                  <span class="mr-1.5 inline-block rounded px-1.5 py-0.5 text-[10px] font-bold ${it.mode === 'CUSTOM' ? 'bg-blush-100 text-blush-700' : 'bg-stone-100 text-stone-700'}">
                    ${it.mode === 'CUSTOM' ? 'CUSTOM' : 'PRODUK JADI'}
                  </span>
                  <span class="font-semibold text-ink">${it.name} (x${it.qty})</span>
                </div>
                <div class="text-[11px] text-stone-500">${it.detailsText}</div>
              `).join("")}
              <div class="mt-1 text-[11px] text-stone-500">${o.fulfillment} • ${o.schedule}</div>
            </td>
            <td class="p-3 align-top whitespace-nowrap">
              <div>Total: <strong>${formatRp(o.totalAmount)}</strong></div>
              <div>DP: ${formatRp(o.dpPaid)}</div>
              <div>Sisa: <strong class="text-blush-700">${formatRp(o.remainingAmount)}</strong></div>
            </td>
            <td class="p-3 align-top">
              <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold ${badgeCls}">${o.dpStatus}</span>
              ${o.proofUrl
                ? `<div class="mt-1"><a href="${o.proofUrl}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[10px] font-semibold text-blush-700 underline hover:text-blush-800">Lihat Bukti Pembayaran</a></div>`
                : `<div class="mt-1 text-[10px] text-stone-400">Bukti: ${o.proofLabel}</div>`
              }
            </td>
            <td class="p-3 align-top">
              <div class="flex flex-wrap gap-1.5">
                <button onclick="openReceiptModal('${o.orderCode}')" class="rounded-lg border border-stone-200 bg-card px-2.5 py-1.5 text-[11px] font-semibold hover:border-blush-500 hover:text-blush-700">Cetak Struk</button>
                ${o.dpStatus.includes("Menunggu") ? `<button onclick="verifyDp('${o.orderCode}')" class="rounded-lg bg-sage-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-sage-700">Verifikasi</button>` : ""}
                ${o.remainingAmount > 0 && o.dpStatus === "DP Terverifikasi" ? `<button onclick="settleOrder('${o.orderCode}')" class="rounded-lg bg-blush-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-blush-700">Lunasi</button>` : ""}
              </div>
            </td>
          </tr>
        `;
      }).join("");
      pagWrap.innerHTML = renderPaginationControls("admin_orders", pg, "refreshOrdersTable");
    }

    function openReceiptModal(code) {
      selectedOrderCode = code;
      const state = loadStore();
      renderReceipt(state);
      const modal = document.getElementById("receiptModal");
      modal.classList.remove("hidden");
      modal.classList.add("flex");
    }

    function closeReceiptModal() {
      const modal = document.getElementById("receiptModal");
      modal.classList.add("hidden");
      modal.classList.remove("flex");
    }

    function renderReceipt(state) {
      const s = state.storeSetup;
      const ord = state.orders.find(o => o.orderCode === selectedOrderCode) || state.orders[0];
      const el = document.getElementById("receiptPrintArea");
      el.style.width = s.paperWidth === 80 ? "340px" : "250px";

      if (!ord) {
        document.getElementById("modalOrderSubtitle").textContent = "";
        el.innerHTML = "<div class='text-center'>Belum ada pesanan</div>";
        return;
      }

      const receiptLogo = s.showLogoOnReceipt !== false ? (s.receiptLogoDataUrl || s.storeLogoDataUrl) : null;
      document.getElementById("modalOrderSubtitle").textContent = `${ord.orderCode} • ${ord.customerName} (${s.paperWidth}mm)`;
      el.innerHTML = `
        <div class="text-center">
          ${receiptLogo ? `<img src="${receiptLogo}" alt="${s.storeName}" class="mx-auto mb-1.5 max-h-14 max-w-[120px] object-contain grayscale contrast-125" />` : ""}
          <div class="text-sm font-bold">${s.storeName.toUpperCase()}</div>
          <div>${s.address}</div>
          <div>WA: ${s.whatsappNumber}</div>
        </div>
        <div class="my-2 border-t border-dashed border-stone-700"></div>
        <div>No     : <strong>${ord.orderCode}</strong></div>
        <div>Tgl    : ${ord.createdAt}</div>
        <div>Pemesan: ${ord.customerName}</div>
        <div>Metode : ${ord.fulfillment}</div>
        <div>Jadwal : ${ord.schedule}</div>
        <div class="my-2 border-t border-dashed border-stone-700"></div>
        ${ord.items.map(it => `
          <div class="mb-1.5">
            <div class="flex justify-between gap-2 font-bold">
              <span>${it.name} x${it.qty}</span>
              <span>${formatRp(it.subtotal)}</span>
            </div>
            <div class="text-[10px] text-stone-700">${it.detailsText}</div>
          </div>
        `).join("")}
        <div class="my-2 border-t border-dashed border-stone-700"></div>
        <div class="flex justify-between"><span>TOTAL</span><strong>${formatRp(ord.totalAmount)}</strong></div>
        <div class="flex justify-between"><span>DP QRIS</span><span>${formatRp(ord.dpPaid)}</span></div>
        <div class="flex justify-between"><span>STATUS</span><span>${ord.dpStatus}</span></div>
        <div class="my-2 border-t border-dashed border-stone-700"></div>
        <div class="flex justify-between text-xs font-bold">
          <span>SISA TAGIHAN</span>
          <span>${formatRp(ord.remainingAmount)}</span>
        </div>
        <div class="my-2 border-t border-dashed border-stone-700"></div>
        <div class="text-center text-[10px]">${s.receiptFooter}</div>
      `;
    }

    function verifyDp(code) {
      const state = loadStore();
      const ord = state.orders.find(o => o.orderCode === code);
      if (ord) {
        ord.dpStatus = ord.remainingAmount === 0 ? "Lunas" : "DP Terverifikasi";
        saveStore(state);
        initDashboard();
        showToast(`${code} berhasil diverifikasi!`);
      }
    }

    function settleOrder(code) {
      const state = loadStore();
      const ord = state.orders.find(o => o.orderCode === code);
      if (ord) {
        ord.dpPaid = ord.totalAmount;
        ord.remainingAmount = 0;
        ord.dpStatus = "Lunas";
        saveStore(state);
        initDashboard();
        showToast(`${code} ditandai LUNAS!`);
      }
    }

    document.getElementById("statusFilter").addEventListener("change", () => { setTablePage("admin_orders", 1); renderOrders(loadStore()); });
    document.getElementById("orderSearchInput").addEventListener("input", () => { setTablePage("admin_orders", 1); renderOrders(loadStore()); });

    document.getElementById("receiptModal").addEventListener("click", e => {
      if (e.target.id === "receiptModal") closeReceiptModal();
    });

    document.getElementById("connectBtBtn").addEventListener("click", async () => {
      const pill = document.getElementById("btStatusPill");
      const log = document.getElementById("btLogBox");
      if (!navigator.bluetooth) {
        pill.textContent = "Printer: Web Bluetooth Tidak Didukung";
        log.textContent = "Browser ini tidak mendukung Web Bluetooth API. Gunakan tombol Print Browser sebagai fallback.";
        return showToast("Web Bluetooth tidak didukung di browser ini.");
      }
      try {
        const device = await navigator.bluetooth.requestDevice({
          acceptAllDevices: true,
          optionalServices: ["000018f0-0000-1000-8000-00805f9b34fb", "49535343-fe7d-4ae5-8fa9-9fafd205e455"]
        });
        const server = await device.gatt.connect();
        const services = await server.getPrimaryServices();
        for (const svc of services) {
          const chars = await svc.getCharacteristics();
          const writable = chars.find(c => c.properties.write || c.properties.writeWithoutResponse);
          if (writable) { btCharacteristic = writable; break; }
        }
        pill.textContent = `Printer: ${device.name || "Terhubung"}`;
        log.textContent = btCharacteristic ? `Terhubung ke ${device.name}. Siap cetak ESC/POS!` : `Terhubung, karakteristik GATT write tidak ditemukan.`;
        showToast("Printer Bluetooth terhubung!");
      } catch (err) {
        log.textContent = `Koneksi dibatalkan/gagal: ${err.message}`;
      }
    });

    document.getElementById("printBtBtn").addEventListener("click", async () => {
      const state = loadStore();
      const ord = state.orders.find(o => o.orderCode === selectedOrderCode) || state.orders[0];
      if (!ord) return;
      const bytes = buildEscPosBytes(state.storeSetup, ord);
      if (btCharacteristic) {
        for (let i = 0; i < bytes.length; i += 100) {
          await btCharacteristic.writeValue(bytes.slice(i, i + 100));
        }
        showToast(`Struk ${ord.orderCode} tercetak ke printer Bluetooth!`);
      } else {
        document.getElementById("btLogBox").innerHTML =
          `<strong>Simulasi Payload ESC/POS (${bytes.length} bytes) siap untuk ${ord.orderCode}.</strong> Hubungkan printer BT asli atau klik <em>Print Browser</em>.`;
        showToast("Printer BT belum tersambung — simulasi ESC/POS dicatat di log.");
      }
    });

    initDashboard();
  </script>
