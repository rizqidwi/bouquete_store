<?php
/** @var string $baseUrl */
/** @var string $adminBaseUrl */
?>
<!-- Page Header -->
      <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-blush-600">Ringkasan Penjualan &amp; Produksi</span>
          <h1 class="font-display text-2xl font-bold text-ink">Dashboard Operasional</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <a href="<?= \App\Core\View::e($adminBaseUrl ?? ($baseUrl . '/portal-admin')) ?>/orders" class="rounded-xl border border-stone-200 bg-card px-4 py-2 text-xs font-semibold text-ink-soft hover:border-blush-500 hover:text-blush-700">
            Buka Tabel Pemesanan
          </a>
        </div>
      </div>

      <!-- KPI Cards -->
      <section id="kpiGrid" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"></section>

      <!-- Calendar + Daily Agenda -->
      <div class="grid items-start gap-6 xl:grid-cols-12">
        <!-- Google Calendar Style Grid -->
        <section class="min-w-0 rounded-2xl border border-stone-200 bg-card p-4 shadow-sm sm:p-5 xl:col-span-8">
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 id="calendarMonthTitle" class="font-display text-xl font-bold text-ink">Desember 2026</h2>
              <p class="text-xs text-stone-500">Klik tanggal atau acara pesanan untuk melihat detail jadwal produksi</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button onclick="changeMonth(-1)" class="rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold hover:bg-stone-50">Sebelumnya</button>
              <button onclick="jumpToday()" class="rounded-xl border border-blush-200 bg-blush-50 px-3 py-1.5 text-xs font-bold text-blush-700 hover:bg-blush-100">Hari Ini</button>
              <button onclick="changeMonth(1)" class="rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold hover:bg-stone-50">Berikutnya</button>
            </div>
          </div>

          <!-- Legend -->
          <div class="mb-4 flex flex-wrap items-center gap-3 text-[11px] font-semibold text-stone-600 sm:gap-4">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Menunggu Verifikasi DP</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-blush-600"></span> DP Terverifikasi (Produksi)</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sage-600"></span> Lunas / Selesai</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Dibatalkan</span>
          </div>

          <p class="mb-2 text-[11px] text-stone-400 sm:hidden">← Geser kalender ke samping jika layar sempit →</p>
          <div class="overflow-x-auto">
            <div class="min-w-[540px]">
              <!-- Day Names -->
              <div class="grid grid-cols-7 border-b border-stone-200 bg-stone-50 text-center text-[11px] font-bold uppercase tracking-wider text-stone-500">
                <div class="py-2">Min</div>
                <div class="py-2">Sen</div>
                <div class="py-2">Sel</div>
                <div class="py-2">Rab</div>
                <div class="py-2">Kam</div>
                <div class="py-2">Jum</div>
                <div class="py-2">Sab</div>
              </div>

              <!-- Month Grid -->
              <div id="calendarGrid" class="grid grid-cols-7 border-l border-stone-200"></div>
            </div>
          </div>
        </section>

        <!-- Right Side: Daily Agenda & Sales Breakdown -->
        <div class="min-w-0 space-y-5 xl:col-span-4">
          <!-- Selected Date Agenda -->
          <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
            <div class="mb-3 flex items-center justify-between border-b border-stone-100 pb-3">
              <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-blush-600">Jadwal Tanggal Terpilih</div>
                <h3 id="selectedDateHeading" class="font-display text-lg font-bold text-ink">25 Desember 2026</h3>
              </div>
              <span id="selectedDateCountBadge" class="rounded-full bg-blush-50 px-3 py-1 text-xs font-bold text-blush-700">0 Order</span>
            </div>

            <div id="dailyAgendaList" class="space-y-3"></div>
          </section>

          <!-- Sales Breakdown & Production Readiness -->
          <section class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
            <h3 class="mb-3 text-sm font-bold text-ink">Komposisi Penjualan</h3>
            <div id="salesBreakdownBox" class="space-y-3 text-xs"></div>
          </section>
        </div>
      </div>
    

  <script>
    const MONTH_NAMES = [
      "Januari", "Februari", "Maret", "April", "Mei", "Juni",
      "Juli", "Agustus", "September", "Oktober", "November", "Desember"
    ];

    const _now = new Date();
    const _todayIso = `${_now.getFullYear()}-${String(_now.getMonth() + 1).padStart(2, "0")}-${String(_now.getDate()).padStart(2, "0")}`;
    let viewYear = _now.getFullYear();
    let viewMonth = _now.getMonth();
    let selectedDateStr = _todayIso;

    function normalizeScheduleDate(scheduleStr) {
      if (!scheduleStr) return { dateKey: "", timeStr: "00:00" };
      const cleaned = scheduleStr.trim().replace("T", " ");
      const parts = cleaned.split(/\s+/);
      let datePart = parts[0] || "";
      const timeStr = (parts[1] || "00:00").slice(0, 5);
      if (/^\d{2}\/\d{2}\/\d{4}$/.test(datePart)) {
        const [d, m, y] = datePart.split("/");
        datePart = `${y}-${m}-${d}`;
      }
      return { dateKey: datePart, timeStr };
    }

    function formatDateIndo(isoDate) {
      if (!isoDate || !isoDate.includes("-")) return isoDate;
      const [y, m, d] = isoDate.split("-").map(Number);
      return `${d} ${MONTH_NAMES[m - 1]} ${y}`;
    }

    function initOverview() {
      const state = renderAdminLayoutShell("dashboard");
      if (!state) return;
      renderKpis(state);
      renderCalendar(state);
      renderDailyAgenda(state);
      renderSalesBreakdown(state);
    }

    function renderKpis(state) {
      const orders = (state.orders || []).filter(o => o.dpStatus !== "Dibatalkan");
      const cancelledOrders = (state.orders || []).length - orders.length;
      const totalOrders = orders.length;
      const customOrders = orders.filter(o => o.items.some(i => i.mode === "CUSTOM")).length;
      const readyOrders = orders.filter(o => o.items.some(i => i.mode === "READY")).length;

      const doneOrders = orders.filter(o => o.dpStatus === "Lunas").length;
      const inProgressOrders = orders.filter(o => o.dpStatus === "DP Terverifikasi").length;
      const pendingOrders = orders.filter(o => o.dpStatus.includes("Menunggu")).length;

      const totalSales = orders.reduce((acc, o) => acc + o.totalAmount, 0);
      const cashReceived = orders.reduce((acc, o) => acc + o.dpPaid, 0);
      const receivable = orders.reduce((acc, o) => acc + o.remainingAmount, 0);
      const completionPct = totalOrders ? Math.round((doneOrders / totalOrders) * 100) : 0;

      document.getElementById("kpiGrid").innerHTML = `
        <div class="rounded-2xl border border-stone-200 bg-card p-5 shadow-sm">
          <div class="text-xs font-semibold text-stone-500">Pesanan Aktif</div>
          <div class="mt-1 text-3xl font-extrabold text-ink">${totalOrders}</div>
          <div class="mt-2 text-xs text-stone-500">${customOrders} Custom • ${readyOrders} Produk Jadi${cancelledOrders > 0 ? ` • ${cancelledOrders} Batal` : ""}</div>
        </div>

        <div class="rounded-2xl border border-sage-200 bg-sage-50 p-5 shadow-sm">
          <div class="text-xs font-semibold text-sage-700">Pesanan Selesai (Lunas)</div>
          <div class="mt-1 text-3xl font-extrabold text-sage-700">${doneOrders}</div>
          <div class="mt-2 text-xs font-medium text-sage-700">${completionPct}% selesai dari total pesanan</div>
        </div>

        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 shadow-sm">
          <div class="text-xs font-semibold text-amber-800">Antrean Produksi &amp; Cek DP</div>
          <div class="mt-1 text-3xl font-extrabold text-amber-900">${inProgressOrders + pendingOrders}</div>
          <div class="mt-2 text-xs text-amber-800">${inProgressOrders} siap dirangkai • ${pendingOrders} cek DP</div>
        </div>

        <div class="rounded-2xl border border-blush-200 bg-blush-50/80 p-5 shadow-sm">
          <div class="text-xs font-semibold text-blush-700">Total Penjualan</div>
          <div class="mt-1 text-2xl font-extrabold text-blush-700">${formatRp(totalSales)}</div>
          <div class="mt-2 text-xs text-stone-600">Masuk: <strong>${formatRp(cashReceived)}</strong> • Sisa: ${formatRp(receivable)}</div>
        </div>
      `;
    }

    function renderCalendar(state) {
      document.getElementById("calendarMonthTitle").textContent = `${MONTH_NAMES[viewMonth]} ${viewYear}`;

      // Map orders by dateKey
      const eventsByDate = {};
      for (const ord of state.orders) {
        const { dateKey, timeStr } = normalizeScheduleDate(ord.schedule);
        if (!dateKey) continue;
        if (!eventsByDate[dateKey]) eventsByDate[dateKey] = [];
        eventsByDate[dateKey].push({ ...ord, timeStr });
      }
      for (const key of Object.keys(eventsByDate)) {
        eventsByDate[key].sort((a, b) => a.timeStr.localeCompare(b.timeStr));
      }

      const firstDayIdx = new Date(viewYear, viewMonth, 1).getDay();
      const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
      const totalCells = Math.ceil((firstDayIdx + daysInMonth) / 7) * 7;

      let cellsHtml = "";
      for (let cell = 0; cell < totalCells; cell++) {
        const dayNum = cell - firstDayIdx + 1;
        if (dayNum < 1 || dayNum > daysInMonth) {
          cellsHtml += `<div class="min-h-[104px] border-b border-r border-stone-200 bg-stone-50/60 p-1.5"></div>`;
          continue;
        }

        const mm = String(viewMonth + 1).padStart(2, "0");
        const dd = String(dayNum).padStart(2, "0");
        const dateKey = `${viewYear}-${mm}-${dd}`;
        const dayEvents = eventsByDate[dateKey] || [];
        const isSelected = selectedDateStr === dateKey;
        const isToday = dateKey === _todayIso;

        const pillsHtml = dayEvents.slice(0, 3).map(ev => {
          const pillCls = ev.dpStatus === "Dibatalkan"
            ? "bg-rose-100 text-rose-700 border-rose-200 line-through"
            : ev.dpStatus === "Lunas"
              ? "bg-sage-100 text-sage-700 border-sage-200"
              : ev.dpStatus === "DP Terverifikasi"
                ? "bg-blush-100 text-blush-700 border-blush-200"
                : "bg-amber-100 text-amber-800 border-amber-200";
          return `
            <div onclick="event.stopPropagation(); selectDate('${dateKey}')"
              class="truncate rounded-md border px-1.5 py-0.5 text-[10px] font-semibold ${pillCls}"
              title="${ev.timeStr} - ${ev.customerName} (${ev.dpStatus})">
              ${ev.timeStr} ${ev.customerName}
            </div>
          `;
        }).join("");

        const moreHtml = dayEvents.length > 3
          ? `<div class="text-[10px] font-bold text-stone-500">+${dayEvents.length - 3} lainnya</div>`
          : "";

        cellsHtml += `
          <div onclick="selectDate('${dateKey}')"
            class="min-h-[104px] cursor-pointer border-b border-r border-stone-200 p-1.5 transition ${
              isSelected ? "bg-blush-50/70 ring-2 ring-inset ring-blush-500" : "bg-card hover:bg-stone-50"
            }">
            <div class="mb-1 flex items-center justify-between">
              <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold ${
                isToday ? "bg-ink text-card" : isSelected ? "bg-blush-600 text-white" : "text-ink-soft"
              }">${dayNum}</span>
              ${dayEvents.length ? `<span class="text-[10px] font-bold text-stone-400">${dayEvents.length}</span>` : ""}
            </div>
            <div class="space-y-1">${pillsHtml}${moreHtml}</div>
          </div>
        `;
      }

      document.getElementById("calendarGrid").innerHTML = cellsHtml;
    }

    function renderDailyAgenda(state) {
      document.getElementById("selectedDateHeading").textContent = formatDateIndo(selectedDateStr);
      const dayOrders = state.orders
        .map(o => ({ ...o, ...normalizeScheduleDate(o.schedule) }))
        .filter(o => o.dateKey === selectedDateStr)
        .sort((a, b) => a.timeStr.localeCompare(b.timeStr));

      document.getElementById("selectedDateCountBadge").textContent = `${dayOrders.length} Order`;
      const listEl = document.getElementById("dailyAgendaList");

      if (!dayOrders.length) {
        listEl.innerHTML = `<div class="rounded-xl border border-dashed border-stone-200 p-5 text-center text-xs text-stone-500">Tidak ada jadwal pengambilan atau pengiriman pada tanggal ini.</div>`;
        return;
      }

      listEl.innerHTML = dayOrders.map(o => {
        const isCancelled = o.dpStatus === "Dibatalkan";
        const badgeCls = getOrderStatusBadgeClass(o.dpStatus);

        return `
          <div class="rounded-xl border border-stone-200 p-3.5 text-xs">
            <div class="flex items-start justify-between gap-2">
              <div>
                <span class="font-mono text-[11px] font-bold text-blush-700">${o.timeStr} WIB</span>
                <div class="text-sm font-bold text-ink">${o.customerName}</div>
                <div class="text-[11px] text-stone-500">${o.orderCode} • ${o.fulfillment}</div>
              </div>
              <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${badgeCls}">${o.dpStatus}</span>
            </div>

            <div class="mt-2.5 space-y-1.5 border-t border-stone-100 pt-2">
              ${o.items.map(it => `
                <div>
                  <span class="mr-1 rounded px-1.5 py-0.5 text-[10px] font-bold ${it.mode === 'CUSTOM' ? 'bg-blush-100 text-blush-700' : 'bg-stone-100 text-stone-700'}">
                    ${it.mode === 'CUSTOM' ? 'CUSTOM' : 'PRODUK JADI'}
                  </span>
                  <span class="font-semibold text-ink">${it.name} (x${it.qty})</span>
                  <div class="mt-0.5 text-[11px] text-stone-500">${it.detailsText}</div>
                </div>
              `).join("")}
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 pt-2.5">
              <div>
                <span class="text-stone-500">Total:</span> <strong>${formatRp(o.totalAmount)}</strong>
                ${o.remainingAmount > 0 ? `<span class="ml-1.5 text-blush-700">(Sisa ${formatRp(o.remainingAmount)})</span>` : ""}
              </div>
              <div class="flex flex-wrap gap-1.5">
                ${o.proofUrl ? `<button type="button" onclick="openPaymentProofModal('${escapeHtml(o.orderCode)}', 'initOverview')" class="rounded-lg border border-blush-200 bg-blush-50/70 px-2.5 py-1 text-[11px] font-semibold text-blush-700 hover:border-blush-400 hover:bg-blush-100">Lihat Bukti</button>` : ""}
                ${!isCancelled && o.dpStatus.includes("Menunggu") ? `<button onclick="quickVerify('${o.orderCode}')" class="rounded-lg bg-sage-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-sage-700">Verifikasi DP</button>` : ""}
                ${!isCancelled && o.dpStatus === "DP Terverifikasi" ? `<button onclick="quickSettle('${o.orderCode}')" class="rounded-lg bg-blush-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-blush-700">Tandai Selesai</button>` : ""}
                ${!isCancelled ? `<button type="button" onclick="cancelOrderAction('${escapeHtml(o.orderCode)}', 'initOverview')" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100">Batalkan</button>` : ""}
              </div>
            </div>
          </div>
        `;
      }).join("");
    }

    function renderSalesBreakdown(state) {
      let customCount = 0, customSum = 0, readyCount = 0, readySum = 0;
      for (const ord of state.orders) {
        if (ord.dpStatus === "Dibatalkan") continue;
        for (const it of ord.items) {
          if (it.mode === "CUSTOM") { customCount++; customSum += it.subtotal; }
          else { readyCount++; readySum += it.subtotal; }
        }
      }
      const totalSum = customSum + readySum || 1;
      const customPct = Math.round((customSum / totalSum) * 100);
      const readyPct = 100 - customPct;

      document.getElementById("salesBreakdownBox").innerHTML = `
        <div>
          <div class="mb-1 flex justify-between font-semibold">
            <span>Pesanan Custom (${customCount} item)</span>
            <span class="text-blush-700">${formatRp(customSum)} (${customPct}%)</span>
          </div>
          <div class="h-2.5 w-full overflow-hidden rounded-full bg-stone-100">
            <div class="h-full rounded-full bg-blush-600" style="width:${customPct}%"></div>
          </div>
        </div>
        <div>
          <div class="mb-1 flex justify-between font-semibold">
            <span>Produk Jadi (${readyCount} item)</span>
            <span class="text-ink-soft">${formatRp(readySum)} (${readyPct}%)</span>
          </div>
          <div class="h-2.5 w-full overflow-hidden rounded-full bg-stone-100">
            <div class="h-full rounded-full bg-ink-soft" style="width:${readyPct}%"></div>
          </div>
        </div>
      `;
    }

    function selectDate(dateKey) {
      selectedDateStr = dateKey;
      const state = loadStore();
      renderCalendar(state);
      renderDailyAgenda(state);
    }

    function changeMonth(delta) {
      viewMonth += delta;
      if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
      if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
      const state = loadStore();
      renderCalendar(state);
    }

    function jumpToday() {
      const now = new Date();
      viewYear = now.getFullYear();
      viewMonth = now.getMonth();
      selectedDateStr = `${viewYear}-${String(viewMonth + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`;
      initOverview();
    }

    function quickVerify(code) {
      const state = loadStore();
      const ord = state.orders.find(o => o.orderCode === code);
      if (ord) {
        ord.dpStatus = ord.remainingAmount === 0 ? "Lunas" : "DP Terverifikasi";
        saveStore(state);
        initOverview();
        showToast(`${code} masuk antrean produksi!`);
      }
    }

    function quickSettle(code) {
      const state = loadStore();
      const ord = state.orders.find(o => o.orderCode === code);
      if (ord) {
        ord.dpPaid = ord.totalAmount;
        ord.remainingAmount = 0;
        ord.dpStatus = "Lunas";
        saveStore(state);
        initOverview();
        showToast(`${code} selesai & lunas!`);
      }
    }

    initOverview();
  </script>
