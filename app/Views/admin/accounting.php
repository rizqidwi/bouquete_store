<?php
/** @var string $baseUrl */
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Akuntansi &amp; Keuangan</span>
          <h1 id="accPageTitle" class="font-display text-2xl font-bold text-ink">Transaksi Kas</h1>
          <p id="accPageSubtitle" class="mt-1 text-xs text-stone-500 sm:text-sm">Pencatatan kas masuk, pengeluaran bahan &amp; operasional, hingga laporan laba rugi bulanan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <select id="monthFilter" class="rounded-xl border border-stone-200 bg-card px-3.5 py-2 text-xs font-semibold outline-none focus:border-blush-500"></select>
          <button onclick="exportCurrentCsv()" class="rounded-xl border border-stone-200 bg-card px-3.5 py-2 text-xs font-semibold text-ink-soft hover:border-blush-500">
            Export CSV
          </button>
          <button onclick="window.print()" class="rounded-xl bg-blush-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blush-700">
            Cetak Laporan
          </button>
        </div>
      </div>

      <!-- Quick Tab Strip inside Page -->
      <div id="accTabBar" class="mb-6 flex flex-wrap gap-2"></div>

      <!-- Printable Area -->
      <div id="accountingPrintArea" class="space-y-6"></div>
    

  <script>
    const MONTH_LABELS = {
      "01": "Januari", "02": "Februari", "03": "Maret", "04": "April",
      "05": "Mei", "06": "Juni", "07": "Juli", "08": "Agustus",
      "09": "September", "10": "Oktober", "11": "November", "12": "Desember"
    };

    const ACC_TABS = [
      { id: "cash", label: "Transaksi Kas", subtitle: "Catat kas masuk/keluar operasional & pantau arus kas dari pesanan." },
      { id: "sales", label: "Laporan Penjualan", subtitle: "Rekap omzet penjualan buket jadi vs custom, DP diterima, dan sisa piutang." },
      { id: "cashflow", label: "Pemasukan & Pengeluaran", subtitle: "Mutasi lengkap uang masuk (order & kas lain) serta pengeluaran toko." },
      { id: "monthly_cash", label: "Laporan Kas Bulanan", subtitle: "Saldo awal, total pemasukan, pengeluaran, dan saldo akhir kas tiap bulan." },
      { id: "pnl", label: "Laba Rugi Per Bulan", subtitle: "Laporan pendapatan, HPP bahan baku, beban operasional, dan laba bersih bulanan." }
    ];

    const urlParams = new URLSearchParams(window.location.search);
    let activeTab = urlParams.get("tab") || "cash";
    if (!ACC_TABS.some(t => t.id === activeTab)) activeTab = "cash";

    function getCurrentYearMonth() {
      const now = new Date();
      return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}`;
    }

    let selectedMonth = getCurrentYearMonth();
    let cashflowTypeFilter = "ALL";

    function formatMonthName(ym) {
      if (!ym || !ym.includes("-")) return ym;
      const [y, m] = ym.split("-");
      return `${MONTH_LABELS[m] || m} ${y}`;
    }

    function getAvailableMonths(state) {
      const set = new Set([getCurrentYearMonth()]);
      for (const tx of (state.accounting?.cashTransactions || [])) {
        if (tx.date) set.add(tx.date.slice(0, 7));
      }
      for (const o of (state.orders || [])) {
        const d = normalizeToIsoDate(o.createdAt || o.schedule);
        set.add(d.slice(0, 7));
      }
      return [...set].sort();
    }

    function computeMonthlyPnl(state, ym) {
      const ordersInMonth = (state.orders || []).filter(o =>
        o.dpStatus !== "Dibatalkan" && normalizeToIsoDate(o.createdAt || o.schedule).slice(0, 7) === ym
      );
      let readySales = 0;
      let customSales = 0;
      let cashReceivedFromOrders = 0;
      let receivableFromOrders = 0;

      for (const o of ordersInMonth) {
        cashReceivedFromOrders += Number(o.dpPaid || 0);
        receivableFromOrders += Number(o.remainingAmount || 0);
        for (const it of (o.items || [])) {
          if (it.mode === "CUSTOM") customSales += Number(it.subtotal || 0);
          else readySales += Number(it.subtotal || 0);
        }
      }

      const manualTx = (state.accounting?.cashTransactions || []).filter(tx => (tx.date || "").slice(0, 7) === ym);
      let otherIncome = 0;
      let hppTotal = 0;
      let opexTotal = 0;
      let capitalIn = 0;
      const hppItems = [];
      const opexItems = [];

      for (const tx of manualTx) {
        const amt = Number(tx.amount || 0);
        if (tx.type === "IN") {
          if (tx.pnlGroup === "CAPITAL") capitalIn += amt;
          else otherIncome += amt;
        } else {
          if (tx.pnlGroup === "HPP") {
            hppTotal += amt;
            hppItems.push(tx);
          } else {
            opexTotal += amt;
            opexItems.push(tx);
          }
        }
      }

      const totalRevenue = readySales + customSales + otherIncome;
      const grossProfit = totalRevenue - hppTotal;
      const netProfit = grossProfit - opexTotal;
      const grossMargin = totalRevenue ? Math.round((grossProfit / totalRevenue) * 100) : 0;
      const netMargin = totalRevenue ? Math.round((netProfit / totalRevenue) * 100) : 0;

      return {
        ordersInMonth,
        readySales,
        customSales,
        otherIncome,
        capitalIn,
        totalRevenue,
        hppTotal,
        hppItems,
        grossProfit,
        grossMargin,
        opexTotal,
        opexItems,
        netProfit,
        netMargin,
        cashReceivedFromOrders,
        receivableFromOrders
      };
    }

    function computeMonthlyCashLedger(state) {
      const months = getAvailableMonths(state);
      const allEntries = getAllCashEntries(state);
      let runningBalance = Number(state.accounting?.openingCashBalance || 0);
      const rows = [];

      for (const ym of months) {
        const monthEntries = allEntries.filter(e => e.monthKey === ym);
        const totalIn = monthEntries.filter(e => e.type === "IN").reduce((a, b) => a + Number(b.amount || 0), 0);
        const totalOut = monthEntries.filter(e => e.type === "OUT").reduce((a, b) => a + Number(b.amount || 0), 0);
        const netMutation = totalIn - totalOut;
        const opening = runningBalance;
        const closing = opening + netMutation;
        runningBalance = closing;
        rows.push({
          monthKey: ym,
          monthLabel: formatMonthName(ym),
          opening,
          totalIn,
          totalOut,
          netMutation,
          closing,
          txCount: monthEntries.length
        });
      }
      return rows;
    }

    function initAccounting() {
      const state = renderAdminLayoutShell("accounting", activeTab);
      if (!state) return;

      const tabMeta = ACC_TABS.find(t => t.id === activeTab) || ACC_TABS[0];
      document.getElementById("accPageTitle").textContent = tabMeta.label;
      document.getElementById("accPageSubtitle").textContent = tabMeta.subtitle;

      const months = getAvailableMonths(state);
      if (!months.includes(selectedMonth)) selectedMonth = months[months.length - 1];
      document.getElementById("monthFilter").innerHTML = months.map(m =>
        `<option value="${m}" ${m === selectedMonth ? "selected" : ""}>${formatMonthName(m)}</option>`
      ).join("");
      document.getElementById("monthFilter").classList.toggle("hidden", activeTab === "monthly_cash");

      document.getElementById("accTabBar").innerHTML = ACC_TABS.map(t => `
        <button type="button" onclick="switchAccTab('${t.id}')" class="rounded-full px-4 py-2 text-xs font-bold transition ${
          activeTab === t.id ? "bg-ink text-card" : "border border-stone-200 bg-card text-stone-600 hover:border-blush-500"
        }">${t.label}</button>
      `).join("");

      const area = document.getElementById("accountingPrintArea");
      if (activeTab === "cash") renderCashTab(state, area);
      else if (activeTab === "sales") renderSalesTab(state, area);
      else if (activeTab === "cashflow") renderCashflowTab(state, area);
      else if (activeTab === "monthly_cash") renderMonthlyCashTab(state, area);
      else renderPnlTab(state, area);
    }

    function switchAccTab(tabId) {
      activeTab = tabId;
      window.history.replaceState(null, "", `?tab=${tabId}`);
      initAccounting();
    }

    document.getElementById("monthFilter").addEventListener("change", e => {
      selectedMonth = e.target.value;
      setTablePage("acc_cash", 1);
      setTablePage("acc_sales", 1);
      setTablePage("acc_cashflow", 1);
      initAccounting();
    });

    // TAB 1: TRANSAKSI KAS
    function renderCashTab(state, area) {
      const entries = getAllCashEntries(state).filter(e => e.monthKey === selectedMonth);
      const totalIn = entries.filter(e => e.type === "IN").reduce((a, b) => a + b.amount, 0);
      const totalOut = entries.filter(e => e.type === "OUT").reduce((a, b) => a + b.amount, 0);
      const pg = paginateRows("acc_cash", entries, 5);

      area.innerHTML = `
        <div class="grid gap-4 sm:grid-cols-3">
          <div class="rounded-2xl border border-sage-100 bg-sage-50/70 p-4">
            <div class="text-xs font-semibold text-sage-700">Kas Masuk (${formatMonthName(selectedMonth)})</div>
            <div class="mt-1 text-2xl font-extrabold text-sage-700">${formatRp(totalIn)}</div>
          </div>
          <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4">
            <div class="text-xs font-semibold text-rose-700">Kas Keluar (${formatMonthName(selectedMonth)})</div>
            <div class="mt-1 text-2xl font-extrabold text-rose-700">${formatRp(totalOut)}</div>
          </div>
          <div class="rounded-2xl border border-stone-200 bg-card p-4">
            <div class="text-xs font-semibold text-stone-500">Selisih Kas Bulan Ini</div>
            <div class="mt-1 text-2xl font-extrabold text-ink">${formatRp(totalIn - totalOut)}</div>
          </div>
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-12">
          <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-4 shadow-sm sm:p-5 xl:col-span-4">
            <h2 class="mb-3 text-base font-bold text-ink">+ Catat Transaksi Kas</h2>
            <div class="space-y-3 text-xs">
              <div>
                <label class="mb-1 block font-semibold text-stone-600">Tanggal Transaksi</label>
                <input id="txDate" type="date" value="${selectedMonth}-24" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
              </div>
              <div class="grid grid-cols-2 gap-2.5">
                <div>
                  <label class="mb-1 block font-semibold text-stone-600">Jenis Arus Kas</label>
                  <select id="txType" onchange="syncTxPnlOptions()" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs font-semibold">
                    <option value="OUT">Kas Keluar (Pengeluaran)</option>
                    <option value="IN">Kas Masuk (Pemasukan)</option>
                  </select>
                </div>
                <div>
                  <label class="mb-1 block font-semibold text-stone-600">Pos Laba Rugi</label>
                  <select id="txPnlGroup" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs font-semibold">
                    <option value="HPP">HPP / Bahan Baku</option>
                    <option value="OPEX">Beban Operasional</option>
                  </select>
                </div>
              </div>
              <div class="grid grid-cols-2 gap-2.5">
                <div>
                  <label class="mb-1 block font-semibold text-stone-600">Kategori</label>
                  <input id="txCategory" type="text" placeholder="Contoh: Bahan Baku Bunga" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs" />
                </div>
                <div>
                  <label class="mb-1 block font-semibold text-stone-600">Akun Kas</label>
                  <select id="txAccount" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs">
                    <option value="Kas Toko">Kas Toko</option>
                    <option value="QRIS / Bank">QRIS / Bank</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="mb-1 block font-semibold text-stone-600">Nominal (Rp)</label>
                <input id="txAmount" type="number" min="500" step="500" placeholder="50000" class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs font-bold" />
              </div>
              <div>
                <label class="mb-1 block font-semibold text-stone-600">Keterangan</label>
                <textarea id="txDesc" rows="2" placeholder="Catatan pengeluaran atau pemasukan kas..." class="w-full rounded-xl border border-stone-200 px-3 py-2 text-xs"></textarea>
              </div>
              <button type="button" onclick="saveCashTransaction()" class="w-full rounded-xl bg-blush-600 py-2.5 text-xs font-bold text-white hover:bg-blush-700">
                Simpan Transaksi Kas
              </button>
            </div>
          </section>

          <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-4 shadow-sm sm:p-5 xl:col-span-8">
            <h2 class="mb-3 text-base font-bold text-ink">Buku Transaksi Kas — ${formatMonthName(selectedMonth)}</h2>
            <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat kolom lengkap →</p>
            <div class="overflow-x-auto">
              <table class="w-full min-w-[680px] border-collapse text-left text-xs">
                <thead>
                  <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                    <th class="whitespace-nowrap p-3">Tanggal</th>
                    <th class="whitespace-nowrap p-3">Kategori &amp; Keterangan</th>
                    <th class="whitespace-nowrap p-3">Akun</th>
                    <th class="whitespace-nowrap p-3">Tipe</th>
                    <th class="whitespace-nowrap p-3 text-right">Nominal</th>
                    <th class="whitespace-nowrap p-3">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                  ${pg.items.length ? pg.items.map(e => `
                    <tr class="hover:bg-stone-50">
                      <td class="p-3 whitespace-nowrap font-mono">${e.date}</td>
                      <td class="p-3">
                        <div class="font-bold text-ink">${e.category}</div>
                        <div class="text-[11px] text-stone-500">${e.description}</div>
                      </td>
                      <td class="p-3 whitespace-nowrap">${e.account}</td>
                      <td class="p-3">
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${e.type === 'IN' ? 'bg-sage-100 text-sage-700' : 'bg-rose-100 text-rose-700'}">
                          ${e.type === 'IN' ? 'MASUK' : 'KELUAR'}
                        </span>
                      </td>
                      <td class="p-3 text-right font-bold ${e.type === 'IN' ? 'text-sage-700' : 'text-rose-700'}">
                        ${e.type === 'IN' ? '+' : '-'}${formatRp(e.amount)}
                      </td>
                      <td class="p-3">
                        ${e.source === 'MANUAL'
                          ? `<button onclick="deleteCashTx('${e.id}')" class="rounded-lg border border-stone-200 px-2 py-1 text-[11px] text-rose-600 hover:bg-rose-50">Hapus</button>`
                          : `<span class="text-[10px] font-semibold text-stone-400">Otomatis Order</span>`
                        }
                      </td>
                    </tr>
                  `).join("") : `<tr><td colspan="6" class="p-6 text-center text-stone-500">Belum ada transaksi kas pada bulan ini.</td></tr>`}
                </tbody>
              </table>
            </div>
            ${renderPaginationControls("acc_cash", pg, "initAccounting")}
          </section>
        </div>
      `;
    }

    function syncTxPnlOptions() {
      const type = document.getElementById("txType").value;
      const sel = document.getElementById("txPnlGroup");
      if (type === "OUT") {
        sel.innerHTML = `<option value="HPP">HPP / Bahan Baku</option><option value="OPEX">Beban Operasional</option>`;
      } else {
        sel.innerHTML = `<option value="OTHER_INCOME">Pendapatan Usaha Lain</option><option value="CAPITAL">Tambah Modal (Non Laba Rugi)</option>`;
      }
    }

    function saveCashTransaction() {
      const date = document.getElementById("txDate").value;
      const type = document.getElementById("txType").value;
      const pnlGroup = document.getElementById("txPnlGroup").value;
      const category = document.getElementById("txCategory").value.trim() || (type === "OUT" ? "Pengeluaran Toko" : "Pemasukan Kas");
      const account = document.getElementById("txAccount").value;
      const amount = Number(document.getElementById("txAmount").value || 0);
      const description = document.getElementById("txDesc").value.trim() || "-";
      if (!date || amount <= 0) return showToast("Tanggal dan nominal wajib diisi!");

      const state = loadStore();
      state.accounting.cashTransactions.unshift({
        id: "KAS-" + Date.now(),
        date,
        type,
        pnlGroup,
        category,
        account,
        amount,
        description
      });
      saveStore(state);
      selectedMonth = date.slice(0, 7);
      initAccounting();
      showToast("Transaksi kas tersimpan!");
    }

    function deleteCashTx(id) {
      const state = loadStore();
      state.accounting.cashTransactions = state.accounting.cashTransactions.filter(x => x.id !== id);
      saveStore(state);
      initAccounting();
      showToast("Transaksi kas dihapus.");
    }

    // TAB 2: LAPORAN PENJUALAN
    function renderSalesTab(state, area) {
      const pnl = computeMonthlyPnl(state, selectedMonth);
      const orderTotal = pnl.readySales + pnl.customSales;
      const pg = paginateRows("acc_sales", pnl.ordersInMonth, 5);

      area.innerHTML = `
        <div class="grid gap-4 sm:grid-cols-4">
          <div class="rounded-2xl border border-stone-200 bg-card p-4">
            <div class="text-xs font-semibold text-stone-500">Total Penjualan Order</div>
            <div class="mt-1 text-2xl font-extrabold text-ink">${formatRp(orderTotal)}</div>
            <div class="mt-1 text-[11px] text-stone-500">${pnl.ordersInMonth.length} transaksi</div>
          </div>
          <div class="rounded-2xl border border-stone-200 bg-card p-4">
            <div class="text-xs font-semibold text-stone-500">Buket Jadi vs Custom</div>
            <div class="mt-1 text-sm font-bold text-ink">Jadi: ${formatRp(pnl.readySales)}</div>
            <div class="text-sm font-bold text-blush-700">Custom: ${formatRp(pnl.customSales)}</div>
          </div>
          <div class="rounded-2xl border border-sage-100 bg-sage-50/70 p-4">
            <div class="text-xs font-semibold text-sage-700">Uang Diterima (DP/Lunas)</div>
            <div class="mt-1 text-2xl font-extrabold text-sage-700">${formatRp(pnl.cashReceivedFromOrders)}</div>
          </div>
          <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
            <div class="text-xs font-semibold text-amber-800">Piutang Sisa Pelunasan</div>
            <div class="mt-1 text-2xl font-extrabold text-amber-900">${formatRp(pnl.receivableFromOrders)}</div>
          </div>
        </div>

        <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-4 shadow-sm sm:p-5">
          <h2 class="mb-3 text-base font-bold text-ink">Rincian Penjualan — ${formatMonthName(selectedMonth)}</h2>
          <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat kolom lengkap →</p>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] border-collapse text-left text-xs">
              <thead>
                <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                  <th class="whitespace-nowrap p-3">No. Order &amp; Tgl</th>
                  <th class="whitespace-nowrap p-3">Pelanggan</th>
                  <th class="whitespace-nowrap p-3">Item Terjual</th>
                  <th class="whitespace-nowrap p-3 text-right">Total Tagihan</th>
                  <th class="whitespace-nowrap p-3 text-right">Dibayar</th>
                  <th class="whitespace-nowrap p-3 text-right">Piutang Sisa</th>
                  <th class="whitespace-nowrap p-3">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-100">
                ${pg.items.length ? pg.items.map(o => `
                  <tr>
                    <td class="p-3 font-bold">${o.orderCode}<div class="font-normal text-stone-400">${o.createdAt}</div></td>
                    <td class="p-3">${o.customerName}</td>
                    <td class="p-3">${o.items.map(i => `${i.name} (x${i.qty})`).join(", ")}</td>
                    <td class="p-3 text-right font-bold">${formatRp(o.totalAmount)}</td>
                    <td class="p-3 text-right text-sage-700 font-semibold">${formatRp(o.dpPaid)}</td>
                    <td class="p-3 text-right text-blush-700 font-semibold">${formatRp(o.remainingAmount)}</td>
                    <td class="p-3"><span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-[10px] font-bold">${o.dpStatus}</span></td>
                  </tr>
                `).join("") : `<tr><td colspan="7" class="p-6 text-center text-stone-500">Belum ada penjualan pada bulan ini.</td></tr>`}
              </tbody>
            </table>
          </div>
          ${renderPaginationControls("acc_sales", pg, "initAccounting")}
        </section>
      `;
    }

    // TAB 3: PEMASUKAN & PENGELUARAN
    function renderCashflowTab(state, area) {
      const all = getAllCashEntries(state).filter(e => e.monthKey === selectedMonth);
      const totalIn = all.filter(e => e.type === "IN").reduce((a, b) => a + b.amount, 0);
      const totalOut = all.filter(e => e.type === "OUT").reduce((a, b) => a + b.amount, 0);
      const filtered = all.filter(e => cashflowTypeFilter === "ALL" || e.type === cashflowTypeFilter);
      const pg = paginateRows("acc_cashflow", filtered, 5);

      area.innerHTML = `
        <div class="grid gap-4 sm:grid-cols-3">
          <div class="rounded-2xl border border-sage-100 bg-sage-50/70 p-4">
            <div class="text-xs font-semibold text-sage-700">Total Pemasukan</div>
            <div class="mt-1 text-2xl font-extrabold text-sage-700">${formatRp(totalIn)}</div>
          </div>
          <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4">
            <div class="text-xs font-semibold text-rose-700">Total Pengeluaran</div>
            <div class="mt-1 text-2xl font-extrabold text-rose-700">${formatRp(totalOut)}</div>
          </div>
          <div class="rounded-2xl border border-stone-200 bg-card p-4">
            <div class="text-xs font-semibold text-stone-500">Arus Kas Bersih</div>
            <div class="mt-1 text-2xl font-extrabold ${totalIn - totalOut >= 0 ? 'text-sage-700' : 'text-rose-700'}">${formatRp(totalIn - totalOut)}</div>
          </div>
        </div>

        <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold text-ink">Laporan Pemasukan &amp; Pengeluaran — ${formatMonthName(selectedMonth)}</h2>
            <div class="flex gap-1.5">
              ${["ALL", "IN", "OUT"].map(tp => `
                <button onclick="setCashflowFilter('${tp}')" class="rounded-full px-3 py-1 text-xs font-semibold ${
                  cashflowTypeFilter === tp ? "bg-ink text-card" : "border border-stone-200 text-stone-600"
                }">${tp === "ALL" ? "Semua" : tp === "IN" ? "Pemasukan" : "Pengeluaran"}</button>
              `).join("")}
            </div>
          </div>

          <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat kolom lengkap →</p>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left text-xs">
              <thead>
                <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                  <th class="whitespace-nowrap p-3">Tanggal</th>
                  <th class="whitespace-nowrap p-3">Sumber / Kategori</th>
                  <th class="whitespace-nowrap p-3">Uraian</th>
                  <th class="whitespace-nowrap p-3 text-right">Pemasukan</th>
                  <th class="whitespace-nowrap p-3 text-right">Pengeluaran</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-100">
                ${pg.items.length ? pg.items.map(e => `
                  <tr>
                    <td class="p-3 font-mono">${e.date}</td>
                    <td class="p-3 font-bold">${e.category}</td>
                    <td class="p-3 text-stone-600">${e.description}</td>
                    <td class="p-3 text-right font-bold text-sage-700">${e.type === "IN" ? formatRp(e.amount) : "-"}</td>
                    <td class="p-3 text-right font-bold text-rose-700">${e.type === "OUT" ? formatRp(e.amount) : "-"}</td>
                  </tr>
                `).join("") : `<tr><td colspan="5" class="p-6 text-center text-stone-500">Tidak ada mutasi pemasukan/pengeluaran.</td></tr>`}
              </tbody>
            </table>
          </div>
          ${renderPaginationControls("acc_cashflow", pg, "initAccounting")}
        </section>
      `;
    }

    function setCashflowFilter(tp) {
      cashflowTypeFilter = tp;
      setTablePage("acc_cashflow", 1);
      initAccounting();
    }

    // TAB 4: LAPORAN KAS BULANAN
    function renderMonthlyCashTab(state, area) {
      const rows = computeMonthlyCashLedger(state);
      const latestClosing = rows.length ? rows[rows.length - 1].closing : Number(state.accounting?.openingCashBalance || 0);
      const pg = paginateRows("acc_monthly_cash", rows, 5);

      area.innerHTML = `
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
            <label class="mb-1 block text-xs font-bold text-stone-600">Saldo Awal Kas (Awal Periode Pembukuan)</label>
            <div class="mt-2 flex flex-col gap-2 sm:flex-row">
              <input id="openingBalInput" type="number" step="10000" value="${state.accounting?.openingCashBalance || 0}"
                class="min-w-0 flex-1 rounded-xl border border-stone-200 px-3.5 py-2 text-sm font-bold" />
              <button onclick="saveOpeningBalance()" class="shrink-0 rounded-xl bg-blush-600 px-4 py-2 text-xs font-bold text-white hover:bg-blush-700">Update Saldo Awal</button>
            </div>
          </div>

          <div class="rounded-2xl border border-blush-200 bg-blush-50/70 p-5 shadow-sm">
            <div class="text-xs font-semibold text-blush-700">Posisi Saldo Kas Terkini (Akhir Periode)</div>
            <div class="mt-1 text-3xl font-extrabold text-blush-700">${formatRp(latestClosing)}</div>
            <div class="mt-1 text-xs text-stone-600">Akumulasi otomatis dari seluruh kas masuk &amp; keluar bulanan.</div>
          </div>
        </div>

        <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-4 shadow-sm sm:p-5">
          <h2 class="mb-3 text-base font-bold text-ink">Rekapitulasi Laporan Kas Tiap Bulan</h2>
          <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser tabel ke samping untuk melihat kolom lengkap →</p>
          <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left text-xs">
              <thead>
                <tr class="border-b border-stone-200 bg-stone-50 text-stone-500">
                  <th class="whitespace-nowrap p-3">Bulan</th>
                  <th class="whitespace-nowrap p-3 text-right">Saldo Awal</th>
                  <th class="whitespace-nowrap p-3 text-right">Pemasukan Kas</th>
                  <th class="whitespace-nowrap p-3 text-right">Pengeluaran Kas</th>
                  <th class="whitespace-nowrap p-3 text-right">Mutasi Bersih</th>
                  <th class="whitespace-nowrap p-3 text-right">Saldo Akhir Kas</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-stone-100">
                ${pg.items.map(r => `
                  <tr class="hover:bg-stone-50">
                    <td class="p-3 font-bold text-ink">${r.monthLabel} <span class="text-[11px] font-normal text-stone-400">(${r.txCount} trx)</span></td>
                    <td class="p-3 text-right">${formatRp(r.opening)}</td>
                    <td class="p-3 text-right font-semibold text-sage-700">+${formatRp(r.totalIn)}</td>
                    <td class="p-3 text-right font-semibold text-rose-700">-${formatRp(r.totalOut)}</td>
                    <td class="p-3 text-right font-bold ${r.netMutation >= 0 ? 'text-sage-700' : 'text-rose-700'}">${formatRp(r.netMutation)}</td>
                    <td class="p-3 text-right font-extrabold text-ink">${formatRp(r.closing)}</td>
                  </tr>
                `).join("")}
              </tbody>
            </table>
          </div>
          ${renderPaginationControls("acc_monthly_cash", pg, "initAccounting")}
        </section>
      `;
    }

    function saveOpeningBalance() {
      const val = Number(document.getElementById("openingBalInput").value || 0);
      const state = loadStore();
      state.accounting.openingCashBalance = val;
      saveStore(state);
      initAccounting();
      showToast("Saldo awal kas diperbarui!");
    }

    // TAB 5: LABA RUGI PER BULAN
    function renderPnlTab(state, area) {
      const pnl = computeMonthlyPnl(state, selectedMonth);

      area.innerHTML = `
        <section class="rounded-2xl border border-stone-200 bg-card p-6 shadow-sm">
          <div class="mb-5 border-b border-stone-200 pb-4 text-center">
            <div class="text-xs font-bold uppercase tracking-widest text-blush-600">${state.storeSetup.storeName}</div>
            <h2 class="mt-1 font-display text-2xl font-bold text-ink">Laporan Laba Rugi</h2>
            <div class="text-xs text-stone-500">Periode: ${formatMonthName(selectedMonth)}</div>
          </div>

          <div class="mx-auto max-w-3xl space-y-5 text-sm">
            <!-- A. Pendapatan -->
            <div>
              <div class="mb-2 border-b border-stone-200 pb-1 text-xs font-bold uppercase tracking-wider text-stone-500">A. Pendapatan Usaha</div>
              <div class="space-y-1.5">
                <div class="flex justify-between"><span>Penjualan Produk Buket Jadi</span><span>${formatRp(pnl.readySales)}</span></div>
                <div class="flex justify-between"><span>Penjualan Buket Custom</span><span>${formatRp(pnl.customSales)}</span></div>
                <div class="flex justify-between"><span>Pendapatan Usaha Lainnya</span><span>${formatRp(pnl.otherIncome)}</span></div>
                <div class="flex justify-between border-t border-stone-200 pt-2 font-bold text-ink">
                  <span>Total Pendapatan (Omzet)</span>
                  <span>${formatRp(pnl.totalRevenue)}</span>
                </div>
              </div>
            </div>

            <!-- B. HPP / Bahan Baku -->
            <div>
              <div class="mb-2 border-b border-stone-200 pb-1 text-xs font-bold uppercase tracking-wider text-stone-500">B. Harga Pokok Penjualan (Bahan Baku &amp; Wrapping)</div>
              <div class="space-y-1.5">
                ${pnl.hppItems.length
                  ? pnl.hppItems.map(x => `<div class="flex items-start justify-between gap-3 text-stone-700"><span class="min-w-0 break-words">${x.category} (${x.description})</span><span class="shrink-0 whitespace-nowrap">(${formatRp(x.amount)})</span></div>`).join("")
                  : `<div class="text-xs text-stone-400">Belum ada biaya bahan baku tercatat bulan ini</div>`
                }
                <div class="flex justify-between border-t border-stone-200 pt-2 font-bold text-rose-700">
                  <span>Total HPP / Bahan Produksi</span>
                  <span>(${formatRp(pnl.hppTotal)})</span>
                </div>
              </div>
            </div>

            <!-- Laba Kotor -->
            <div class="flex items-center justify-between rounded-xl bg-stone-100 px-4 py-3 font-bold text-ink">
              <span>LABA KOTOR (Gross Profit) • Margin ${pnl.grossMargin}%</span>
              <span>${formatRp(pnl.grossProfit)}</span>
            </div>

            <!-- C. Beban Operasional -->
            <div>
              <div class="mb-2 border-b border-stone-200 pb-1 text-xs font-bold uppercase tracking-wider text-stone-500">C. Beban Operasional Toko</div>
              <div class="space-y-1.5">
                ${pnl.opexItems.length
                  ? pnl.opexItems.map(x => `<div class="flex items-start justify-between gap-3 text-stone-700"><span class="min-w-0 break-words">${x.category} (${x.description})</span><span class="shrink-0 whitespace-nowrap">(${formatRp(x.amount)})</span></div>`).join("")
                  : `<div class="text-xs text-stone-400">Belum ada beban operasional tercatat bulan ini</div>`
                }
                <div class="flex justify-between border-t border-stone-200 pt-2 font-bold text-rose-700">
                  <span>Total Beban Operasional</span>
                  <span>(${formatRp(pnl.opexTotal)})</span>
                </div>
              </div>
            </div>

            <!-- Laba/Rugi Bersih -->
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border p-5 ${
              pnl.netProfit >= 0 ? "border-sage-200 bg-sage-50 text-sage-700" : "border-rose-200 bg-rose-50 text-rose-700"
            }">
              <div>
                <div class="text-xs font-bold uppercase tracking-wider">Laba / Rugi Bersih (Net Profit)</div>
                <div class="text-xs opacity-80">Net Profit Margin: ${pnl.netMargin}%</div>
              </div>
              <div class="text-2xl font-extrabold">${formatRp(pnl.netProfit)}</div>
            </div>

            <div class="rounded-xl border border-stone-200 bg-cream p-3.5 text-xs text-stone-600">
              <strong>Catatan Arus Kas Penjualan:</strong> Dari total penjualan order sebesar ${formatRp(pnl.readySales + pnl.customSales)}, kas yang sudah masuk (DP &amp; Pelunasan) sebesar <strong>${formatRp(pnl.cashReceivedFromOrders)}</strong> dan sisa piutang pelunasan sebesar <strong>${formatRp(pnl.receivableFromOrders)}</strong>.
            </div>
          </div>
        </section>
      `;
    }

    function exportCurrentCsv() {
      const state = loadStore();
      let csv = "";
      if (activeTab === "monthly_cash") {
        const rows = computeMonthlyCashLedger(state);
        csv = "Bulan,Saldo Awal,Pemasukan,Pengeluaran,Mutasi Bersih,Saldo Akhir\n" +
          rows.map(r => `"${r.monthLabel}",${r.opening},${r.totalIn},${r.totalOut},${r.netMutation},${r.closing}`).join("\n");
      } else if (activeTab === "pnl") {
        const p = computeMonthlyPnl(state, selectedMonth);
        csv = "Pos Laporan,Nominal\n" +
          `"Penjualan Produk Jadi",${p.readySales}\n"Penjualan Buket Custom",${p.customSales}\n"Pendapatan Lain",${p.otherIncome}\n"Total Pendapatan",${p.totalRevenue}\n"Total HPP Bahan Baku",${p.hppTotal}\n"Laba Kotor",${p.grossProfit}\n"Total Beban Operasional",${p.opexTotal}\n"Laba Bersih",${p.netProfit}`;
      } else {
        const entries = getAllCashEntries(state).filter(e => e.monthKey === selectedMonth);
        csv = "Tanggal,Tipe,Kategori,Akun,Nominal,Keterangan\n" +
          entries.map(e => `"${e.date}","${e.type}","${e.category}","${e.account}",${e.amount},"${e.description.replace(/"/g, '""')}"`).join("\n");
      }
      const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
      const a = document.createElement("a");
      a.href = URL.createObjectURL(blob);
      a.download = `laporan_${activeTab}_${selectedMonth}.csv`;
      a.click();
      showToast("File CSV diunduh!");
    }

    initAccounting();
  </script>
