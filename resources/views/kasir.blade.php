<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>MONITOR KAS KECIL BENGKEL - Shop & Drive & Bima Motor</title>
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- html2pdf.js for Direct PDF Generation -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col antialiased">

  <!-- TOP HEADER / NAVBAR -->
  <header class="bg-gradient-to-r from-[#4a0814] via-[#781024] to-[#4a0814] text-white shadow-xl sticky top-0 z-30 border-b border-[#a81c38]/40">
    <div class="max-w-[1536px] w-full mx-auto px-3 sm:px-6 lg:px-8 py-3 flex flex-wrap justify-between items-center gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-11 h-11 rounded-2xl bg-amber-400 flex items-center justify-center text-[#4a0814] font-black text-xl shadow-lg shadow-amber-400/20">
          <i class="fa-solid fa-wrench"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white uppercase">
              MONITOR KAS KECIL BENGKEL
            </h1>
          </div>
          <div class="flex items-center gap-2 text-xs text-rose-200 mt-0.5">
            <span class="px-2 py-0.5 rounded-full bg-[#5d0e1c] text-amber-300 font-bold border border-red-800/70">Shop & Drive</span>
            <span class="text-rose-300/50">•</span>
            <span class="px-2 py-0.5 rounded-full bg-[#6a1122] text-emerald-300 font-bold border border-rose-800/70">Bima Motor</span>
            <span class="text-rose-300/50">•</span>
            <span id="dbStatusBadge" class="inline-flex items-center gap-1 font-semibold text-emerald-400">
              <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> Database Aktif
            </span>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 sm:gap-2.5 text-xs flex-wrap">
        <a href="monitoring-bank.html" id="btnNavMonitoringBank" class="bg-gradient-to-r from-amber-400 via-amber-500 to-amber-600 hover:from-amber-300 hover:to-amber-500 text-blue-950 px-3.5 py-1.5 rounded-xl font-black transition flex items-center gap-2 shadow-lg shadow-amber-500/25 border-2 border-amber-300 transform hover:scale-105" title="Rekening Mandiri - PT DUTARAYA BERJAYA (Khusus Owner PIN 2209)">
          <span class="w-6 h-6 rounded-lg bg-blue-950 text-amber-400 flex items-center justify-center text-xs shadow-inner">
            <i class="fa-solid fa-lock"></i>
          </span>
          <div class="flex flex-col text-left leading-tight">
            <span class="text-xs font-black tracking-tight">Rekening Mandiri</span>
            <span class="text-[9.5px] font-extrabold text-blue-950/90 tracking-tight">PT DUTARAYA BERJAYA</span>
          </div>
        </a>
        <div class="hidden md:flex items-center bg-white/10 backdrop-blur-md px-3.5 py-2 rounded-xl border border-white/15 text-slate-200 shadow-inner">
          <i class="fa-regular fa-calendar-check mr-2 text-amber-400"></i>
          <span id="liveClock" class="font-medium">Memuat tanggal...</span>
        </div>
        <button id="btnOpenSettingsModal" class="bg-gradient-to-r from-blue-700 to-indigo-700 hover:from-blue-600 hover:to-indigo-600 text-white px-3.5 py-2 rounded-xl font-bold transition flex items-center gap-1.5 shadow-md shadow-indigo-950/30 border border-indigo-500/30">
          <i class="fa-solid fa-gear text-amber-300"></i>
          <span>Pengaturan & Rumus</span>
        </button>
        <button id="btnOpenDbModal" class="bg-slate-800 hover:bg-slate-700 text-white px-3 py-2 rounded-xl font-bold transition flex items-center gap-1.5 shadow-sm border border-slate-700">
          <i class="fa-solid fa-database text-emerald-400"></i>
          <span class="hidden sm:inline">Database</span>
        </button>
        <button id="btnDownloadTemplate" class="bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white px-3 py-2 rounded-xl font-medium border border-slate-700 transition flex items-center gap-1.5 shadow-sm">
          <i class="fa-solid fa-file-csv text-blue-400"></i>
          <span class="hidden sm:inline">Template</span> CSV
        </button>
        <button id="btnExportAllExcel" class="bg-emerald-600 hover:bg-emerald-500 text-white px-3.5 py-2 rounded-xl font-bold transition flex items-center gap-1.5 shadow-md shadow-emerald-700/20">
          <i class="fa-solid fa-file-excel"></i>
          <span>Ekspor Excel</span>
        </button>
      </div>
    </div>
  </header>

  <!-- MAIN CONTAINER -->
  <main class="max-w-[1536px] w-full mx-auto px-3 sm:px-5 lg:px-6 py-5 flex-1 space-y-5">

    <!-- TOP SUMMARY STATS METRICS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
      <!-- Card 1: Total Pemasukan -->
      <div class="group relative overflow-hidden bg-white rounded-2xl p-4 border border-blue-100 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
        <div class="absolute top-0 right-0 w-24 h-24 bg-blue-500/5 rounded-bl-full pointer-events-none group-hover:scale-110 transition-transform"></div>
        <div class="flex justify-between items-center text-slate-500 mb-1.5">
          <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Total Pemasukan</span>
          <span class="w-8 h-8 rounded-xl bg-blue-50 group-hover:bg-blue-600 text-blue-600 group-hover:text-white flex items-center justify-center text-sm transition-colors shadow-sm">
            <i class="fa-solid fa-money-bill-wave"></i>
          </span>
        </div>
        <div class="text-2xl font-black text-slate-900 tracking-tight" id="cardTotalPemasukan">Rp 0</div>
        <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> S&D + Bima Motor + Pemasukan Lain
        </div>
      </div>

      <!-- Card 2: Penjualan Shop & Drive -->
      <div class="group relative overflow-hidden bg-white rounded-2xl p-4 border border-amber-100 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
        <div class="absolute top-0 right-0 w-24 h-24 bg-amber-500/5 rounded-bl-full pointer-events-none group-hover:scale-110 transition-transform"></div>
        <div class="flex justify-between items-center text-slate-500 mb-1.5">
          <span class="text-xs font-bold uppercase tracking-wider text-amber-700">Shop & Drive</span>
          <span class="w-8 h-8 rounded-xl bg-amber-50 group-hover:bg-amber-500 text-amber-600 group-hover:text-white flex items-center justify-center text-sm transition-colors shadow-sm">
            <i class="fa-solid fa-car"></i>
          </span>
        </div>
        <div class="text-2xl font-black text-amber-700 tracking-tight" id="cardPenjualanShopDrive">Rp 0</div>
        <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Penjualan unit & servis
        </div>
      </div>

      <!-- Card 3: Penjualan Bima Motor -->
      <div class="group relative overflow-hidden bg-white rounded-2xl p-4 border border-indigo-100 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
        <div class="absolute top-0 right-0 w-24 h-24 bg-indigo-500/5 rounded-bl-full pointer-events-none group-hover:scale-110 transition-transform"></div>
        <div class="flex justify-between items-center text-slate-500 mb-1.5">
          <span class="text-xs font-bold uppercase tracking-wider text-indigo-700">Bima Motor</span>
          <span class="w-8 h-8 rounded-xl bg-indigo-50 group-hover:bg-indigo-600 text-indigo-600 group-hover:text-white flex items-center justify-center text-sm transition-colors shadow-sm">
            <i class="fa-solid fa-motorcycle"></i>
          </span>
        </div>
        <div class="text-2xl font-black text-indigo-700 tracking-tight" id="cardPenjualanBimaMotor">Rp 0</div>
        <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span> Penjualan unit & part BM
        </div>
      </div>

      <!-- Card 4: Total Pengeluaran Kas -->
      <div class="group relative overflow-hidden bg-white rounded-2xl p-4 border border-rose-100 shadow-sm hover:shadow-lg transition-all duration-300 hover:-translate-y-0.5">
        <div class="absolute top-0 right-0 w-24 h-24 bg-rose-500/5 rounded-bl-full pointer-events-none group-hover:scale-110 transition-transform"></div>
        <div class="flex justify-between items-center text-slate-500 mb-1.5">
          <span class="text-xs font-bold uppercase tracking-wider text-rose-700">Total Pengeluaran</span>
          <span class="w-8 h-8 rounded-xl bg-rose-50 group-hover:bg-rose-600 text-rose-600 group-hover:text-white flex items-center justify-center text-sm transition-colors shadow-sm">
            <i class="fa-solid fa-arrow-trend-down"></i>
          </span>
        </div>
        <div class="text-2xl font-black text-rose-600 tracking-tight" id="cardTotalPengeluaran">Rp 0</div>
        <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Bank, EDC, Trade In, Ops
        </div>
      </div>

      <!-- Card 5: Sisa Kas Kecil (Highlight) -->
      <div class="group relative overflow-hidden bg-gradient-to-br from-emerald-600 via-teal-700 to-emerald-900 text-white rounded-2xl p-4 shadow-md hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5 sm:col-span-2 lg:col-span-1 border border-emerald-500/30">
        <div class="flex justify-between items-center text-emerald-100 mb-1.5">
          <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">Sisa Kas Fisik</span>
          <span class="w-8 h-8 rounded-xl bg-white/20 text-white flex items-center justify-center text-sm shadow-inner">
            <i class="fa-solid fa-vault"></i>
          </span>
        </div>
        <div class="text-2xl font-black tracking-tight drop-shadow-sm" id="cardSisaKasKecil">Rp 0</div>
        <div class="text-[11px] text-emerald-100 mt-1 flex items-center gap-1 font-medium">
          <i class="fa-solid fa-circle-check text-amber-300 text-[10px]"></i> Sisa di laci kasir
        </div>
      </div>
    </div>

    <!-- MAIN INTERACTIVE WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

      <!-- LEFT COLUMN: INPUT FORM (7 COLS) -->
      <div class="lg:col-span-7 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5">
          
          <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
              <span class="p-2.5 bg-blue-100 text-blue-800 rounded-xl text-lg shadow-sm"><i class="fa-solid fa-cash-register"></i></span>
              <div>
                <h3 class="font-black text-lg text-slate-800">Form Input Kas Harian</h3>
                <p class="text-xs text-slate-500">Pemasukan, potongan non-tunai & pengeluaran kas operasional</p>
              </div>
            </div>
            <button type="button" id="btnResetForm" class="text-xs text-slate-500 hover:text-rose-600 font-semibold px-2.5 py-1.5 rounded-lg border border-slate-200 hover:border-rose-300 hover:bg-rose-50 transition flex items-center gap-1.5">
              <i class="fa-solid fa-rotate-left"></i> Reset Form
            </button>
          </div>

          <form id="cashForm" class="space-y-6" onsubmit="event.preventDefault();">
            
            <!-- HEADER INFO: Tanggal Terintegrasi, Shift, Kasir, Saldo Awal -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 bg-slate-50/80 p-3.5 rounded-xl border border-slate-200">
              <!-- Kolom 1: Tanggal Terintegrasi -->
              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="text-xs font-bold text-slate-700 uppercase flex items-center gap-1.5">
                    <i class="fa-regular fa-calendar text-blue-600"></i>
                    <span>Tanggal</span>
                  </label>
                  <span id="badgeTanggalStatus" class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-blue-100 text-blue-800 border border-blue-200 transition">
                    Form Baru
                  </span>
                </div>
                <div class="flex items-center gap-1">
                  <button type="button" id="btnPrevDay" class="p-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 transition shadow-xs flex-shrink-0" title="Hari Sebelumnya (H-1)">
                    <i class="fa-solid fa-chevron-left text-xs"></i>
                  </button>
                  <input type="date" id="inputTanggal" class="flex-1 min-w-0 bg-white border border-slate-300 rounded-xl px-2.5 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-blue-900 shadow-xs cursor-pointer" required>
                  <button type="button" id="btnNextDay" class="p-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 transition shadow-xs flex-shrink-0" title="Hari Berikutnya (H+1)">
                    <i class="fa-solid fa-chevron-right text-xs"></i>
                  </button>
                  <button type="button" id="btnSetToday" class="px-2 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold border border-blue-200 transition shadow-xs flex-shrink-0" title="Pilih Hari Ini">
                    Hari Ini
                  </button>
                </div>
                <div class="text-[11px] font-bold text-blue-700 mt-1 flex items-center gap-1.5 truncate bg-blue-50/60 px-2 py-0.5 rounded-lg border border-blue-100/80">
                  <i class="fa-solid fa-calendar-check text-blue-500 text-[10px]"></i>
                  <span id="labelTanggalIndo" class="truncate">Memuat tanggal...</span>
                </div>
              </div>

              <!-- Kolom 2: Kasir / Shift -->
              <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1 flex items-center justify-between">
                  <span class="flex items-center gap-1.5">
                    <i class="fa-solid fa-user-tie text-slate-600"></i>
                    <span>Kasir / Shift</span>
                  </span>
                  <span class="text-[10px] text-blue-600 font-semibold lowercase">pilihan kasir</span>
                </label>
                <div class="relative">
                  <select id="inputKasir" class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none font-bold text-slate-800 cursor-pointer appearance-none pr-8 shadow-xs">
                    <option value="">-- Pilih Kasir --</option>
                    <option value="Adis Setiawan">1. Adis Setiawan</option>
                    <option value="Satria jaka Surya">2. Satria jaka Surya</option>
                    <option value="__custom__">+ Kasir Lainnya...</option>
                  </select>
                  <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-500">
                    <i class="fa-solid fa-chevron-down text-xs"></i>
                  </div>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1 px-1">
                  <i class="fa-solid fa-clock text-[10px] text-slate-400"></i>
                  <span id="labelShiftInfo">Pilih penanggung jawab shift kasir</span>
                </div>
              </div>

              <!-- Kolom 3: Saldo Awal (Modal Kasir) dengan Tarik Saldo Kemarin -->
              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="text-xs font-bold text-slate-700 uppercase flex items-center gap-1.5">
                    <i class="fa-solid fa-vault text-amber-600"></i>
                    <span>Saldo Awal (Modal)</span>
                  </label>
                  <button type="button" id="btnTarikSaldoKemarin" class="text-[10px] text-blue-700 hover:text-blue-900 font-bold bg-blue-50 hover:bg-blue-100 px-2 py-0.5 rounded-md border border-blue-200 transition flex items-center gap-1" title="Tarik sisa kas dari tanggal kemarin (H-1)">
                    <i class="fa-solid fa-arrow-turn-down text-[9px] text-blue-600"></i>
                    <span>Tarik Kas H-1</span>
                  </button>
                </div>
                <div class="relative">
                  <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                  <input type="text" id="inputSaldoAwal" value="0" placeholder="0" class="number-input w-full bg-white border border-slate-300 rounded-xl pl-9 pr-3 py-2 text-sm font-bold text-slate-800 focus:ring-2 focus:ring-blue-500 outline-none shadow-xs">
                </div>
                <div class="text-[10.5px] text-slate-500 mt-1 flex flex-wrap items-center gap-1 px-1" id="infoSaldoKemarinWrapper">
                  <i class="fa-solid fa-info-circle text-[10px] text-slate-400"></i>
                  <span id="infoSaldoKemarin">Modal awal laci / sisa kas shift sebelumnya</span>
                </div>
              </div>
            </div>

            <!-- BAGIAN 1: PEMASUKAN (INCOME) -->
            <div class="bg-gradient-to-br from-blue-50/80 to-indigo-50/50 p-4 sm:p-5 rounded-2xl border border-blue-200 space-y-4 shadow-sm">
              <div class="flex items-center justify-between border-b border-blue-200/80 pb-2.5">
                <div class="flex items-center gap-2">
                  <span class="p-1.5 bg-blue-600 text-white rounded-lg text-xs"><i class="fa-solid fa-arrow-trend-up"></i></span>
                  <span class="text-sm font-extrabold text-blue-950 uppercase tracking-wide">
                    BAGIAN I: PEMASUKAN BENGKEL
                  </span>
                </div>
                <span class="text-xs font-black px-2.5 py-1 rounded-lg bg-blue-600 text-white shadow-sm" id="badgeSubtotalPemasukan">
                  Total Pemasukan: Rp 0
                </span>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- 1. Penjualan Shop & Drive -->
                <div class="bg-white p-3.5 rounded-xl border border-blue-200 shadow-sm space-y-1.5">
                  <label class="block text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-car text-amber-500"></i> Penjualan Shop & Drive</span>
                    <span class="text-[10px] bg-amber-100 text-amber-900 px-1.5 py-0.5 rounded font-bold">Shop & Drive</span>
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                    <input type="text" id="inputPenjualanShopDrive" value="0" placeholder="0" class="number-input w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-2 text-sm font-bold text-blue-900 focus:bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                  </div>
                  <p class="text-[11px] text-slate-500">Total transaksi penjualan & servis Shop & Drive</p>
                </div>

                <!-- 2. Penjualan Bima Motor -->
                <div class="bg-white p-3.5 rounded-xl border border-indigo-200 shadow-sm space-y-1.5">
                  <label class="block text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-motorcycle text-indigo-600"></i> Penjualan Bima Motor</span>
                    <span class="text-[10px] bg-indigo-100 text-indigo-900 px-1.5 py-0.5 rounded font-bold">Bima Motor</span>
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                    <input type="text" id="inputPenjualanBimaMotor" value="0" placeholder="0" class="number-input w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-2 text-sm font-bold text-indigo-900 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                  </div>
                  <p class="text-[11px] text-slate-500">Total transaksi penjualan & servis Bima Motor</p>
                </div>

                <!-- 3. Sumber Pemasukan Lain -->
                <div class="bg-white p-3.5 rounded-xl border border-emerald-200 shadow-sm space-y-1.5">
                  <label class="block text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-hand-holding-dollar text-emerald-600"></i> Sumber Pemasukan Lain</span>
                    <span class="text-[10px] bg-emerald-100 text-emerald-900 px-1.5 py-0.5 rounded font-bold">Pemasukan Lain</span>
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                    <input type="text" id="inputPemasukanLain" value="0" placeholder="0" class="number-input w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-2 text-sm font-bold text-emerald-900 focus:bg-white focus:ring-2 focus:ring-emerald-500 outline-none">
                  </div>
                  <div class="pt-1">
                    <input type="text" id="inputKeteranganPemasukanLain" placeholder="Keterangan: scrap, derek, titipan, dll (opsional)..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1 text-[11px] text-slate-700 focus:bg-white focus:ring-1 focus:ring-emerald-500 outline-none">
                  </div>
                </div>
              </div>
            </div>

            <!-- BAGIAN 2: PENGELUARAN KAS (EXPENSES & NON-CASH DEDUCTIONS) -->
            <div class="bg-gradient-to-br from-rose-50/80 to-amber-50/40 p-4 sm:p-5 rounded-2xl border border-rose-200 space-y-4 shadow-sm">
              <div class="flex items-center justify-between border-b border-rose-200/80 pb-2.5">
                <div class="flex items-center gap-2">
                  <span class="p-1.5 bg-rose-600 text-white rounded-lg text-xs"><i class="fa-solid fa-arrow-trend-down"></i></span>
                  <span class="text-sm font-extrabold text-rose-950 uppercase tracking-wide">
                    BAGIAN II: PENGELUARAN KAS
                  </span>
                </div>
                <span class="text-xs font-black px-2.5 py-1 rounded-lg bg-rose-600 text-white shadow-sm" id="badgeSubtotalPengeluaran">
                  Total Pengeluaran: Rp 0
                </span>
              </div>

              <!-- 4 Komponen Pengeluaran -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <!-- 1. Transfer Mandiri -->
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm space-y-1">
                  <label class="block text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span>1. Transfer Bank Mandiri</span>
                    <span class="text-[10px] bg-blue-100 text-blue-800 px-1.5 py-0.5 rounded font-bold">Rek Bank</span>
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                    <input type="text" id="inputTransferMandiri" value="0" placeholder="0" class="number-input w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-1.5 text-sm font-bold text-indigo-800 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                  </div>
                  <p class="text-[10px] text-slate-500">Uang masuk via rekening Mandiri</p>
                </div>

                <!-- 2. Mesin Card / EDC -->
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm space-y-1">
                  <label class="block text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span>2. Card / EDC</span>
                    <span class="text-[10px] bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded font-bold">Mesin EDC</span>
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                    <input type="text" id="inputCardEdc" value="0" placeholder="0" class="number-input w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-1.5 text-sm font-bold text-amber-800 focus:bg-white focus:ring-2 focus:ring-amber-500 outline-none">
                  </div>
                  <p class="text-[10px] text-slate-500">Debit / Kartu Kredit EDC</p>
                </div>

                <!-- 3. Penghematan / Trade in -->
                <div class="bg-white p-3 rounded-xl border border-slate-200 shadow-sm space-y-1">
                  <label class="block text-xs font-bold text-slate-800 flex items-center justify-between">
                    <span>3. Penghematan/Trade in</span>
                    <span class="text-[10px] bg-purple-100 text-purple-800 px-1.5 py-0.5 rounded font-bold">Trade In</span>
                  </label>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                    <input type="text" id="inputPenghematanTradeIn" value="0" placeholder="0" class="number-input w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-1.5 text-sm font-bold text-purple-800 focus:bg-white focus:ring-2 focus:ring-purple-500 outline-none">
                  </div>
                  <p class="text-[10px] text-slate-500">Tukar tambah aki/ban/diskon</p>
                </div>
              </div>

              <!-- 4. Pengeluaran Biaya Operasional (Rincian Dinamis) -->
              <div class="bg-white p-4 rounded-xl border border-rose-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                  <div>
                    <label class="block text-xs font-bold text-rose-950 uppercase tracking-wider flex items-center gap-1.5">
                      <i class="fa-solid fa-receipt text-rose-600"></i> 4. Pengeluaran Biaya Operasional Bengkel
                    </label>
                    <p class="text-[11px] text-slate-500">Rincian bon kas kecil: konsumsi, bensin, sparepart darurat, dll.</p>
                  </div>
                  <span class="text-xs font-black text-rose-700 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200" id="badgeTotalBiayaOperasional">
                    Rp 0
                  </span>
                </div>

                <!-- Dynamic Item List -->
                <div id="expenseList" class="space-y-2 max-h-56 overflow-y-auto pr-1">
                  <!-- Injected via JavaScript -->
                </div>

                <!-- Add Row Button -->
                <button type="button" id="btnAddExpense" class="w-full py-2 bg-slate-50 hover:bg-rose-50 text-rose-700 text-xs font-bold rounded-xl border border-dashed border-rose-300 transition flex items-center justify-center gap-2 shadow-sm">
                  <i class="fa-solid fa-circle-plus"></i> Tambah Item Pengeluaran Operasional
                </button>
              </div>

            </div>

            <!-- OPNAME FISIK LACI KASIR & VALIDASI SELISIH -->
            <div class="bg-slate-100/90 p-4 sm:p-5 rounded-2xl border border-slate-300/80 space-y-3.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-extrabold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                  <i class="fa-solid fa-magnifying-glass-dollar text-indigo-600"></i> Uji Petik Kasir (Kas Fisik Riil di Laci)
                </span>
                <span id="diffBadge" class="text-xs font-bold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 shadow-sm">
                  <i class="fa-solid fa-check mr-1"></i> Status: Sesuai (Pas)
                </span>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <div class="flex justify-between items-center mb-1">
                    <label class="text-xs font-bold text-slate-700">Jumlah Uang Fisik di Laci</label>
                    <button type="button" id="btnToggleDenom" class="text-[11px] text-blue-700 hover:text-blue-900 font-bold flex items-center gap-1">
                      <i class="fa-solid fa-calculator text-[10px]"></i> Hitung Pecahan Uang
                    </button>
                  </div>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs font-bold text-slate-400">Rp</span>
                    <input type="text" id="inputFisikRiil" value="0" placeholder="0" class="number-input w-full bg-white border border-slate-300 rounded-xl pl-9 pr-3 py-2 text-sm font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500 outline-none">
                  </div>
                </div>

                <div>
                  <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Catatan Serah Terima</label>
                  <input type="text" id="inputCatatan" placeholder="Catatan shift / serah terima..." class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 outline-none text-slate-800">
                </div>
              </div>
            </div>

            <!-- ACTION BUTTONS (WITH DIRECT PDF DOWNLOAD) -->
            <div class="flex flex-wrap gap-3 pt-2">
              <button type="button" id="btnSaveRecord" class="flex-1 min-w-[160px] bg-blue-950 hover:bg-blue-900 text-white font-extrabold py-3 px-4 rounded-xl shadow-md transition flex items-center justify-center gap-2 text-sm">
                <i class="fa-solid fa-floppy-disk text-amber-400"></i> Simpan ke Database
              </button>
              <button type="button" id="btnDownloadPdf" class="bg-rose-700 hover:bg-rose-800 text-white font-extrabold py-3 px-4 rounded-xl shadow transition flex items-center justify-center gap-2 text-sm">
                <i class="fa-solid fa-file-pdf text-rose-200"></i> Unduh PDF
              </button>
              <button type="button" id="btnPrintReceipt" class="bg-slate-800 hover:bg-slate-700 text-white font-bold py-3 px-4 rounded-xl shadow transition flex items-center justify-center gap-2 text-sm">
                <i class="fa-solid fa-print"></i> Cetak Lembar Kas
              </button>
            </div>

          </form>
        </div>
      </div>

      <!-- RIGHT COLUMN: KALENDER HARIAN, LIVE AUDIT & CASH COUNTER (5 COLS) -->
      <div class="lg:col-span-5 space-y-6">

        <!-- KALENDER HARIAN KAS BENGKEL WIDGET -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
              <span class="p-1.5 bg-indigo-100 text-indigo-700 rounded-lg text-sm"><i class="fa-solid fa-calendar-days"></i></span>
              <h3 class="font-bold text-base text-slate-800">Kalender Harian Kas</h3>
            </div>
            <button type="button" id="btnCalendarToday" class="text-xs bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold px-2.5 py-1 rounded-lg transition">
              Hari Ini
            </button>
          </div>

          <!-- Month & Year Navigation -->
          <div class="flex items-center justify-between px-1">
            <button type="button" id="btnPrevMonth" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-600 transition" title="Bulan Sebelumnya">
              <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>
            <h4 id="calendarMonthYear" class="font-extrabold text-sm text-slate-800">
              September 2026
            </h4>
            <button type="button" id="btnNextMonth" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-600 transition" title="Bulan Berikutnya">
              <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
          </div>

          <!-- Calendar Days Grid -->
          <div class="space-y-1">
            <!-- Day of week labels -->
            <div class="grid grid-cols-7 text-center text-[11px] font-bold text-slate-400 py-1 border-b border-slate-100">
              <span class="text-rose-500">Min</span>
              <span>Sen</span>
              <span>Sel</span>
              <span>Rab</span>
              <span>Kam</span>
              <span>Jum</span>
              <span class="text-blue-600">Sab</span>
            </div>
            <!-- Date Cells Grid -->
            <div id="calendarGrid" class="grid grid-cols-7 gap-1 text-center text-xs">
              <!-- Dynamically populated -->
            </div>
          </div>

          <!-- Calendar Legend & Selected Date Info -->
          <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between text-[11px] text-slate-500 gap-2">
            <div class="flex items-center gap-3">
              <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Ada Rekap Kas</span>
              <span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-blue-600"></span> Terpilih</span>
            </div>
            <div id="calendarSelectedInfo" class="font-bold text-slate-700 text-right truncate">
              Klik tanggal untuk melihat / input kas
            </div>
          </div>
        </div>
        
        <!-- Live Audit Breakdown Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-bold text-base text-slate-800 flex items-center gap-2">
              <i class="fa-solid fa-list-check text-blue-600"></i> Rincian Perhitungan Kas
            </h3>
            <span class="text-xs bg-blue-50 text-blue-700 font-extrabold px-2 py-0.5 rounded">Live Audit</span>
          </div>

          <!-- Calculation Steps -->
          <div class="space-y-2 text-sm">
            
            <!-- Saldo Awal -->
            <div class="flex justify-between items-center py-1.5 px-3 rounded-xl bg-slate-50 border border-slate-100">
              <span class="text-slate-600 flex items-center gap-1.5"><i class="fa-solid fa-plus text-xs text-slate-400"></i> Saldo Awal / Modal Kasir</span>
              <span class="font-bold text-slate-800" id="calcSaldoAwal">Rp 0</span>
            </div>

            <!-- TOTAL PEMASUKAN -->
            <div class="p-2.5 rounded-xl bg-blue-50/70 border border-blue-200 text-blue-950 space-y-1.5">
              <div class="flex justify-between items-center font-bold">
                <span class="flex items-center gap-1.5"><i class="fa-solid fa-plus text-xs text-blue-600"></i> Total Pemasukan</span>
                <span class="text-blue-900 font-extrabold" id="calcTotalPemasukan">Rp 0</span>
              </div>
              <div class="pl-4 space-y-0.5 text-xs text-blue-800/80">
                <div class="flex justify-between">
                  <span>• Penjualan Shop & Drive:</span>
                  <span class="font-semibold text-blue-950" id="calcShopDrive">Rp 0</span>
                </div>
                <div class="flex justify-between">
                  <span>• Penjualan Bima Motor:</span>
                  <span class="font-semibold text-blue-950" id="calcBimaMotor">Rp 0</span>
                </div>
                <div class="flex justify-between">
                  <span>• Pemasukan Lain-lain:</span>
                  <span class="font-semibold text-emerald-800" id="calcPemasukanLain">Rp 0</span>
                </div>
              </div>
            </div>

            <!-- TOTAL PENGELUARAN KAS -->
            <div class="p-2.5 rounded-xl bg-rose-50/70 border border-rose-200 text-rose-950 space-y-1.5">
              <div class="flex justify-between items-center font-bold">
                <span class="flex items-center gap-1.5"><i class="fa-solid fa-minus text-xs text-rose-600"></i> Total Pengeluaran Kas</span>
                <span class="text-rose-900 font-extrabold" id="calcTotalPengeluaran">(Rp 0)</span>
              </div>
              <div class="pl-4 space-y-0.5 text-xs text-rose-800/80">
                <div class="flex justify-between">
                  <span>• Transfer Bank Mandiri:</span>
                  <span class="font-semibold text-rose-950" id="calcMinusMandiri">(Rp 0)</span>
                </div>
                <div class="flex justify-between">
                  <span>• Card / EDC:</span>
                  <span class="font-semibold text-rose-950" id="calcMinusEdc">(Rp 0)</span>
                </div>
                <div class="flex justify-between">
                  <span>• Penghematan / Trade in:</span>
                  <span class="font-semibold text-rose-950" id="calcMinusTradeIn">(Rp 0)</span>
                </div>
                <div class="flex justify-between">
                  <span>• Pengeluaran Biaya Ops:</span>
                  <span class="font-semibold text-rose-950" id="calcMinusBiayaOps">(Rp 0)</span>
                </div>
              </div>
            </div>

            <!-- RESULT ROW: SISA UANG TUNAI DI KAS KECIL -->
            <div class="p-4 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 border-2 border-emerald-500 text-emerald-950 flex justify-between items-center mt-3 shadow-sm">
              <div>
                <div class="text-xs font-black uppercase tracking-wider text-emerald-800">Sisa Uang Kas Kecil (Fisik)</div>
                <div class="text-[11px] text-emerald-700">Wajib ada di laci bengkel</div>
              </div>
              <div class="text-2xl font-black text-emerald-900" id="calcSisaKasHasil">Rp 0</div>
            </div>

            <!-- Opname Check -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex justify-between items-center text-xs">
              <div>
                <span class="text-slate-600">Fisik di Laci: <strong id="calcFisikDisplay" class="text-slate-900">Rp 0</strong></span>
              </div>
              <div id="calcSelisihDisplay" class="font-bold text-slate-800">
                Selisih: Rp 0 (Pas)
              </div>
            </div>

          </div>
        </div>

        <!-- CASH DENOMINATION CALCULATOR (Pecahan Uang Kertas & Logam) -->
        <div id="denomCard" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-bold text-sm text-slate-800 flex items-center gap-2">
              <i class="fa-solid fa-coins text-amber-500"></i> Hitung Pecahan Uang Fisik Kasir
            </h3>
            <button type="button" id="btnResetDenom" class="text-[11px] text-slate-400 hover:text-rose-600 font-semibold">
              Reset Hitungan
            </button>
          </div>

          <div class="grid grid-cols-2 gap-2.5 text-xs">
            <!-- 100k -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-red-700">Rp 100.000 ×</span>
              <input type="number" min="0" data-denom="100000" class="denom-input w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
            <!-- 50k -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-blue-700">Rp 50.000 ×</span>
              <input type="number" min="0" data-denom="50000" class="denom-input w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
            <!-- 20k -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-emerald-700">Rp 20.000 ×</span>
              <input type="number" min="0" data-denom="20000" class="denom-input w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
            <!-- 10k -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-purple-700">Rp 10.000 ×</span>
              <input type="number" min="0" data-denom="10000" class="denom-input w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
            <!-- 5k -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-amber-700">Rp 5.000 ×</span>
              <input type="number" min="0" data-denom="5000" class="denom-input w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
            <!-- 2k -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-slate-600">Rp 2.000 ×</span>
              <input type="number" min="0" data-denom="2000" class="denom-input w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
            <!-- 1k Kertas/Koin -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-slate-600">Rp 1.000 ×</span>
              <input type="number" min="0" data-denom="1000" class="denom-input w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
            <!-- Koin Lain (500/200/100) -->
            <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-200">
              <span class="font-bold text-slate-600">Koin/Lain (Rp)</span>
              <input type="number" min="0" step="100" id="denomKoinLain" class="w-16 bg-white border border-slate-300 rounded px-2 py-1 text-center font-bold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500" value="0">
            </div>
          </div>

          <div class="pt-2 border-t border-slate-100 flex items-center justify-between">
            <span class="text-xs font-semibold text-slate-600">Total Hitungan Fisik:</span>
            <span class="text-sm font-black text-slate-900" id="denomTotalDisplay">Rp 0</span>
          </div>

          <button type="button" id="btnApplyDenom" class="w-full py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-2 shadow-sm">
            <i class="fa-solid fa-arrow-left"></i> Salin ke "Uang Fisik Riil Laci"
          </button>
        </div>

      </div>
    </div>

    <!-- HISTORY / DATA LOG TABLE SECTION -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-3.5 sm:p-4 space-y-3">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-2.5 border-b border-slate-100">
        <div>
          <h3 class="font-black text-base sm:text-lg text-slate-800 flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-blue-600"></i> Riwayat Pencatatan Kas Bengkel
          </h3>
          <p class="text-[11px] text-slate-500">Data tersimpan di database sistem secara otomatis & permanen</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
          <button id="btnClearHistory" class="text-xs text-rose-600 hover:text-rose-700 font-semibold px-2.5 py-1.5 rounded-lg border border-rose-200 hover:bg-rose-50 transition ml-auto">
            <i class="fa-solid fa-trash-can mr-1"></i> Hapus Semua
          </button>
        </div>
      </div>

      <!-- Date Filter Bar for History Table -->
      <div class="flex flex-wrap items-center justify-between gap-2.5 bg-slate-50/90 p-2.5 rounded-xl border border-slate-200 text-xs">
        <div class="flex items-center gap-1.5 flex-wrap">
          <span class="font-bold text-slate-600 text-[11px] flex items-center gap-1 mr-1">
            <i class="fa-solid fa-calendar-days text-blue-600"></i> Filter Tanggal:
          </span>
          <button type="button" class="btn-history-date-filter px-2.5 py-1 rounded-lg font-bold bg-blue-600 text-white shadow-xs transition" data-filter="all">
            Semua Data
          </button>
          <button type="button" class="btn-history-date-filter px-2.5 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 transition" data-filter="selected_date">
            Tanggal Aktif Form
          </button>
          <button type="button" class="btn-history-date-filter px-2.5 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 transition" data-filter="this_month">
            Bulan Ini
          </button>
          <button type="button" class="btn-history-date-filter px-2.5 py-1 rounded-lg font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 transition" data-filter="today">
            Hari Ini
          </button>
        </div>

        <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
          <div class="flex items-center gap-1">
            <span class="text-[11px] text-slate-500 font-medium hidden sm:inline">Pilih Bulan:</span>
            <select id="filterHistoryMonth" class="bg-white border border-slate-300 rounded-lg px-2 py-1 text-xs font-semibold text-slate-800 outline-none focus:ring-1 focus:ring-blue-500">
              <option value="all">Semua Bulan</option>
            </select>
          </div>
          <div class="relative">
            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-xs text-slate-400"></i>
            <input type="text" id="filterSearch" placeholder="Cari kasir / catatan..." class="pl-7 pr-2.5 py-1 text-xs bg-white border border-slate-300 rounded-lg outline-none focus:ring-1 focus:ring-blue-500 w-36 sm:w-44">
          </div>
        </div>
      </div>

      <!-- TABLE CONTAINER -->
      <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-xs">
        <table id="historyTable" class="w-full text-left text-[11px] text-slate-700">
          <thead class="bg-slate-100/90 text-slate-700 uppercase font-extrabold text-[10px] tracking-tight border-b border-slate-200">
            <tr>
              <th class="py-1.5 px-1.5 sm:px-2 whitespace-nowrap">Tanggal</th>
              <th class="py-1.5 px-1.5 sm:px-2 whitespace-nowrap">Kasir</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap text-amber-800">Omset S&D</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap text-indigo-800">Omset Bima</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap text-emerald-800">Pemasukan Lain</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap text-blue-900 bg-blue-50/60 font-black">Total Masuk</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap">TF Mandiri</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap">Card / EDC</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap">Trade In</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap text-rose-700">Biaya Ops</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-right whitespace-nowrap bg-emerald-100/70 font-black text-emerald-950">Sisa Kas</th>
              <th class="py-1.5 px-1.5 sm:px-2 text-center whitespace-nowrap">
                <div class="inline-flex items-center gap-1 justify-center">
                  <span>Status</span>
                  <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full text-[9px] bg-amber-400 text-blue-950 font-black shadow-xs tracking-tight" title="Khusus Otorisasi Owner (PIN 2209)">
                    <i class="fa-solid fa-lock text-[8px]"></i> Owner
                  </span>
                </div>
              </th>
              <th class="py-1.5 px-1 sm:px-1.5 text-center whitespace-nowrap">Aksi</th>
            </tr>
          </thead>
          <tbody id="historyTableBody" class="divide-y divide-slate-100 font-medium">
            <!-- Dynamic rows will be injected here -->
          </tbody>
          <tfoot id="historyTableFoot" class="border-t-2 border-slate-300 font-bold bg-slate-100/90 text-slate-900">
            <!-- Dynamic total summary row will be injected here -->
          </tfoot>
        </table>
      </div>

      <!-- Empty state -->
      <div id="emptyHistoryNotice" class="hidden text-center py-10 text-slate-400 space-y-2">
        <i class="fa-solid fa-folder-open text-4xl text-slate-300"></i>
        <p class="text-sm font-medium">Belum ada riwayat kas yang tersimpan di database.</p>
        <p class="text-xs text-slate-400">Silakan isi formulir di atas dan klik tombol "Simpan ke Database".</p>
      </div>
    </div>

  </main>

  <!-- SETTINGS, FORMULA & DATABASE MANAGER MODAL -->
  <div id="dbModal" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full overflow-hidden border border-slate-200/80 flex flex-col max-h-[90vh] animate-in fade-in zoom-in-95 duration-200">
      
      <!-- Modal Header -->
      <div class="bg-gradient-to-r from-blue-950 via-slate-900 to-indigo-950 p-4 sm:p-5 text-white flex justify-between items-center border-b border-white/10">
        <div class="flex items-center gap-3">
          <span class="w-10 h-10 rounded-2xl bg-amber-400 text-blue-950 flex items-center justify-center text-lg font-black shadow-md shadow-amber-400/20">
            <i class="fa-solid fa-sliders"></i>
          </span>
          <div>
            <h3 class="font-extrabold text-base sm:text-lg tracking-tight">Pengaturan & Rumus Kas Bengkel</h3>
            <p class="text-xs text-blue-200">Shop & Drive & Bima Motor • Konfigurasi & Panduan Baku</p>
          </div>
        </div>
        <button type="button" id="btnCloseDbModal" class="text-slate-400 hover:text-white hover:bg-white/10 p-2 rounded-xl transition">
          <i class="fa-solid fa-xmark text-lg"></i>
        </button>
      </div>

      <!-- Navigation Tabs -->
      <div class="flex border-b border-slate-200 bg-slate-50/90 px-4 pt-2 gap-2 text-xs font-bold overflow-x-auto">
        <button type="button" id="modalTabBtnRumus" class="modal-tab-btn py-2.5 px-3.5 border-b-2 border-blue-600 text-blue-900 font-extrabold flex items-center gap-2 transition whitespace-nowrap">
          <i class="fa-solid fa-calculator text-amber-500"></i> Rumus Baku Keuangan
        </button>
        <button type="button" id="modalTabBtnPengaturan" class="modal-tab-btn py-2.5 px-3.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition whitespace-nowrap">
          <i class="fa-solid fa-gear text-indigo-500"></i> Pengaturan Operasional
        </button>
        <button type="button" id="modalTabBtnDatabase" class="modal-tab-btn py-2.5 px-3.5 border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition whitespace-nowrap">
          <i class="fa-solid fa-database text-emerald-500"></i> Database & Cadangan
        </button>
      </div>

      <!-- Modal Body (Scrollable) -->
      <div class="p-5 sm:p-6 overflow-y-auto space-y-4 text-xs">

        <!-- TAB 1: RUMUS BAKU KEUANGAN -->
        <div id="tabContentRumus" class="space-y-4">
          <div class="bg-gradient-to-r from-blue-900 via-indigo-900 to-slate-900 rounded-2xl p-4 text-white shadow-md border border-blue-800/40">
            <div class="flex items-center gap-2 text-amber-300 font-extrabold text-sm mb-2">
              <i class="fa-solid fa-scale-balanced"></i> Logika Utama Keuangan Kasir
            </div>
            <p class="text-slate-200 leading-relaxed text-xs">
              Sistem menghitung secara otomatis seluruh pergerakan kas kecil harian menggunakan 4 pilar rumus baku di bawah ini:
            </p>
          </div>

          <!-- Rumus Cards Grid -->
          <div class="space-y-3">
            <!-- 1. Pemasukan -->
            <div class="bg-blue-50/80 border border-blue-200 rounded-2xl p-3.5 space-y-1.5">
              <div class="flex items-center justify-between">
                <span class="font-extrabold text-blue-900 flex items-center gap-2">
                  <span class="w-5 h-5 rounded-full bg-blue-600 text-white flex items-center justify-center text-[10px]">1</span>
                  Total Pemasukan Bengkel
                </span>
                <span class="text-[10px] bg-blue-200/80 text-blue-900 font-bold px-2 py-0.5 rounded-full">Income</span>
              </div>
              <div class="font-mono font-bold text-blue-950 bg-white p-2.5 rounded-xl border border-blue-200/80 text-xs">
                Total Pemasukan = Penjualan Shop & Drive + Penjualan Bima Motor + Sumber Pemasukan Lain
              </div>
              <p class="text-[11px] text-slate-600">Gabungan seluruh omset penjualan barang & jasa Shop & Drive, Bima Motor, serta pendapatan tambahan lain.</p>
            </div>

            <!-- 2. Pengeluaran Kas -->
            <div class="bg-rose-50/80 border border-rose-200 rounded-2xl p-3.5 space-y-1.5">
              <div class="flex items-center justify-between">
                <span class="font-extrabold text-rose-900 flex items-center gap-2">
                  <span class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-[10px]">2</span>
                  Total Pengeluaran Kas / Potongan Non-Tunai
                </span>
                <span class="text-[10px] bg-rose-200/80 text-rose-900 font-bold px-2 py-0.5 rounded-full">Deduction</span>
              </div>
              <div class="font-mono font-bold text-rose-950 bg-white p-2.5 rounded-xl border border-rose-200/80 text-xs">
                Total Pengeluaran = Transfer Mandiri + Mesin EDC + Trade In + Biaya Operasional
              </div>
              <p class="text-[11px] text-slate-600">Mencakup pembayaran digital (tidak ada uang di laci), diskon tukar tambah, dan bon kas kecil operasional.</p>
            </div>

            <!-- 3. Sisa Kas Kecil -->
            <div class="bg-emerald-50/80 border border-emerald-300 rounded-2xl p-3.5 space-y-1.5">
              <div class="flex items-center justify-between">
                <span class="font-extrabold text-emerald-950 flex items-center gap-2">
                  <span class="w-5 h-5 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[10px]">3</span>
                  Sisa Uang di Kas Kecil (Target Fisik Laci)
                </span>
                <span class="text-[10px] bg-emerald-200 text-emerald-900 font-bold px-2 py-0.5 rounded-full">Balance</span>
              </div>
              <div class="font-mono font-bold text-emerald-950 bg-white p-2.5 rounded-xl border border-emerald-300 text-xs">
                Sisa Uang Kas Kecil = [Saldo Awal Modal + Total Pemasukan] - Total Pengeluaran Kas
              </div>
              <p class="text-[11px] text-slate-600">Jumlah nominal uang kertas & koin yang wajib ada secara fisik di laci kasir pada akhir shift.</p>
            </div>

            <!-- 4. Selisih Kasir -->
            <div class="bg-slate-100 border border-slate-300 rounded-2xl p-3.5 space-y-1.5">
              <div class="flex items-center justify-between">
                <span class="font-extrabold text-slate-800 flex items-center gap-2">
                  <span class="w-5 h-5 rounded-full bg-slate-700 text-white flex items-center justify-center text-[10px]">4</span>
                  Uji Petik / Validasi Selisih Kasir
                </span>
                <span class="text-[10px] bg-slate-200 text-slate-800 font-bold px-2 py-0.5 rounded-full">Audit</span>
              </div>
              <div class="font-mono font-bold text-slate-900 bg-white p-2.5 rounded-xl border border-slate-200 text-xs">
                Selisih Kasir = Uang Fisik Riil di Laci - Sisa Uang Kas Kecil
              </div>
              <div class="grid grid-cols-3 gap-2 pt-1 text-[11px] text-center">
                <div class="p-2 rounded-xl bg-emerald-100 text-emerald-800 font-bold">
                  Rp 0 = Sesuai (PAS)
                </div>
                <div class="p-2 rounded-xl bg-amber-100 text-amber-800 font-bold">
                  &gt; Rp 0 = Kas Lebih
                </div>
                <div class="p-2 rounded-xl bg-rose-100 text-rose-800 font-bold">
                  &lt; Rp 0 = Kas Kurang
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- TAB 2: PENGATURAN OPERASIONAL -->
        <div id="tabContentPengaturan" class="space-y-4 hidden">
          <div class="bg-indigo-50 border border-indigo-200 p-4 rounded-2xl">
            <h4 class="font-bold text-indigo-950 flex items-center gap-2 text-xs">
              <i class="fa-solid fa-sliders text-indigo-600"></i> Konfigurasi Default Formulir
            </h4>
            <p class="text-[11px] text-indigo-800/80 mt-0.5">
              Nilai default ini akan otomatis terisi saat form di-reset atau saat membuka tanggal baru.
            </p>
          </div>

          <div class="space-y-3">
            <div>
              <label class="block font-bold text-slate-700 mb-1">Nama Kasir / Shift Default</label>
              <div class="relative">
                <select id="settingDefaultKasir" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-indigo-500 outline-none font-semibold text-slate-800 cursor-pointer appearance-none pr-8">
                  <option value="">-- Tanpa Kasir Default (Pilih Manual) --</option>
                  <option value="Adis Setiawan">1. Adis Setiawan</option>
                  <option value="Satria jaka Surya">2. Satria jaka Surya</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-500">
                  <i class="fa-solid fa-chevron-down text-xs"></i>
                </div>
              </div>
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Saldo Awal Modal Default (Rp)</label>
              <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center font-bold text-slate-400 text-xs">Rp</span>
                <input type="text" id="settingDefaultModal" placeholder="500.000" class="number-input w-full bg-slate-50 border border-slate-300 rounded-xl pl-9 pr-3 py-2 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none">
              </div>
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Nama Header Unit Usaha</label>
              <input type="text" id="settingBengkelName" placeholder="Shop & Drive & Bima Motor" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-indigo-500 outline-none">
            </div>

            <button type="button" id="btnSaveSettings" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-md transition flex items-center justify-center gap-2">
              <i class="fa-solid fa-check"></i> Simpan Pengaturan
            </button>
          </div>
        </div>

        <!-- TAB 3: MANAJEMEN DATABASE -->
        <div id="tabContentDatabase" class="space-y-4 hidden">
          <!-- Database Stats -->
          <div class="grid grid-cols-2 gap-3">
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
              <span class="text-[11px] text-slate-500 font-semibold block">Total Transaksi Kas</span>
              <span class="text-xl font-black text-slate-800" id="dbTotalRecords">0 Record</span>
            </div>
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200">
              <span class="text-[11px] text-slate-500 font-semibold block">Engine Penyimpanan</span>
              <span class="text-xs font-bold text-emerald-700 flex items-center gap-1.5 mt-1" id="dbEngineName">
                <i class="fa-solid fa-circle-check text-emerald-500"></i> IndexedDB & LocalStorage
              </span>
            </div>
          </div>

          <!-- Backup Actions -->
          <div class="space-y-2 border-t border-slate-100 pt-3">
            <h4 class="font-bold text-slate-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
              <i class="fa-solid fa-download text-indigo-600"></i> Cadangkan Database (Backup)
            </h4>
            <p class="text-[11px] text-slate-500">Unduh seluruh rekapan kas & rincian biaya ke format file JSON atau SQL Dump.</p>
            <div class="grid grid-cols-2 gap-2 pt-1">
              <button type="button" id="btnBackupJson" class="w-full py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-900 font-bold rounded-xl border border-indigo-200 transition flex items-center justify-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-file-code text-indigo-600"></i> Cadangkan (.json)
              </button>
              <button type="button" id="btnBackupSql" class="w-full py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-900 font-bold rounded-xl border border-blue-200 transition flex items-center justify-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-database text-blue-600"></i> Cadangkan (.sql)
              </button>
            </div>
          </div>

          <!-- Restore Actions -->
          <div class="space-y-2 border-t border-slate-100 pt-3">
            <h4 class="font-bold text-slate-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
              <i class="fa-solid fa-upload text-emerald-600"></i> Pulihkan Database (Restore)
            </h4>
            <p class="text-[11px] text-slate-500">Impor file cadangan (.json) untuk memulihkan seluruh data kas.</p>
            <input type="file" id="dbFileInput" accept=".json" class="hidden">
            <button type="button" id="btnTriggerRestore" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md transition flex items-center justify-center gap-1.5">
              <i class="fa-solid fa-file-import"></i> Pilih File Cadangan (.json) untuk Dipulihkan
            </button>
          </div>
        </div>

      </div>

      <!-- Modal Footer -->
      <div class="bg-slate-50 px-5 py-3 border-t border-slate-200 flex justify-end">
        <button type="button" id="btnCloseDbModal2" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl transition text-xs">
          Tutup
        </button>
      </div>
    </div>
  </div>

  <!-- OWNER PIN VERIFICATION MODAL -->
  <div id="ownerPinModal" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full overflow-hidden border border-slate-200/80 flex flex-col animate-in fade-in zoom-in-95 duration-200">
      
      <!-- Modal Header -->
      <div class="bg-gradient-to-r from-blue-950 via-slate-900 to-indigo-950 p-4 sm:p-5 text-white flex justify-between items-center border-b border-white/10">
        <div class="flex items-center gap-3">
          <span class="w-10 h-10 rounded-2xl bg-amber-400 text-blue-950 flex items-center justify-center text-lg font-black shadow-md shadow-amber-400/20">
            <i class="fa-solid fa-user-shield"></i>
          </span>
          <div>
            <h3 id="ownerPinModalTitle" class="font-extrabold text-base tracking-tight">Akses Khusus Owner</h3>
            <p id="ownerPinModalSubtitle" class="text-[11px] text-amber-300 font-semibold">Rekening Mandiri - PT DUTARAYA BERJAYA</p>
          </div>
        </div>
        <button type="button" id="btnCloseOwnerPinModal" class="text-slate-400 hover:text-white transition p-1.5 rounded-lg hover:bg-white/10">
          <i class="fa-solid fa-xmark text-lg"></i>
        </button>
      </div>

      <!-- Modal Body -->
      <form id="ownerPinForm" class="p-5 sm:p-6 space-y-4">
        <div class="text-center space-y-1">
          <div class="w-12 h-12 mx-auto rounded-full bg-amber-50 text-amber-600 flex items-center justify-center text-xl mb-1 shadow-inner">
            <i class="fa-solid fa-lock"></i>
          </div>
          <p id="ownerPinModalDesc" class="text-xs text-slate-600 font-medium leading-relaxed">
            Halaman ini dilindungi. Masukkan PIN keamanan Owner untuk melanjutkan:
          </p>
        </div>

        <div class="space-y-1.5">
          <div class="relative">
            <input type="password" id="inputOwnerPin" maxlength="4" inputmode="numeric" autocomplete="off" placeholder="••••"
              class="w-full text-center tracking-[0.6em] text-2xl font-black bg-slate-50 border-2 border-slate-300 focus:border-amber-500 focus:bg-white rounded-2xl py-2.5 text-slate-800 outline-none transition shadow-inner">
          </div>
          <div id="ownerPinError" class="hidden text-center text-xs font-bold text-rose-600 bg-rose-50 py-1.5 px-2.5 rounded-xl border border-rose-200">
            <i class="fa-solid fa-circle-exclamation mr-1"></i> PIN Salah! Akses khusus Owner ditolak.
          </div>
        </div>

        <!-- Numeric Keypad for fast input -->
        <div class="grid grid-cols-3 gap-1.5 pt-1">
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="1">1</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="2">2</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="3">3</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="4">4</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="5">5</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="6">6</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="7">7</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="8">8</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="9">9</button>
          <button type="button" id="btnPinClear" class="py-2 text-xs font-bold text-slate-500 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition">C</button>
          <button type="button" class="pin-key-btn py-2 text-base font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition" data-val="0">0</button>
          <button type="button" id="btnPinBackspace" class="py-2 text-sm font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 active:scale-95 rounded-xl transition"><i class="fa-solid fa-delete-left"></i></button>
        </div>

        <div class="grid grid-cols-2 gap-2 pt-2">
          <button type="button" id="btnCancelOwnerPin" class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
            Batal
          </button>
          <button type="submit" id="btnSubmitOwnerPin" class="py-2.5 px-3 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-blue-950 text-xs font-black rounded-xl transition shadow-md shadow-amber-500/20 flex items-center justify-center gap-1.5">
            <i class="fa-solid fa-key"></i>
            <span>Buka Akses</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- PRINTABLE & PDF RECEIPT CONTAINER -->
  <div id="printArea" class="hidden">
    <div id="pdfExportContainer" class="p-6 bg-white text-slate-900 font-sans text-xs max-w-2xl mx-auto border border-slate-300 shadow-sm rounded-xl">
      <div class="text-center border-b-2 border-slate-900 pb-3 mb-3">
        <h2 class="text-lg font-black tracking-wider uppercase text-slate-900">MONITOR KAS KECIL BENGKEL</h2>
        <p class="text-xs font-bold uppercase text-slate-700">SHOP & DRIVE & BIMA MOTOR</p>
        <p class="text-[10px] text-slate-600" id="printTanggalHeader">Tanggal: -</p>
      </div>

      <div class="grid grid-cols-2 gap-2 mb-3 text-[11px]">
        <div>Kasir / Shift: <strong id="printKasir" class="text-slate-900">-</strong></div>
        <div class="text-right">Waktu Cetak: <strong id="printTime" class="text-slate-900">-</strong></div>
      </div>

      <table class="w-full border-collapse border border-slate-900 mb-3 text-[11px]">
        <thead>
          <tr class="bg-slate-200 text-slate-900 font-bold">
            <th class="border border-slate-900 p-1.5 text-left">Komponen Kas Bengkel</th>
            <th class="border border-slate-900 p-1.5 text-right">Jumlah (Rp)</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="border border-slate-900 p-1.5">Saldo Awal (Modal Kasir)</td>
            <td class="border border-slate-900 p-1.5 text-right font-medium" id="printSaldoAwal">0</td>
          </tr>
          <!-- Pemasukan -->
          <tr class="bg-blue-50/70 font-bold text-blue-950">
            <td class="border border-slate-900 p-1.5">1. Penjualan Shop & Drive</td>
            <td class="border border-slate-900 p-1.5 text-right" id="printShopDrive">0</td>
          </tr>
          <tr class="bg-blue-50/70 font-bold text-blue-950">
            <td class="border border-slate-900 p-1.5">2. Penjualan Bima Motor</td>
            <td class="border border-slate-900 p-1.5 text-right" id="printBimaMotor">0</td>
          </tr>
          <tr class="bg-blue-50/70 font-bold text-blue-950">
            <td class="border border-slate-900 p-1.5">3. Sumber Pemasukan Lain <span id="printKetPemasukanLain" class="text-[10px] font-normal italic"></span></td>
            <td class="border border-slate-900 p-1.5 text-right" id="printPemasukanLain">0</td>
          </tr>
          <tr class="bg-blue-100 font-black text-blue-950">
            <td class="border border-slate-900 p-1.5">TOTAL PEMASUKAN BENGKEL (1+2+3)</td>
            <td class="border border-slate-900 p-1.5 text-right" id="printTotalPemasukan">0</td>
          </tr>
          <!-- Pengeluaran Kas -->
          <tr>
            <td class="border border-slate-900 p-1.5 text-rose-700">Dikurangi Pembayaran Transfer Bank Mandiri</td>
            <td class="border border-slate-900 p-1.5 text-right text-rose-700 font-medium" id="printTransferMandiri">(0)</td>
          </tr>
          <tr>
            <td class="border border-slate-900 p-1.5 text-rose-700">Dikurangi Pembayaran Card / EDC</td>
            <td class="border border-slate-900 p-1.5 text-right text-rose-700 font-medium" id="printCardEdc">(0)</td>
          </tr>
          <tr>
            <td class="border border-slate-900 p-1.5 text-rose-700">Dikurangi Penghematan / Trade In</td>
            <td class="border border-slate-900 p-1.5 text-right text-rose-700 font-medium" id="printPenghematanTradeIn">(0)</td>
          </tr>
          <tr>
            <td class="border border-slate-900 p-1.5 text-rose-700">Dikurangi Pengeluaran Biaya Operasional</td>
            <td class="border border-slate-900 p-1.5 text-right text-rose-700 font-medium" id="printTotalBiayaOps">(0)</td>
          </tr>
          <tr class="bg-rose-50 font-bold text-rose-900">
            <td class="border border-slate-900 p-1.5">TOTAL PENGELUARAN KAS</td>
            <td class="border border-slate-900 p-1.5 text-right" id="printTotalPengeluaranKas">(0)</td>
          </tr>
          <!-- Hasil Sisa Kas Kecil -->
          <tr class="bg-slate-200 font-black text-sm text-slate-900">
            <td class="border border-slate-900 p-1.5">SISA UANG TUNAI DI KAS KECIL</td>
            <td class="border border-slate-900 p-1.5 text-right font-black" id="printSisaKas">0</td>
          </tr>
          <tr>
            <td class="border border-slate-900 p-1.5 font-semibold">Uang Fisik Riil di Laci Kasir</td>
            <td class="border border-slate-900 p-1.5 text-right font-bold text-slate-900" id="printFisikRiil">0</td>
          </tr>
          <tr>
            <td class="border border-slate-900 p-1.5 font-semibold">Status / Selisih Kasir</td>
            <td class="border border-slate-900 p-1.5 text-right font-bold" id="printSelisih">0</td>
          </tr>
        </tbody>
      </table>

      <!-- Rincian Biaya Operasional Cetak -->
      <div class="mb-4">
        <p class="font-bold text-[11px] mb-1 text-slate-900">Rincian Pengeluaran Biaya Operasional:</p>
        <div id="printExpenseDetails" class="border border-slate-900 p-2 text-[10px] space-y-1">
          <!-- Injected items -->
        </div>
      </div>

      <!-- Tanda Tangan Kasir & Kepala Bengkel -->
      <div class="grid grid-cols-2 gap-8 text-center pt-4 text-[11px] text-slate-900">
        <div>
          <p>Dibuat oleh (Kasir):</p>
          <div class="h-14"></div>
          <p class="border-t border-slate-900 inline-block px-6 font-bold" id="printSignKasir">( .................... )</p>
        </div>
        <div>
          <p>Diperiksa oleh (Kepala Bengkel):</p>
          <div class="h-14"></div>
          <p class="border-t border-slate-900 inline-block px-6 font-bold">( .................... )</p>
        </div>
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
    <div class="max-w-[1536px] w-full mx-auto px-4 flex flex-col sm:flex-row justify-between items-center gap-2">
      <div>
        &copy; 2026 <strong>Shop & Drive & Bima Motor</strong> - Monitor Kas Kecil Bengkel
      </div>
      <div class="text-[11px] text-slate-400">
        Formula: Pemasukan (S&D + Bima Motor) - Pengeluaran (Mandiri + EDC + Trade In + Biaya Ops)
      </div>
    </div>
  </footer>

  <script>
    window.LARAVEL_SQL_MODE = true;
    window.BUNDLED_KAS_DATABASE = @json($initialDatabase);
  </script>
  <script src="{{ asset('js/app.js') }}?v=20261216_laravel1"></script>
</body>
</html>