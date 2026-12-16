/**
 * MONITORING REKENING BANK MANDIRI & RESTOK BAHAN
 * Logic for Bank Mandiri Ledger, Material Restock (Pembelian Bahan),
 * Non-Cash Kasir Inflow Sync (Transfer Mandiri + Card EDC),
 * Other Withdrawals, Owner Validation, Realtime Balance Estimates,
 * and Export to PDF / Excel CSV.
 */

// LIVE LARAVEL SQL STATE (injected by Blade @json($initialDatabase))
var BUNDLED_KAS_DATABASE = (typeof window !== 'undefined' && window.BUNDLED_KAS_DATABASE) ? window.BUNDLED_KAS_DATABASE : { records: [], bankTransactions: [], bankSettings: {}, appSettings: {} };

// Storage Keys
const KAS_STORAGE_KEY = 'kas_bengkel_shop_drive_bima_v1';
const BANK_TRANSACTIONS_KEY = 'bank_mandiri_transactions_v1';
const BANK_SETTINGS_KEY = 'bank_mandiri_settings_v1';

// State variables
let currentPeriodFilter = 'all'; // 'all', 'this_month', 'today', 'month'
let currentSelectedMonth = ''; // 'YYYY-MM'
let currentSearchQuery = '';
let currentOwnerFilter = 'all'; // 'all', 'approved', 'pending', 'rejected'
let activeTab = 'restok'; // 'restok', 'penarikan', 'inflow'

const BULAN_INDO = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

function formatMonthIndo(yyyyMm) {
  if (!yyyyMm || !/^\d{4}-\d{2}$/.test(yyyyMm)) return yyyyMm || '-';
  const [y, m] = yyyyMm.split('-');
  const idx = parseInt(m, 10) - 1;
  return `${BULAN_INDO[idx] || m} ${y}`;
}

function hasRealMasukValue(r) {
  return r && r.realMasukRekening !== null && r.realMasukRekening !== undefined && r.realMasukRekening !== '' && !isNaN(Number(r.realMasukRekening));
}

function getRecordInflowMetrics(r) {
  const tf = Number(r?.transferMandiri) || 0;
  const edc = Number(r?.cardEdc) || 0;
  const subtotal = tf + edc;
  const hasReal = hasRealMasukValue(r);
  const realMasuk = hasReal ? Number(r.realMasukRekening) : null;
  // Rumus: Potongan EDC = Card/EDC - Real Masuk Rekening
  const potonganBank = hasReal ? (edc - realMasuk) : 0;
  const potonganPct = (hasReal && edc > 0) ? (potonganBank / edc) * 100 : 0;
  // Efektif masuk rekening = Transfer Mandiri + (Real Masuk Rekening jika diinput, else Card/EDC)
  const effectiveInflow = tf + (hasReal ? realMasuk : edc);
  return { tf, edc, subtotal, hasReal, realMasuk, potonganBank, potonganPct, effectiveInflow };
}

function saveKasRecords(records) {
  try {
    localStorage.setItem(KAS_STORAGE_KEY, JSON.stringify(records));
  } catch (e) {
    console.error('Error saving kas records:', e);
  }
}

function syncKasRecordToServer(record) {
  if (typeof window === 'undefined' || !window.location || !window.location.protocol.startsWith('http')) {
    return;
  }
  fetch('/api/records/' + encodeURIComponent(record.id) + '/real-masuk', {
    method: 'PATCH',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({
      realMasukRekening: record.realMasukRekening
    })
  }).catch(err => console.warn('Sync real masuk to SQL error:', err));
}

function syncBankTxToServer(transaction) {
  if (typeof window === 'undefined' || !window.location || !window.location.protocol.startsWith('http')) {
    return;
  }
  fetch('/api/bank', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    body: JSON.stringify({ action: 'saveTransaction', transaction })
  }).catch(err => console.warn('Sync bank tx to SQL error:', err));
}

function deleteBankTxFromServer(id) {
  if (typeof window === 'undefined' || !window.location || !window.location.protocol.startsWith('http')) {
    return;
  }
  fetch('/api/bank/' + encodeURIComponent(id), {
    method: 'DELETE',
    headers: { 'Accept': 'application/json' }
  }).catch(err => console.warn('Delete bank tx from SQL error:', err));
}

// Utility: Format Rupiah
function formatRupiah(number) {
  const num = Number(number) || 0;
  return 'Rp ' + Math.floor(num).toLocaleString('id-ID');
}

// Utility: Parse Number
function parseNumber(str) {
  if (typeof str === 'number') return str;
  if (!str) return 0;
  const clean = str.toString().replace(/[^0-9-]/g, '');
  return parseInt(clean, 10) || 0;
}

// Utility: Setup reactive number input
function setupNumberInput(inputEl) {
  if (!inputEl) return;
  inputEl.addEventListener('focus', function () {
    const rawVal = parseNumber(this.value);
    this.value = rawVal === 0 ? '' : rawVal;
  });

  inputEl.addEventListener('input', function () {
    const rawVal = parseNumber(this.value);
    if (this.value !== '') {
      this.value = rawVal.toLocaleString('id-ID');
    }
  });

  inputEl.addEventListener('blur', function () {
    const rawVal = parseNumber(this.value);
    this.value = rawVal.toLocaleString('id-ID');
  });
}

// -------------------------------------------------------------
// TOAST NOTIFICATION HELPER
// -------------------------------------------------------------
function showBankToast(message, type = 'success') {
  let toastContainer = document.getElementById('bankToastContainer');
  if (!toastContainer) {
    toastContainer = document.createElement('div');
    toastContainer.id = 'bankToastContainer';
    toastContainer.className = 'fixed bottom-5 right-5 z-[10000] flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4';
    document.body.appendChild(toastContainer);
  }

  const toast = document.createElement('div');
  const bgClass = type === 'error' 
    ? 'bg-rose-950 border-rose-600 text-white shadow-rose-950/50' 
    : (type === 'warning' ? 'bg-amber-950 border-amber-500 text-white shadow-amber-950/50' : 'bg-slate-950 border-blue-500 text-white shadow-blue-950/50');
  const icon = type === 'error' ? 'fa-circle-xmark text-rose-400' : (type === 'warning' ? 'fa-triangle-exclamation text-amber-400' : 'fa-circle-check text-emerald-400');

  toast.className = `${bgClass} border shadow-2xl rounded-2xl p-4 text-xs font-semibold flex items-start gap-3 pointer-events-auto transform transition-all duration-300 translate-y-3 opacity-0`;
  toast.innerHTML = `
    <i class="fa-solid ${icon} text-base mt-0.5 shrink-0"></i>
    <div class="flex-1 whitespace-pre-line leading-relaxed">${message}</div>
    <button type="button" class="text-white/60 hover:text-white shrink-0 ml-1">
      <i class="fa-solid fa-xmark text-xs"></i>
    </button>
  `;

  toast.querySelector('button').addEventListener('click', () => {
    toast.remove();
  });

  toastContainer.appendChild(toast);

  requestAnimationFrame(() => {
    toast.classList.remove('translate-y-3', 'opacity-0');
  });

  setTimeout(() => {
    toast.classList.add('translate-y-3', 'opacity-0');
    setTimeout(() => toast.remove(), 300);
  }, 4500);
}

// -------------------------------------------------------------
// STORAGE & DATA ACCESS HELPERS
// -------------------------------------------------------------

function getBankSettings() {
  try {
    const raw = localStorage.getItem(BANK_SETTINGS_KEY);
    if (raw) return JSON.parse(raw);
  } catch (e) {
    console.error('Error reading bank settings:', e);
  }
  if (typeof window !== 'undefined' && window.BUNDLED_KAS_DATABASE && window.BUNDLED_KAS_DATABASE.bankSettings) {
    const bs = window.BUNDLED_KAS_DATABASE.bankSettings;
    return {
      saldoAwal: bs.saldoAwal || bs.saldoBulanLalu || 29384422,
      saldoBulanLalu: bs.saldoBulanLalu || 29384422,
      accountName: bs.accountName || 'Bank Mandiri - 1560023250204',
      ownerName: bs.ownerName || 'PT DUTARAYA BERJAYA',
      bengkelName: 'Shop & Drive & Bima Motor'
    };
  }
  return {
    saldoAwal: 29384422,
    saldoBulanLalu: 29384422,
    accountName: 'Bank Mandiri - 1560023250204',
    ownerName: 'PT DUTARAYA BERJAYA',
    bengkelName: 'Shop & Drive & Bima Motor'
  };
}

function saveBankSettings(settings) {
  try {
    localStorage.setItem(BANK_SETTINGS_KEY, JSON.stringify(settings));
  } catch (e) {
    console.error('Error saving bank settings:', e);
  }
}

function getBankTransactions() {
  try {
    const raw = localStorage.getItem(BANK_TRANSACTIONS_KEY);
    if (raw) {
      const parsed = JSON.parse(raw);
      if (Array.isArray(parsed) && parsed.length > 0) return parsed;
    }
  } catch (e) {
    console.error('Error reading bank transactions:', e);
  }
  if (typeof window !== 'undefined' && window.BUNDLED_KAS_DATABASE && Array.isArray(window.BUNDLED_KAS_DATABASE.bankTransactions)) {
    return window.BUNDLED_KAS_DATABASE.bankTransactions;
  }
  return [];
}

function saveBankTransactions(txs) {
  try {
    localStorage.setItem(BANK_TRANSACTIONS_KEY, JSON.stringify(txs));
  } catch (e) {
    console.error('Error saving bank transactions:', e);
  }
}

function getKasRecords() {
  try {
    const raw = localStorage.getItem(KAS_STORAGE_KEY);
    if (raw) {
      const parsed = JSON.parse(raw);
      if (Array.isArray(parsed) && parsed.length > 0) return parsed;
    }
  } catch (e) {
    console.error('Error reading kas records:', e);
  }
  if (typeof window !== 'undefined' && window.BUNDLED_KAS_DATABASE && Array.isArray(window.BUNDLED_KAS_DATABASE.records)) {
    return window.BUNDLED_KAS_DATABASE.records;
  }
  return [];
}

// Inisialisasi data: di mode Laravel SQL, selalu sinkron dari database SQL server
function initBankDataIfEmpty() {
  try {
    if (typeof window !== 'undefined' && window.LARAVEL_SQL_MODE && window.BUNDLED_KAS_DATABASE) {
      const sqlDb = window.BUNDLED_KAS_DATABASE;
      if (Array.isArray(sqlDb.bankTransactions)) {
        localStorage.setItem(BANK_TRANSACTIONS_KEY, JSON.stringify(sqlDb.bankTransactions));
      }
      if (Array.isArray(sqlDb.records)) {
        localStorage.setItem(KAS_STORAGE_KEY, JSON.stringify(sqlDb.records));
      }
      if (sqlDb.bankSettings) {
        localStorage.setItem(BANK_SETTINGS_KEY, JSON.stringify(sqlDb.bankSettings));
      }
      return;
    }
    const currentBankRaw = localStorage.getItem(BANK_TRANSACTIONS_KEY);
    let currentBank = currentBankRaw ? JSON.parse(currentBankRaw) : [];
    if (!Array.isArray(currentBank) || currentBank.length < 19) {
      const seedTxs = (typeof BUNDLED_KAS_DATABASE !== 'undefined' && Array.isArray(BUNDLED_KAS_DATABASE.bankTransactions))
        ? BUNDLED_KAS_DATABASE.bankTransactions : [];
      let merged = Array.isArray(currentBank) ? [...currentBank] : [];
      seedTxs.forEach(t => {
        if (!merged.some(m => m.id === t.id)) merged.push(t);
      });
      merged.sort((a, b) => (b.tanggal || '').localeCompare(a.tanggal || ''));
      localStorage.setItem(BANK_TRANSACTIONS_KEY, JSON.stringify(merged));
    }

    const currentKasRaw = localStorage.getItem(KAS_STORAGE_KEY);
    let currentKas = currentKasRaw ? JSON.parse(currentKasRaw) : [];
    if (!Array.isArray(currentKas) || currentKas.length < 35) {
      const seedKas = (typeof BUNDLED_KAS_DATABASE !== 'undefined' && Array.isArray(BUNDLED_KAS_DATABASE.records))
        ? BUNDLED_KAS_DATABASE.records : [];
      let mergedKas = Array.isArray(currentKas) ? [...currentKas] : [];
      seedKas.forEach(r => {
        if (!mergedKas.some(m => m.id === r.id || (m.tanggal === r.tanggal && m.tanggal))) mergedKas.push(r);
      });
      mergedKas.sort((a, b) => (b.tanggal || '').localeCompare(a.tanggal || ''));
      localStorage.setItem(KAS_STORAGE_KEY, JSON.stringify(mergedKas));
    }

    const currentSettingsRaw = localStorage.getItem(BANK_SETTINGS_KEY);
    const currentSettings = currentSettingsRaw ? JSON.parse(currentSettingsRaw) : null;
    if (!currentSettings || !currentSettings.saldoAwal || currentSettings.saldoAwal === 0) {
      const initSettings = {
        saldoAwal: 29384422,
        saldoBulanLalu: 29384422,
        accountName: 'Bank Mandiri - 1560023250204',
        ownerName: 'PT DUTARAYA BERJAYA',
        bengkelName: 'Shop & Drive & Bima Motor'
      };
      localStorage.setItem(BANK_SETTINGS_KEY, JSON.stringify(initSettings));
    }
  } catch (err) {
    console.warn('Inisialisasi data bank Mandiri:', err);
  }
}

// Sinkronisasi data kasir dan database terpusat
async function syncFromKasirAndDatabase() {
  const btn = document.getElementById('btnSyncFromKasir');
  const oldHtml = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-blue-600"></i> Menyinkronkan...';
  }

  let sourceKas = null;
  let sourceBank = null;
  let sourceSettings = null;

  try {
    const res = await fetch('/api/database', { headers: { 'Accept': 'application/json' } });
    if (res.ok) {
      const data = await res.json();
      if (data && Array.isArray(data.records)) {
        sourceKas = data.records;
        saveKasRecords(data.records);
      }
      if (data && Array.isArray(data.bankTransactions)) {
        sourceBank = data.bankTransactions;
        saveBankTransactions(data.bankTransactions);
      }
      if (data && data.bankSettings) {
        sourceSettings = data.bankSettings;
        saveBankSettings(data.bankSettings);
      }
      renderAllViews();
      if (btn) { btn.disabled = false; btn.innerHTML = oldHtml; }
      const saldoTerhitung = recalculateBankLedger().perkiraanSaldoBank;
      showBankToast(`Sinkronisasi SQL Sukses!\n✅ ${(data.records || []).length} Catatan Kas Harian\n✅ ${(data.bankTransactions || []).length} Transaksi Bank Mandiri\n✅ Perkiraan Saldo: ${formatRupiah(saldoTerhitung)}`, 'success');
      return;
    }
  } catch (e) {
    // Fallback ke offline jika server tidak terjangkau
  }

  if (!sourceKas && typeof window !== 'undefined' && window.BUNDLED_KAS_DATABASE && Array.isArray(window.BUNDLED_KAS_DATABASE.records)) {
    sourceKas = window.BUNDLED_KAS_DATABASE.records;
  }
  if (!sourceBank && typeof window !== 'undefined' && window.BUNDLED_KAS_DATABASE && Array.isArray(window.BUNDLED_KAS_DATABASE.bankTransactions)) {
    sourceBank = window.BUNDLED_KAS_DATABASE.bankTransactions;
  }
  if (!sourceSettings && typeof window !== 'undefined' && window.BUNDLED_KAS_DATABASE && window.BUNDLED_KAS_DATABASE.bankSettings) {
    sourceSettings = window.BUNDLED_KAS_DATABASE.bankSettings;
  }

  const currentKas = getKasRecords();
  let mergedKas = [...currentKas];
  if (sourceKas && sourceKas.length > 0) {
    sourceKas.forEach(item => {
      const idx = mergedKas.findIndex(k => k.id === item.id || (k.tanggal === item.tanggal && k.tanggal));
      if (idx === -1) {
        mergedKas.push(item);
      } else if (hasRealMasukValue(item)) {
        const localRec = mergedKas[idx];
        const localTime = localRec.realMasukUpdatedAt || '';
        const serverTime = item.realMasukUpdatedAt || '';
        if (!hasRealMasukValue(localRec) || (serverTime && serverTime > localTime)) {
          mergedKas[idx] = {
            ...localRec,
            realMasukRekening: Number(item.realMasukRekening),
            potonganBankEdc: item.potonganBankEdc,
            realMasukUpdatedAt: item.realMasukUpdatedAt || new Date().toISOString()
          };
        }
      }
    });
    mergedKas.sort((a, b) => (b.tanggal || '').localeCompare(a.tanggal || ''));
    saveKasRecords(mergedKas);
  }

  const currentBank = getBankTransactions();
  let mergedBank = [...currentBank];
  if (sourceBank && sourceBank.length > 0) {
    sourceBank.forEach(item => {
      const exists = mergedBank.some(b => b.id === item.id);
      if (!exists) {
        mergedBank.push(item);
      }
    });
    mergedBank.sort((a, b) => (b.tanggal || '').localeCompare(a.tanggal || ''));
    saveBankTransactions(mergedBank);
  }

  if (sourceSettings && !localStorage.getItem(BANK_SETTINGS_KEY)) {
    saveBankSettings({
      saldoAwal: sourceSettings.saldoAwal || sourceSettings.saldoBulanLalu || 29384422,
      saldoBulanLalu: sourceSettings.saldoBulanLalu || 29384422,
      accountName: sourceSettings.accountName || 'Bank Mandiri - 1560023250204',
      ownerName: sourceSettings.ownerName || 'PT DUTARAYA BERJAYA',
      bengkelName: 'Shop & Drive & Bima Motor'
    });
  }

  renderAllViews();

  if (btn) {
    btn.disabled = false;
    btn.innerHTML = oldHtml;
  }

  const saldoTerhitung = recalculateBankLedger().perkiraanSaldoBank;
  alert(`Sinkronisasi Sukses!\n\n✅ ${mergedKas.length} Catatan Penerimaan Kasir Terhubung\n✅ ${mergedBank.length} Transaksi Rekening Mandiri Termutakhirkan\n✅ Perkiraan Saldo Bank Mandiri: ${formatRupiah(saldoTerhitung)}`);
  showBankToast(`Sinkronisasi Sukses!\n✅ ${mergedKas.length} Catatan Penerimaan Kasir\n✅ ${mergedBank.length} Transaksi Rekening Mandiri Termutakhirkan`, 'success');
}

// -------------------------------------------------------------
// FILTERING HELPER
// -------------------------------------------------------------

function isDateInPeriod(dateStr, period) {
  if (!dateStr || period === 'all') return true;
  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth() + 1).padStart(2, '0');
  const dd = String(today.getDate()).padStart(2, '0');
  const todayStr = `${yyyy}-${mm}-${dd}`;
  const thisMonthPrefix = `${yyyy}-${mm}`;

  if (period === 'today') {
    return dateStr === todayStr;
  }
  if (period === 'this_month') {
    return dateStr.startsWith(thisMonthPrefix);
  }
  if (period === 'month' && currentSelectedMonth) {
    return dateStr.startsWith(currentSelectedMonth);
  }
  return true;
}

function populateMonthFilterOptions() {
  const selectEl = document.getElementById('filterBankMonth');
  if (!selectEl) return;

  const monthSet = new Set();
  getKasRecords().forEach(r => {
    if (r.tanggal && r.tanggal.length >= 7) monthSet.add(r.tanggal.slice(0, 7));
  });
  getBankTransactions().forEach(tx => {
    if (tx.tanggal && tx.tanggal.length >= 7) monthSet.add(tx.tanggal.slice(0, 7));
  });

  const sortedMonths = Array.from(monthSet).sort((a, b) => b.localeCompare(a));
  const prevVal = currentPeriodFilter === 'month' ? currentSelectedMonth : '';

  selectEl.innerHTML = '<option value="">Pilih Bulan...</option>' +
    sortedMonths.map(m => `<option value="${m}">${formatMonthIndo(m)}</option>`).join('');

  if (prevVal && sortedMonths.includes(prevVal)) {
    selectEl.value = prevVal;
  } else {
    selectEl.value = '';
  }
}

function selectMonthFilter(yyyyMm) {
  const selectEl = document.getElementById('filterBankMonth');
  if (!yyyyMm || (currentPeriodFilter === 'month' && currentSelectedMonth === yyyyMm)) {
    // Reset to Semua Data
    currentPeriodFilter = 'all';
    currentSelectedMonth = '';
    if (selectEl) selectEl.value = '';
    document.querySelectorAll('.btn-filter-period').forEach(b => {
      if (b.dataset.period === 'all') {
        b.classList.add('bg-white', 'text-blue-900', 'shadow-sm');
        b.classList.remove('text-slate-600');
      } else {
        b.classList.remove('bg-white', 'text-blue-900', 'shadow-sm');
        b.classList.add('text-slate-600');
      }
    });
  } else {
    currentPeriodFilter = 'month';
    currentSelectedMonth = yyyyMm;
    if (selectEl) selectEl.value = yyyyMm;
    document.querySelectorAll('.btn-filter-period').forEach(b => {
      b.classList.remove('bg-white', 'text-blue-900', 'shadow-sm');
      b.classList.add('text-slate-600');
    });
  }
  renderAllViews();
}

// -------------------------------------------------------------
// CALCULATIONS & METRICS UPDATE
// -------------------------------------------------------------

function recalculateBankLedger() {
  const settings = getBankSettings();
  const saldoAwal = Number(settings.saldoAwal || 0);
  const allTxs = getBankTransactions();
  const kasRecords = getKasRecords();

  // Filter transactions based on current period
  const filteredTxs = allTxs.filter(tx => isDateInPeriod(tx.tanggal, currentPeriodFilter));
  const filteredKas = kasRecords.filter(rec => isDateInPeriod(rec.tanggal, currentPeriodFilter));

  // 1. Calculate Non-Cash Inflow from Kasir & Real Bank Settlement (EDC Fee Reconciliation)
  let sumTransferMandiri = 0;
  let sumCardEdc = 0;
  let sumRealMasuk = 0;
  let reconciledCount = 0;
  let reconciledEdc = 0;
  let reconciledSubtotal = 0;
  let totalPotonganBank = 0;
  let totalEffectiveInflow = 0;

  filteredKas.forEach(r => {
    const m = getRecordInflowMetrics(r);
    sumTransferMandiri += m.tf;
    sumCardEdc += m.edc;
    totalEffectiveInflow += m.effectiveInflow;
    if (m.hasReal) {
      reconciledCount++;
      sumRealMasuk += m.realMasuk;
      reconciledEdc += m.edc;
      reconciledSubtotal += m.subtotal;
      totalPotonganBank += m.potonganBank;
    }
  });

  const totalNonTunaiKasir = sumTransferMandiri + sumCardEdc;
  const totalInflowKasir = totalEffectiveInflow;
  const potonganPct = (reconciledCount > 0 && reconciledEdc > 0) ? (totalPotonganBank / reconciledEdc) * 100 : 0;

  // 2. Calculate Restok Bahan (Pembelian Bahan)
  const restokList = filteredTxs.filter(tx => tx.type === 'restok');
  const totalRestokBahan = restokList.reduce((sum, tx) => sum + (Number(tx.nominal) || 0), 0);

  // 3. Calculate Penarikan Lain
  const penarikanList = filteredTxs.filter(tx => tx.type === 'penarikan');
  const totalPenarikanLain = penarikanList.reduce((sum, tx) => sum + (Number(tx.nominal) || 0), 0);

  // 4. Total Outflow & Perkiraan Saldo Bank Mandiri
  const totalOutflowBank = totalRestokBahan + totalPenarikanLain;
  const perkiraanSaldoBank = saldoAwal + totalEffectiveInflow - totalOutflowBank;

  // Pending validation count
  const pendingCount = filteredTxs.filter(tx => tx.statusOwner === 'pending').length;

  // Update Top Metric Cards
  const elPerkiraan = document.getElementById('cardPerkiraanSaldoBank');
  if (elPerkiraan) elPerkiraan.innerText = formatRupiah(perkiraanSaldoBank);

  const elSaldoAwal = document.getElementById('cardSaldoAwalBank');
  if (elSaldoAwal) elSaldoAwal.innerText = formatRupiah(saldoAwal);

  const elInflowBadge = document.getElementById('cardInflowBadge');
  if (elInflowBadge) elInflowBadge.innerText = `+${formatRupiah(totalEffectiveInflow)}`;

  const elOutflowBadge = document.getElementById('cardOutflowBadge');
  if (elOutflowBadge) elOutflowBadge.innerText = `-${formatRupiah(totalOutflowBank)}`;

  const elPotonganBadge = document.getElementById('cardPotonganBankBadge');
  if (elPotonganBadge) {
    if (reconciledCount > 0 && totalPotonganBank !== 0) {
      elPotonganBadge.classList.remove('hidden');
      const sign = totalPotonganBank > 0 ? '-' : '+';
      elPotonganBadge.innerText = `Pot. EDC: ${sign}${formatRupiah(Math.abs(totalPotonganBank))}`;
    } else {
      elPotonganBadge.classList.add('hidden');
    }
  }

  const elPenerimaanKasir = document.getElementById('cardTotalPenerimaanKasir');
  if (elPenerimaanKasir) elPenerimaanKasir.innerText = formatRupiah(totalNonTunaiKasir);

  const elSubTransfer = document.getElementById('cardSubTransferMandiri');
  if (elSubTransfer) elSubTransfer.innerText = formatRupiah(sumTransferMandiri);

  const elSubEdc = document.getElementById('cardSubCardEdc');
  if (elSubEdc) elSubEdc.innerText = formatRupiah(sumCardEdc);

  const elSubRealMasuk = document.getElementById('cardSubRealMasuk');
  if (elSubRealMasuk) {
    elSubRealMasuk.innerText = reconciledCount > 0
      ? `${formatRupiah(sumRealMasuk)} (${reconciledCount}/${filteredKas.length} hr)`
      : 'Belum diinput';
  }

  const elSubPotongan = document.getElementById('cardSubPotonganBank');
  if (elSubPotongan) {
    if (reconciledCount === 0) {
      elSubPotongan.innerText = 'Rp 0';
      elSubPotongan.className = 'text-slate-400 font-bold';
    } else if (totalPotonganBank > 0) {
      elSubPotongan.innerText = `-${formatRupiah(totalPotonganBank)} (${potonganPct.toFixed(2)}%)`;
      elSubPotongan.className = 'text-rose-700 font-extrabold';
    } else if (totalPotonganBank < 0) {
      elSubPotongan.innerText = `+${formatRupiah(Math.abs(totalPotonganBank))} (Lebih)`;
      elSubPotongan.className = 'text-blue-700 font-extrabold';
    } else {
      elSubPotongan.innerText = 'Rp 0 (Pas)';
      elSubPotongan.className = 'text-emerald-700 font-extrabold';
    }
  }

  // Update Tab 3 KPI Strip
  const elKpiNonTunai = document.getElementById('inflowKpiNonTunai');
  if (elKpiNonTunai) elKpiNonTunai.innerText = formatRupiah(totalNonTunaiKasir);
  const elKpiNonTunaiSub = document.getElementById('inflowKpiNonTunaiSub');
  if (elKpiNonTunaiSub) elKpiNonTunaiSub.innerText = `TF: ${formatRupiah(sumTransferMandiri)} • EDC: ${formatRupiah(sumCardEdc)}`;

  const elKpiRealMasuk = document.getElementById('inflowKpiRealMasuk');
  if (elKpiRealMasuk) elKpiRealMasuk.innerText = reconciledCount > 0 ? formatRupiah(sumRealMasuk) : 'Rp 0';
  const elKpiRealMasukSub = document.getElementById('inflowKpiRealMasukSub');
  if (elKpiRealMasukSub) elKpiRealMasukSub.innerText = `${reconciledCount} dari ${filteredKas.length} hari sudah diinput manual`;

  const elKpiPotongan = document.getElementById('inflowKpiPotonganBank');
  if (elKpiPotongan) {
    if (totalPotonganBank > 0) {
      elKpiPotongan.innerText = `-${formatRupiah(totalPotonganBank)}`;
      elKpiPotongan.className = 'text-lg font-black text-rose-700 mt-1';
    } else if (totalPotonganBank < 0) {
      elKpiPotongan.innerText = `+${formatRupiah(Math.abs(totalPotonganBank))}`;
      elKpiPotongan.className = 'text-lg font-black text-blue-700 mt-1';
    } else {
      elKpiPotongan.innerText = 'Rp 0';
      elKpiPotongan.className = 'text-lg font-black text-emerald-700 mt-1';
    }
  }
  const elKpiPotonganSub = document.getElementById('inflowKpiPotonganBankSub');
  if (elKpiPotonganSub) {
    elKpiPotonganSub.innerText = reconciledCount > 0
      ? `Rata-rata ${Math.abs(potonganPct).toFixed(2)}% dari transaksi EDC (${reconciledCount} hari terinput)`
      : 'Belum ada input real masuk rekening';
  }

  const elKpiEfektif = document.getElementById('inflowKpiEfektifMasuk');
  if (elKpiEfektif) elKpiEfektif.innerText = formatRupiah(totalEffectiveInflow);
  const elKpiEfektifSub = document.getElementById('inflowKpiEfektifMasukSub');
  if (elKpiEfektifSub) {
    const belumCount = filteredKas.length - reconciledCount;
    elKpiEfektifSub.innerText = belumCount > 0
      ? `Transfer + Real EDC (${reconciledCount} hr) + Est. EDC (${belumCount} hr)`
      : `Transfer Mandiri + Real Masuk EDC (${reconciledCount} hr)`;
  }

  const elTotalRestok = document.getElementById('cardTotalRestokBahan');
  if (elTotalRestok) elTotalRestok.innerText = formatRupiah(totalRestokBahan);

  const elCountRestok = document.getElementById('cardCountRestok');
  if (elCountRestok) elCountRestok.innerText = `${restokList.length} Transaksi Restok`;

  const elTotalPenarikan = document.getElementById('cardTotalPenarikanLain');
  if (elTotalPenarikan) elTotalPenarikan.innerText = formatRupiah(totalPenarikanLain);

  const elCountPenarikan = document.getElementById('cardCountPenarikan');
  if (elCountPenarikan) elCountPenarikan.innerText = `${penarikanList.length} Penarikan`;

  const elPendingBadge = document.getElementById('cardPendingValidationBadge');
  if (elPendingBadge) {
    if (pendingCount > 0) {
      elPendingBadge.className = 'text-amber-700 font-bold bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200';
      elPendingBadge.innerText = `⏳ ${pendingCount} Perlu Validasi`;
    } else {
      elPendingBadge.className = 'text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200';
      elPendingBadge.innerText = `✅ Semua Tervalidasi`;
    }
  }

  // Update Bottom Summary Strip
  const elSumInflow = document.getElementById('summaryTotalInflow');
  if (elSumInflow) elSumInflow.innerText = `+${formatRupiah(totalEffectiveInflow)}`;

  const elSumOutflow = document.getElementById('summaryTotalOutflow');
  if (elSumOutflow) elSumOutflow.innerText = `-${formatRupiah(totalOutflowBank)}`;

  const elSumSaldo = document.getElementById('summaryPerkiraanSaldo');
  if (elSumSaldo) elSumSaldo.innerText = formatRupiah(perkiraanSaldoBank);

  const elAccountInfo = document.getElementById('bankAccountInfoLabel');
  if (elAccountInfo) elAccountInfo.innerText = settings.accountName || 'Rekening Operasional Bengkel';

  // Badges in Tabs
  const badgeRestok = document.getElementById('badgeTabRestokCount');
  if (badgeRestok) badgeRestok.innerText = restokList.length;

  const badgePenarikan = document.getElementById('badgeTabPenarikanCount');
  if (badgePenarikan) badgePenarikan.innerText = penarikanList.length;

  const badgeInflow = document.getElementById('badgeTabInflowCount');
  if (badgeInflow) badgeInflow.innerText = filteredKas.length;

  return {
    saldoAwal,
    sumTransferMandiri,
    sumCardEdc,
    totalNonTunaiKasir,
    sumRealMasuk,
    reconciledCount,
    reconciledEdc,
    totalPotonganBank,
    potonganPct,
    totalEffectiveInflow,
    totalInflowKasir,
    totalRestokBahan,
    totalPenarikanLain,
    totalOutflowBank,
    perkiraanSaldoBank,
    restokList,
    penarikanList,
    filteredKas,
    settings
  };
}

// -------------------------------------------------------------
// RENDERERS: TABLES (RESTOK, PENARIKAN, INFLOW)
// -------------------------------------------------------------

function renderStatusOwnerBadge(status, txId, txType) {
  if (status === 'approved') {
    return `
      <div class="inline-flex items-center gap-1">
        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-2xs">
          <i class="fa-solid fa-check text-emerald-600 mr-0.5"></i> Disetujui Owner
        </span>
      </div>
    `;
  } else if (status === 'rejected') {
    return `
      <div class="inline-flex items-center gap-1">
        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200 shadow-2xs">
          <i class="fa-solid fa-xmark text-rose-600 mr-0.5"></i> Ditolak
        </span>
      </div>
    `;
  } else {
    return `
      <button type="button" class="btn-quick-validate px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800 hover:bg-amber-200 border border-amber-300 shadow-2xs transition cursor-pointer" 
        data-id="${txId}" data-type="${txType}" title="Klik untuk validasi owner">
        <i class="fa-solid fa-clock text-amber-600 mr-0.5"></i> Menunggu Validasi
      </button>
    `;
  }
}

// 1. Render Tabel Restok Bahan
function renderRestokTable() {
  const tbody = document.getElementById('tableBodyRestok');
  const tfoot = document.getElementById('tableFootRestok');
  const emptyNotice = document.getElementById('emptyRestokNotice');
  if (!tbody) return;

  const allTxs = getBankTransactions();
  let list = allTxs.filter(tx => tx.type === 'restok');

  // Filter Period
  list = list.filter(tx => isDateInPeriod(tx.tanggal, currentPeriodFilter));

  // Filter Search
  if (currentSearchQuery) {
    const q = currentSearchQuery.toLowerCase();
    list = list.filter(tx =>
      (tx.supplier || '').toLowerCase().includes(q) ||
      (tx.nama || '').toLowerCase().includes(q) ||
      (tx.kategori || '').toLowerCase().includes(q) ||
      (tx.nota || '').toLowerCase().includes(q) ||
      (tx.tanggal || '').includes(q)
    );
  }

  // Filter Owner Status
  if (currentOwnerFilter !== 'all') {
    list = list.filter(tx => tx.statusOwner === currentOwnerFilter);
  }

  tbody.innerHTML = '';
  if (tfoot) tfoot.innerHTML = '';

  if (list.length === 0) {
    if (emptyNotice) emptyNotice.classList.remove('hidden');
    return;
  }
  if (emptyNotice) emptyNotice.classList.add('hidden');

  const grandTotal = list.reduce((sum, item) => sum + (Number(item.nominal) || 0), 0);

  list.forEach((item, index) => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-teal-50/40 transition border-b border-slate-100';

    const statusBadge = renderStatusOwnerBadge(item.statusOwner, item.id, 'restok');

    tr.innerHTML = `
      <td class="py-2.5 px-3 text-center text-slate-500 font-bold">${index + 1}</td>
      <td class="py-2.5 px-3 whitespace-nowrap font-bold text-slate-800">
        <i class="fa-regular fa-calendar-check text-teal-600 mr-1"></i>${item.tanggal || '-'}
      </td>
      <td class="py-2.5 px-3 font-semibold text-slate-800 whitespace-nowrap">
        ${item.supplier || '-'}
      </td>
      <td class="py-2.5 px-3">
        <div class="font-bold text-slate-800">${item.nama || '-'}</div>
        <div class="text-[11px] text-teal-700 flex items-center gap-1 mt-0.5">
          <span class="px-1.5 py-0.2 bg-teal-50 rounded text-[10px] font-semibold border border-teal-200">${item.kategori || 'Bahan'}</span>
          ${item.catatan ? `<span class="text-slate-400">•</span> <span class="text-slate-500 italic">${item.catatan}</span>` : ''}
        </div>
      </td>
      <td class="py-2.5 px-3 whitespace-nowrap font-mono text-slate-600 text-[11px]">
        ${item.nota ? `<span class="px-1.5 py-0.5 bg-slate-100 rounded border border-slate-200 font-bold text-slate-700">${item.nota}</span>` : '<span class="text-slate-400 italic">-</span>'}
      </td>
      <td class="py-2.5 px-3 text-right font-black text-teal-900 whitespace-nowrap">
        ${formatRupiah(item.nominal)}
      </td>
      <td class="py-2.5 px-3 text-center whitespace-nowrap">
        ${statusBadge}
      </td>
      <td class="py-2.5 px-3 text-center whitespace-nowrap">
        <div class="inline-flex items-center gap-1">
          <button type="button" class="btn-edit-tx p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" data-id="${item.id}" title="Edit Data">
            <i class="fa-solid fa-pen-to-square text-xs"></i>
          </button>
          <button type="button" class="btn-validate-dialog p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition" data-id="${item.id}" data-type="restok" title="Validasi Owner">
            <i class="fa-solid fa-user-shield text-xs"></i>
          </button>
          <button type="button" class="btn-delete-tx p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition" data-id="${item.id}" title="Hapus Data">
            <i class="fa-solid fa-trash text-xs"></i>
          </button>
        </div>
      </td>
    `;
    tbody.appendChild(tr);
  });

  if (tfoot) {
    tfoot.innerHTML = `
      <tr>
        <td colspan="5" class="py-2.5 px-3 text-right uppercase tracking-wider font-extrabold text-teal-950">
          TOTAL PENGELUARAN RESTOK BAHAN (${list.length} Transaksi):
        </td>
        <td class="py-2.5 px-3 text-right font-black text-teal-950 text-sm whitespace-nowrap border-l border-teal-200">
          ${formatRupiah(grandTotal)}
        </td>
        <td colspan="2" class="py-2.5 px-3 text-center text-[11px] text-teal-800 font-bold border-l border-teal-200">
          Mengurangi Saldo Bank Mandiri
        </td>
      </tr>
    `;
  }

  attachTableEvents(tbody);
}

// 2. Render Tabel Penarikan Lain
function renderPenarikanTable() {
  const tbody = document.getElementById('tableBodyPenarikan');
  const tfoot = document.getElementById('tableFootPenarikan');
  const emptyNotice = document.getElementById('emptyPenarikanNotice');
  if (!tbody) return;

  const allTxs = getBankTransactions();
  let list = allTxs.filter(tx => tx.type === 'penarikan');

  // Filter Period
  list = list.filter(tx => isDateInPeriod(tx.tanggal, currentPeriodFilter));

  // Filter Search
  if (currentSearchQuery) {
    const q = currentSearchQuery.toLowerCase();
    list = list.filter(tx =>
      (tx.keterangan || '').toLowerCase().includes(q) ||
      (tx.penerima || '').toLowerCase().includes(q) ||
      (tx.kategori || '').toLowerCase().includes(q) ||
      (tx.tanggal || '').includes(q)
    );
  }

  // Filter Owner Status
  if (currentOwnerFilter !== 'all') {
    list = list.filter(tx => tx.statusOwner === currentOwnerFilter);
  }

  tbody.innerHTML = '';
  if (tfoot) tfoot.innerHTML = '';

  if (list.length === 0) {
    if (emptyNotice) emptyNotice.classList.remove('hidden');
    return;
  }
  if (emptyNotice) emptyNotice.classList.add('hidden');

  const grandTotal = list.reduce((sum, item) => sum + (Number(item.nominal) || 0), 0);

  list.forEach((item, index) => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-rose-50/40 transition border-b border-slate-100';

    const statusBadge = renderStatusOwnerBadge(item.statusOwner, item.id, 'penarikan');

    tr.innerHTML = `
      <td class="py-2.5 px-3 text-center text-slate-500 font-bold">${index + 1}</td>
      <td class="py-2.5 px-3 whitespace-nowrap font-bold text-slate-800">
        <i class="fa-regular fa-calendar-check text-rose-600 mr-1"></i>${item.tanggal || '-'}
      </td>
      <td class="py-2.5 px-3 font-semibold text-slate-800 whitespace-nowrap">
        <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-800 text-[11px] font-bold border border-rose-200">
          ${item.kategori || 'Penarikan'}
        </span>
      </td>
      <td class="py-2.5 px-3">
        <div class="font-bold text-slate-800">${item.keterangan || '-'}</div>
        ${item.catatan ? `<div class="text-[11px] text-slate-400 italic mt-0.5">${item.catatan}</div>` : ''}
      </td>
      <td class="py-2.5 px-3 whitespace-nowrap font-medium text-slate-700">
        ${item.penerima || '<span class="text-slate-400 italic">-</span>'}
      </td>
      <td class="py-2.5 px-3 text-right font-black text-rose-900 whitespace-nowrap">
        ${formatRupiah(item.nominal)}
      </td>
      <td class="py-2.5 px-3 text-center whitespace-nowrap">
        ${statusBadge}
      </td>
      <td class="py-2.5 px-3 text-center whitespace-nowrap">
        <div class="inline-flex items-center gap-1">
          <button type="button" class="btn-edit-tx p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" data-id="${item.id}" title="Edit Data">
            <i class="fa-solid fa-pen-to-square text-xs"></i>
          </button>
          <button type="button" class="btn-validate-dialog p-1.5 text-amber-600 hover:bg-amber-50 rounded-lg transition" data-id="${item.id}" data-type="penarikan" title="Validasi Owner">
            <i class="fa-solid fa-user-shield text-xs"></i>
          </button>
          <button type="button" class="btn-delete-tx p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition" data-id="${item.id}" title="Hapus Data">
            <i class="fa-solid fa-trash text-xs"></i>
          </button>
        </div>
      </td>
    `;
    tbody.appendChild(tr);
  });

  if (tfoot) {
    tfoot.innerHTML = `
      <tr>
        <td colspan="5" class="py-2.5 px-3 text-right uppercase tracking-wider font-extrabold text-rose-950">
          TOTAL PENARIKAN KEPERLUAN LAIN (${list.length} Penarikan):
        </td>
        <td class="py-2.5 px-3 text-right font-black text-rose-950 text-sm whitespace-nowrap border-l border-rose-200">
          ${formatRupiah(grandTotal)}
        </td>
        <td colspan="2" class="py-2.5 px-3 text-center text-[11px] text-rose-800 font-bold border-l border-rose-200">
          Mengurangi Saldo Bank Mandiri
        </td>
      </tr>
    `;
  }

  attachTableEvents(tbody);
}

// Helper: Compute monthly summary of Non-Cash Inflow & EDC Bank Fee
function computeMonthlyInflowSummary(kasRecords) {
  const monthMap = {};
  (kasRecords || []).forEach(r => {
    const mKey = (r.tanggal || '').slice(0, 7);
    if (!mKey || !/^\d{4}-\d{2}$/.test(mKey)) return;
    if (!monthMap[mKey]) {
      monthMap[mKey] = {
        monthKey: mKey,
        monthLabel: formatMonthIndo(mKey),
        totalDays: 0,
        reconciledDays: 0,
        totalTransfer: 0,
        totalEdc: 0,
        totalNonTunai: 0,
        totalRealMasuk: 0,
        totalEffectiveInflow: 0,
        reconciledEdc: 0,
        totalPotonganBank: 0
      };
    }
    const bucket = monthMap[mKey];
    const m = getRecordInflowMetrics(r);
    bucket.totalDays += 1;
    bucket.totalTransfer += m.tf;
    bucket.totalEdc += m.edc;
    bucket.totalNonTunai += m.subtotal;
    bucket.totalEffectiveInflow += m.effectiveInflow;
    if (m.hasReal) {
      bucket.reconciledDays += 1;
      bucket.totalRealMasuk += m.realMasuk;
      bucket.reconciledEdc += m.edc;
      bucket.totalPotonganBank += m.potonganBank;
    }
  });

  return Object.values(monthMap)
    .sort((a, b) => b.monthKey.localeCompare(a.monthKey))
    .map(b => {
      b.potonganPct = (b.reconciledDays > 0 && b.reconciledEdc > 0) ? (b.totalPotonganBank / b.reconciledEdc) * 100 : 0;
      return b;
    });
}

function renderMonthlyEdcFeeTable() {
  const tbody = document.getElementById('tableBodyMonthlyEdcFee');
  const tfoot = document.getElementById('tableFootMonthlyEdcFee');
  if (!tbody) return;

  const monthlyList = computeMonthlyInflowSummary(getKasRecords());
  tbody.innerHTML = '';
  if (tfoot) tfoot.innerHTML = '';

  if (monthlyList.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8" class="py-4 px-3 text-center text-slate-400 italic">Belum ada data kas harian untuk direkap per bulan.</td></tr>';
    return;
  }

  let grandDays = 0;
  let grandReconciled = 0;
  let grandTf = 0;
  let grandEdc = 0;
  let grandEfektif = 0;
  let grandReal = 0;
  let grandRecEdc = 0;
  let grandPotongan = 0;

  monthlyList.forEach(m => {
    grandDays += m.totalDays;
    grandReconciled += m.reconciledDays;
    grandTf += m.totalTransfer;
    grandEdc += m.totalEdc;
    grandEfektif += m.totalEffectiveInflow;
    grandReal += m.totalRealMasuk;
    grandRecEdc += m.reconciledEdc;
    grandPotongan += m.totalPotonganBank;

    const isSelected = currentPeriodFilter === 'month' && currentSelectedMonth === m.monthKey;
    const tr = document.createElement('tr');
    tr.className = isSelected
      ? 'bg-blue-50/90 border-b border-blue-200'
      : 'hover:bg-amber-50/40 transition border-b border-slate-100';

    let potonganHtml = '<span class="text-slate-400 italic font-normal">Belum diinput</span>';
    if (m.reconciledDays > 0) {
      if (m.totalPotonganBank > 0) {
        potonganHtml = `
          <div class="font-black text-rose-700">-${formatRupiah(m.totalPotonganBank)}</div>
          <div class="text-[10px] font-bold text-rose-600/90">${m.potonganPct.toFixed(2)}% dari EDC</div>
        `;
      } else if (m.totalPotonganBank < 0) {
        potonganHtml = `
          <div class="font-black text-blue-700">+${formatRupiah(Math.abs(m.totalPotonganBank))}</div>
          <div class="text-[10px] font-bold text-blue-600">Lebih dari Kasir</div>
        `;
      } else {
        potonganHtml = '<span class="font-extrabold text-emerald-700">Rp 0 (Pas)</span>';
      }
    }

    const progressBadgeClass = m.reconciledDays === m.totalDays && m.totalDays > 0
      ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
      : (m.reconciledDays > 0 ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-600 border-slate-200');

    tr.innerHTML = `
      <td class="py-2.5 px-3 font-extrabold text-slate-800 whitespace-nowrap">
        <i class="fa-regular fa-calendar-days text-amber-600 mr-1.5"></i>${m.monthLabel}
        ${isSelected ? '<span class="ml-1.5 px-1.5 py-0.5 rounded bg-blue-600 text-white text-[9px] font-black uppercase">Aktif</span>' : ''}
      </td>
      <td class="py-2.5 px-3 text-center whitespace-nowrap">
        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold border ${progressBadgeClass}">
          ${m.reconciledDays} / ${m.totalDays} hari
        </span>
      </td>
      <td class="py-2.5 px-3 text-right font-semibold text-blue-800 whitespace-nowrap">${formatRupiah(m.totalTransfer)}</td>
      <td class="py-2.5 px-3 text-right font-bold text-indigo-900 bg-indigo-50/40 whitespace-nowrap">${formatRupiah(m.totalEdc)}</td>
      <td class="py-2.5 px-3 text-right font-extrabold text-emerald-900 bg-emerald-50/40 whitespace-nowrap">
        ${m.reconciledDays > 0 ? formatRupiah(m.totalRealMasuk) : '<span class="text-slate-400 font-normal italic">-</span>'}
      </td>
      <td class="py-2.5 px-3 text-right bg-rose-50/40 whitespace-nowrap">${potonganHtml}</td>
      <td class="py-2.5 px-3 text-right font-bold text-blue-950 bg-blue-50/40 whitespace-nowrap">${formatRupiah(m.totalEffectiveInflow)}</td>
      <td class="py-2.5 px-3 text-center whitespace-nowrap">
        <button type="button" onclick="selectMonthFilter('${m.monthKey}')" class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition border ${isSelected ? 'bg-blue-700 text-white border-blue-700 hover:bg-blue-800' : 'bg-white hover:bg-blue-50 text-blue-800 border-blue-200'}">
          ${isSelected ? '<i class="fa-solid fa-xmark mr-1"></i>Tampilkan Semua' : '<i class="fa-solid fa-filter mr-1"></i>Lihat Bulan'}
        </button>
      </td>
    `;
    tbody.appendChild(tr);
  });

  if (tfoot) {
    const grandPct = (grandReconciled > 0 && grandRecEdc > 0) ? (grandPotongan / grandRecEdc) * 100 : 0;
    const grandPotonganText = grandReconciled === 0
      ? 'Rp 0'
      : (grandPotongan > 0 ? `-${formatRupiah(grandPotongan)} (${grandPct.toFixed(2)}%)` : (grandPotongan < 0 ? `+${formatRupiah(Math.abs(grandPotongan))}` : 'Rp 0 (Pas)'));

    tfoot.innerHTML = `
      <tr>
        <td class="py-2.5 px-3 font-extrabold text-slate-900 uppercase text-[11px]">Total Semua Bulan (${monthlyList.length} Bln)</td>
        <td class="py-2.5 px-3 text-center text-[11px] font-bold text-slate-700">${grandReconciled} / ${grandDays} hr</td>
        <td class="py-2.5 px-3 text-right font-bold text-blue-900 whitespace-nowrap">${formatRupiah(grandTf)}</td>
        <td class="py-2.5 px-3 text-right font-bold text-indigo-950 whitespace-nowrap bg-indigo-100/60">${formatRupiah(grandEdc)}</td>
        <td class="py-2.5 px-3 text-right font-black text-emerald-900 whitespace-nowrap bg-emerald-100/60">${grandReconciled > 0 ? formatRupiah(grandReal) : '-'}</td>
        <td class="py-2.5 px-3 text-right font-black ${grandPotongan > 0 ? 'text-rose-700' : 'text-emerald-800'} whitespace-nowrap bg-rose-100/60">${grandPotonganText}</td>
        <td class="py-2.5 px-3 text-right font-black text-blue-950 whitespace-nowrap bg-blue-100/60">${formatRupiah(grandEfektif)}</td>
        <td class="py-2.5 px-3 text-center text-[10px] text-amber-900 font-bold">Akumulasi</td>
      </tr>
    `;
  }
}

function buildPotonganCellHtml(m) {
  if (!m.hasReal) {
    return '<span class="text-[11px] text-slate-400 italic">Belum diinput</span>';
  }
  if (m.potonganBank > 0) {
    const pctLabel = m.edc > 0 ? `${m.potonganPct.toFixed(2)}% EDC` : `${m.potonganPct.toFixed(2)}%`;
    return `
      <div class="font-black text-rose-700">-${formatRupiah(m.potonganBank)}</div>
      <div class="text-[10px] font-bold text-rose-600/90">${pctLabel}</div>
    `;
  }
  if (m.potonganBank < 0) {
    return `
      <div class="font-black text-blue-700">+${formatRupiah(Math.abs(m.potonganBank))}</div>
      <div class="text-[10px] font-bold text-blue-600">Lebih dari EDC</div>
    `;
  }
  return '<div class="font-extrabold text-emerald-700">Rp 0</div><div class="text-[10px] text-emerald-600 font-semibold">Pas / 0%</div>';
}

function buildInflowStatusHtml(m) {
  if (!m.hasReal) {
    return `
      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-300">
        <i class="fa-regular fa-clock text-slate-500 mr-0.5"></i> Belum Input Real
      </span>
    `;
  }
  if (m.potonganBank > 0) {
    return `
      <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300">
        <i class="fa-solid fa-scissors text-rose-600 mr-0.5"></i> Potongan EDC
      </span>
    `;
  }
  if (m.potonganBank < 0) {
    return `
      <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-100 text-blue-800 border border-blue-300">
        <i class="fa-solid fa-arrow-up text-blue-600 mr-0.5"></i> Lebih di Bank
      </span>
    `;
  }
  return `
    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200">
      <i class="fa-solid fa-check-double text-emerald-600 mr-0.5"></i> Sesuai Rekening
    </span>
  `;
}

function getFilteredInflowList() {
  const kasRecords = getKasRecords();
  let list = kasRecords.filter(rec => isDateInPeriod(rec.tanggal, currentPeriodFilter));

  if (currentSearchQuery) {
    const q = currentSearchQuery.toLowerCase();
    list = list.filter(r =>
      (r.kasir || '').toLowerCase().includes(q) ||
      (r.tanggal || '').includes(q) ||
      (r.catatan || '').toLowerCase().includes(q)
    );
  }
  return list;
}

function renderInflowFooter() {
  const tfoot = document.getElementById('tableFootInflow');
  if (!tfoot) return;

  const list = getFilteredInflowList();
  if (list.length === 0) {
    tfoot.innerHTML = '';
    return;
  }

  let totalTransfer = 0;
  let totalEdc = 0;
  let totalEfektif = 0;
  let totalRealMasuk = 0;
  let reconciledCount = 0;
  let reconciledEdc = 0;
  let totalPotongan = 0;

  list.forEach(r => {
    const m = getRecordInflowMetrics(r);
    totalTransfer += m.tf;
    totalEdc += m.edc;
    totalEfektif += m.effectiveInflow;
    if (m.hasReal) {
      reconciledCount++;
      totalRealMasuk += m.realMasuk;
      reconciledEdc += m.edc;
      totalPotongan += m.potonganBank;
    }
  });

  const pct = (reconciledCount > 0 && reconciledEdc > 0) ? (totalPotongan / reconciledEdc) * 100 : 0;
  const periodTitle = currentPeriodFilter === 'month' && currentSelectedMonth
    ? formatMonthIndo(currentSelectedMonth)
    : (currentPeriodFilter === 'this_month' ? 'Bulan Ini' : (currentPeriodFilter === 'today' ? 'Hari Ini' : 'Semua Periode'));

  const potonganFooterHtml = reconciledCount === 0
    ? '<span class="text-slate-500 font-bold text-xs">Rp 0</span>'
    : (totalPotongan > 0
      ? `<div class="text-rose-700 font-black text-sm">-${formatRupiah(totalPotongan)}</div><div class="text-[10px] font-bold text-rose-600">${pct.toFixed(2)}% dari EDC</div>`
      : (totalPotongan < 0
        ? `<div class="text-blue-700 font-black text-sm">+${formatRupiah(Math.abs(totalPotongan))}</div><div class="text-[10px] font-bold text-blue-600">Lebih</div>`
        : '<div class="text-emerald-700 font-black text-sm">Rp 0</div><div class="text-[10px] text-emerald-600">Pas</div>'));

  tfoot.innerHTML = `
    <tr>
      <td colspan="3" class="py-2.5 px-2.5 text-right uppercase tracking-wider font-extrabold text-blue-950 text-[11px]">
        TOTAL (${periodTitle} • ${list.length} Hari):
      </td>
      <td class="py-2.5 px-2.5 text-right font-bold text-blue-900 border-l border-blue-200 whitespace-nowrap">
        ${formatRupiah(totalTransfer)}
      </td>
      <td class="py-2.5 px-2.5 text-right font-bold text-indigo-950 border-l border-indigo-200 whitespace-nowrap bg-indigo-100/60">
        ${formatRupiah(totalEdc)}
      </td>
      <td class="py-2.5 px-2.5 text-right font-black text-emerald-950 text-sm border-l border-emerald-200 whitespace-nowrap bg-emerald-100/70">
        <div>${reconciledCount > 0 ? formatRupiah(totalRealMasuk) : 'Rp 0'}</div>
        <div class="text-[10px] font-bold text-emerald-700">${reconciledCount}/${list.length} hari terinput</div>
      </td>
      <td class="py-2.5 px-2.5 text-right border-l border-rose-200 whitespace-nowrap bg-rose-100/70">
        ${potonganFooterHtml}
      </td>
      <td class="py-2.5 px-2.5 text-right font-black text-blue-950 text-sm border-l border-blue-200 whitespace-nowrap bg-blue-100/80">
        ${formatRupiah(totalEfektif)}
      </td>
      <td colspan="2" class="py-2.5 px-2.5 text-center text-[10px] text-blue-900 font-bold border-l border-blue-200">
        TF + Real EDC
      </td>
    </tr>
  `;
}

function saveRealMasukForRecord(recordId, rawValStr, options = {}) {
  const { showToast = false, clear = false, rowEl = null } = options;
  const records = getKasRecords();
  const idx = records.findIndex(r => r.id === recordId);
  if (idx === -1) return false;

  const rec = records[idx];
  const trimmed = (rawValStr === null || rawValStr === undefined) ? '' : String(rawValStr).trim();
  const shouldClear = clear || trimmed === '';

  const prevHasReal = hasRealMasukValue(rec);
  const prevVal = prevHasReal ? Number(rec.realMasukRekening) : null;

  if (shouldClear) {
    rec.realMasukRekening = null;
    rec.potonganBankEdc = 0;
    rec.realMasukUpdatedAt = null;
  } else {
    const parsed = parseNumber(trimmed);
    const numVal = Math.max(0, parsed);
    const edc = Number(rec.cardEdc) || 0;
    rec.realMasukRekening = numVal;
    rec.potonganBankEdc = edc - numVal;
    rec.realMasukUpdatedAt = new Date().toISOString();
  }

  const newHasReal = hasRealMasukValue(rec);
  const newVal = newHasReal ? Number(rec.realMasukRekening) : null;
  const didChange = (prevHasReal !== newHasReal) || (prevVal !== newVal);

  records[idx] = rec;
  saveKasRecords(records);
  syncKasRecordToServer(rec);

  // Update the current row DOM in-place (preserves focus if user clicked into another input)
  const tr = rowEl || document.querySelector(`#tableBodyInflow tr[data-record-id="${recordId}"]`);
  const metrics = getRecordInflowMetrics(rec);
  if (tr) {
    const inputEl = tr.querySelector('.input-real-masuk');
    const potonganCell = tr.querySelector('.cell-potongan-bank');
    const effectiveCell = tr.querySelector('.cell-effective-masuk');
    const statusCell = tr.querySelector('.cell-inflow-status');
    const clearBtn = tr.querySelector('.btn-clear-real-masuk');

    if (inputEl) {
      if (document.activeElement !== inputEl) {
        inputEl.value = metrics.hasReal ? Math.floor(metrics.realMasuk).toLocaleString('id-ID') : '';
      }
      inputEl.classList.remove('border-emerald-400', 'bg-emerald-50/50', 'text-emerald-950', 'border-amber-300', 'bg-amber-50/40', 'text-slate-700');
      if (metrics.hasReal) {
        inputEl.classList.add('border-emerald-400', 'bg-emerald-50/50', 'text-emerald-950');
      } else {
        inputEl.classList.add('border-amber-300', 'bg-amber-50/40', 'text-slate-700');
      }
    }
    if (potonganCell) potonganCell.innerHTML = buildPotonganCellHtml(metrics);
    if (effectiveCell) {
      effectiveCell.innerHTML = `<div class="font-black text-blue-950">${formatRupiah(metrics.effectiveInflow)}</div>${!metrics.hasReal ? '<div class="text-[9px] text-slate-400 font-semibold">Est. Kasir</div>' : '<div class="text-[9px] text-emerald-700 font-semibold">TF + Real EDC</div>'}`;
    }
    if (statusCell) statusCell.innerHTML = buildInflowStatusHtml(metrics);
    if (clearBtn) clearBtn.classList.toggle('hidden', !metrics.hasReal);
  }

  // Recalculate all totals & monthly table cleanly
  renderInflowFooter();
  renderMonthlyEdcFeeTable();
  recalculateBankLedger();

  if (showToast && didChange) {
    if (shouldClear) {
      showBankToast(`Input Real Masuk Rekening tanggal ${rec.tanggal} direset.`, 'warning');
    } else {
      const potText = metrics.potonganBank > 0
        ? `Potongan Bank (EDC): -${formatRupiah(metrics.potonganBank)} (${metrics.potonganPct.toFixed(2)}%)`
        : (metrics.potonganBank === 0 ? 'Pas (Tanpa Potongan)' : `Lebih +${formatRupiah(Math.abs(metrics.potonganBank))}`);
      showBankToast(`Tersimpan (${rec.tanggal})\nReal Masuk: ${formatRupiah(metrics.realMasuk)}\n${potText}`, 'success');
    }
  }
  return didChange;
}

// 3. Render Tabel Penerimaan Kasir (Transfer Mandiri + Card EDC + Real Masuk Rekening & Potongan Bank)
function renderInflowTable() {
  const tbody = document.getElementById('tableBodyInflow');
  const tfoot = document.getElementById('tableFootInflow');
  const emptyNotice = document.getElementById('emptyInflowNotice');
  if (!tbody) return;

  const list = getFilteredInflowList();

  tbody.innerHTML = '';
  if (tfoot) tfoot.innerHTML = '';

  if (list.length === 0) {
    if (emptyNotice) emptyNotice.classList.remove('hidden');
    return;
  }
  if (emptyNotice) emptyNotice.classList.add('hidden');

  list.forEach((r, index) => {
    const m = getRecordInflowMetrics(r);

    const tr = document.createElement('tr');
    tr.className = 'hover:bg-blue-50/30 transition border-b border-slate-100';
    tr.dataset.recordId = r.id;

    const inputBorderClass = m.hasReal
      ? 'border-emerald-400 bg-emerald-50/50 text-emerald-950'
      : 'border-amber-300 bg-amber-50/40 text-slate-700';

    tr.innerHTML = `
      <td class="py-2 px-2.5 text-center text-slate-500 font-bold">${index + 1}</td>
      <td class="py-2 px-2.5 whitespace-nowrap font-bold text-slate-800">
        <i class="fa-regular fa-calendar text-blue-600 mr-1"></i>${r.tanggal || '-'}
      </td>
      <td class="py-2 px-2.5 font-semibold text-slate-700 whitespace-nowrap">
        ${r.kasir || 'Kasir'}
      </td>
      <td class="py-2 px-2.5 text-right font-bold text-blue-800 whitespace-nowrap">
        ${formatRupiah(m.tf)}
      </td>
      <td class="py-2 px-2.5 text-right font-bold text-indigo-900 bg-indigo-50/30 whitespace-nowrap">
        ${formatRupiah(m.edc)}
      </td>
      <td class="py-2 px-2.5 text-right bg-emerald-50/30 whitespace-nowrap">
        <div class="inline-flex items-center justify-end gap-1">
          <div class="relative w-32 sm:w-36">
            <span class="absolute inset-y-0 left-0 pl-2 flex items-center text-[10px] font-bold text-slate-400 pointer-events-none">Rp</span>
            <input type="text" inputmode="numeric" autocomplete="off"
              class="input-real-masuk w-full text-right text-xs font-black rounded-lg pl-6 pr-2 py-1.5 border ${inputBorderClass} focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/30 outline-none transition"
              data-id="${r.id}"
              data-tf="${m.tf}"
              data-edc="${m.edc}"
              data-subtotal="${m.subtotal}"
              value="${m.hasReal ? Math.floor(m.realMasuk).toLocaleString('id-ID') : ''}"
              placeholder="Real EDC...">
          </div>
          <button type="button" class="btn-save-real-masuk px-2 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition shadow-2xs active:scale-95" data-id="${r.id}" title="Simpan Real Masuk Rekening (EDC)">
            <i class="fa-solid fa-check"></i>
          </button>
          <button type="button" class="btn-pas-real-masuk px-1.5 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-100 text-slate-700 hover:text-blue-800 text-[10px] font-extrabold border border-slate-200 transition active:scale-95" data-id="${r.id}" data-edc="${m.edc}" title="Isi pas sesuai Card / EDC (${formatRupiah(m.edc)})">
            =Pas
          </button>
          <button type="button" class="btn-clear-real-masuk ${m.hasReal ? '' : 'hidden'} px-1.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-[10px] font-bold border border-rose-200 transition active:scale-95" data-id="${r.id}" title="Reset / Hapus input real">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
      </td>
      <td class="cell-potongan-bank py-2 px-2.5 text-right bg-rose-50/30 whitespace-nowrap">
        ${buildPotonganCellHtml(m)}
      </td>
      <td class="cell-effective-masuk py-2 px-2.5 text-right bg-blue-50/50 whitespace-nowrap">
        <div class="font-black text-blue-950">${formatRupiah(m.effectiveInflow)}</div>
        ${!m.hasReal ? '<div class="text-[9px] text-slate-400 font-semibold">Est. Kasir</div>' : '<div class="text-[9px] text-emerald-700 font-semibold">TF + Real EDC</div>'}
      </td>
      <td class="cell-inflow-status py-2 px-2.5 text-center whitespace-nowrap">
        ${buildInflowStatusHtml(m)}
      </td>
      <td class="py-2 px-2.5 text-center whitespace-nowrap">
        <a href="index.html" class="px-2 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold transition inline-flex items-center gap-1 border border-blue-200" title="Buka Detail di Kasir">
          <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Kasir
        </a>
      </td>
    `;
    tbody.appendChild(tr);
  });

  attachInflowTableEvents(tbody);
  renderInflowFooter();
}

function attachInflowTableEvents(tbody) {
  const inputs = Array.from(tbody.querySelectorAll('.input-real-masuk'));

  inputs.forEach((inputEl, idx) => {
    inputEl.addEventListener('focus', () => {
      const trimmed = inputEl.value.trim();
      if (trimmed !== '') {
        inputEl.value = String(parseNumber(trimmed));
      }
      inputEl.select();
    });

    inputEl.addEventListener('input', () => {
      const cleaned = inputEl.value.replace(/[^0-9]/g, '');
      const tr = inputEl.closest('tr');
      const tf = Number(inputEl.dataset.tf) || 0;
      const edc = Number(inputEl.dataset.edc) || 0;

      if (cleaned === '') {
        inputEl.value = '';
        const previewMetrics = getRecordInflowMetrics({ transferMandiri: tf, cardEdc: edc, realMasukRekening: null });
        if (tr) {
          const pCell = tr.querySelector('.cell-potongan-bank');
          const eCell = tr.querySelector('.cell-effective-masuk');
          const sCell = tr.querySelector('.cell-inflow-status');
          if (pCell) pCell.innerHTML = buildPotonganCellHtml(previewMetrics);
          if (eCell) eCell.innerHTML = `<div class="font-black text-blue-950">${formatRupiah(previewMetrics.effectiveInflow)}</div><div class="text-[9px] text-slate-400 font-semibold">Est. Kasir</div>`;
          if (sCell) sCell.innerHTML = buildInflowStatusHtml(previewMetrics);
        }
        return;
      }

      const numVal = parseInt(cleaned, 10) || 0;
      inputEl.value = numVal.toLocaleString('id-ID');

      // Live preview potongan EDC while typing (Card/EDC - Real Masuk Rekening)
      const previewMetrics = getRecordInflowMetrics({ transferMandiri: tf, cardEdc: edc, realMasukRekening: numVal });
      if (tr) {
        const pCell = tr.querySelector('.cell-potongan-bank');
        const eCell = tr.querySelector('.cell-effective-masuk');
        const sCell = tr.querySelector('.cell-inflow-status');
        if (pCell) pCell.innerHTML = buildPotonganCellHtml(previewMetrics);
        if (eCell) eCell.innerHTML = `<div class="font-black text-blue-950">${formatRupiah(previewMetrics.effectiveInflow)}</div><div class="text-[9px] text-emerald-700 font-semibold">TF + Real EDC</div>`;
        if (sCell) sCell.innerHTML = buildInflowStatusHtml(previewMetrics);
      }
    });

    inputEl.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        const id = inputEl.dataset.id;
        const tr = inputEl.closest('tr');
        saveRealMasukForRecord(id, inputEl.value, { showToast: true, rowEl: tr });
        // Move focus to next row input for fast reconciliation
        const nextInput = inputs[idx + 1];
        if (nextInput) {
          nextInput.focus();
        } else {
          inputEl.blur();
        }
      }
    });

    inputEl.addEventListener('blur', () => {
      const id = inputEl.dataset.id;
      const tr = inputEl.closest('tr');
      const trimmed = inputEl.value.trim();
      if (trimmed !== '') {
        inputEl.value = parseNumber(trimmed).toLocaleString('id-ID');
      }
      saveRealMasukForRecord(id, inputEl.value, { showToast: false, rowEl: tr });
    });
  });

  tbody.querySelectorAll('.btn-save-real-masuk').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      const tr = btn.closest('tr');
      const inputEl = tr?.querySelector('.input-real-masuk');
      if (!inputEl) return;
      saveRealMasukForRecord(id, inputEl.value, { showToast: true, rowEl: tr });
    });
  });

  tbody.querySelectorAll('.btn-pas-real-masuk').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      const edc = Number(btn.dataset.edc) || 0;
      const tr = btn.closest('tr');
      const inputEl = tr?.querySelector('.input-real-masuk');
      if (inputEl) {
        inputEl.value = Math.floor(edc).toLocaleString('id-ID');
      }
      saveRealMasukForRecord(id, String(edc), { showToast: true, rowEl: tr });
    });
  });

  tbody.querySelectorAll('.btn-clear-real-masuk').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      const tr = btn.closest('tr');
      const inputEl = tr?.querySelector('.input-real-masuk');
      if (inputEl) inputEl.value = '';
      saveRealMasukForRecord(id, '', { showToast: true, clear: true, rowEl: tr });
    });
  });
}

// Attach common events to table buttons
function attachTableEvents(tbody) {
  tbody.querySelectorAll('.btn-quick-validate').forEach(btn => {
    btn.addEventListener('click', (e) => {
      const id = btn.dataset.id;
      const type = btn.dataset.type;
      openValidationDialog(id, type);
    });
  });

  tbody.querySelectorAll('.btn-validate-dialog').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      const type = btn.dataset.type;
      openValidationDialog(id, type);
    });
  });

  tbody.querySelectorAll('.btn-edit-tx').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      openEditModal(id);
    });
  });

  tbody.querySelectorAll('.btn-delete-tx').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      deleteTransaction(id);
    });
  });
}

function renderAllViews() {
  populateMonthFilterOptions();
  recalculateBankLedger();
  renderRestokTable();
  renderPenarikanTable();
  renderMonthlyEdcFeeTable();
  renderInflowTable();
}

// -------------------------------------------------------------
// CRUD: RESTOK BAHAN & PENARIKAN LAIN
// -------------------------------------------------------------

function openAddRestokModal() {
  document.getElementById('inputRestokId').value = '';
  document.getElementById('modalRestokTitle').innerText = 'Catat Pembelian / Restok Bahan';
  
  const today = new Date().toISOString().split('T')[0];
  document.getElementById('inputRestokTanggal').value = today;
  document.getElementById('inputRestokSupplier').value = '';
  document.getElementById('inputRestokKategori').value = 'Aki & Baterai';
  document.getElementById('inputRestokNota').value = '';
  document.getElementById('inputRestokNama').value = '';
  document.getElementById('inputRestokNominal').value = '0';
  document.getElementById('inputRestokStatusOwner').value = 'pending';

  document.getElementById('modalRestok').classList.remove('hidden');
}

function openAddPenarikanModal() {
  document.getElementById('inputPenarikanId').value = '';
  document.getElementById('modalPenarikanTitle').innerText = 'Catat Penarikan Keperluan Lain';
  
  const today = new Date().toISOString().split('T')[0];
  document.getElementById('inputPenarikanTanggal').value = today;
  document.getElementById('inputPenarikanKategori').value = 'Prive / Bagi Hasil Owner';
  document.getElementById('inputPenarikanKeterangan').value = '';
  document.getElementById('inputPenarikanPenerima').value = '';
  document.getElementById('inputPenarikanNominal').value = '0';
  document.getElementById('inputPenarikanStatusOwner').value = 'pending';

  document.getElementById('modalPenarikan').classList.remove('hidden');
}

function openEditModal(id) {
  const allTxs = getBankTransactions();
  const item = allTxs.find(tx => tx.id === id);
  if (!item) return;

  if (item.type === 'restok') {
    document.getElementById('inputRestokId').value = item.id;
    document.getElementById('modalRestokTitle').innerText = 'Edit Pembelian / Restok Bahan';
    document.getElementById('inputRestokTanggal').value = item.tanggal || '';
    document.getElementById('inputRestokSupplier').value = item.supplier || '';
    document.getElementById('inputRestokKategori').value = item.kategori || 'Aki & Baterai';
    document.getElementById('inputRestokNota').value = item.nota || '';
    document.getElementById('inputRestokNama').value = item.nama || '';
    document.getElementById('inputRestokNominal').value = Number(item.nominal || 0).toLocaleString('id-ID');
    document.getElementById('inputRestokStatusOwner').value = item.statusOwner || 'pending';

    document.getElementById('modalRestok').classList.remove('hidden');
  } else if (item.type === 'penarikan') {
    document.getElementById('inputPenarikanId').value = item.id;
    document.getElementById('modalPenarikanTitle').innerText = 'Edit Penarikan Keperluan Lain';
    document.getElementById('inputPenarikanTanggal').value = item.tanggal || '';
    document.getElementById('inputPenarikanKategori').value = item.kategori || 'Prive / Bagi Hasil Owner';
    document.getElementById('inputPenarikanKeterangan').value = item.keterangan || '';
    document.getElementById('inputPenarikanPenerima').value = item.penerima || '';
    document.getElementById('inputPenarikanNominal').value = Number(item.nominal || 0).toLocaleString('id-ID');
    document.getElementById('inputPenarikanStatusOwner').value = item.statusOwner || 'pending';

    document.getElementById('modalPenarikan').classList.remove('hidden');
  }
}

function deleteTransaction(id) {
  if (!confirm('Apakah Anda yakin ingin menghapus data transaksi ini dari rekening bank?')) return;
  let allTxs = getBankTransactions();
  allTxs = allTxs.filter(tx => tx.id !== id);
  saveBankTransactions(allTxs);
  deleteBankTxFromServer(id);
  renderAllViews();
  showBankToast('Transaksi berhasil dihapus dari database SQL.', 'warning');
}

// -------------------------------------------------------------
// OWNER VALIDATION DIALOG & ACTIONS
// -------------------------------------------------------------

function openValidationDialog(id, type) {
  const allTxs = getBankTransactions();
  const item = allTxs.find(tx => tx.id === id);
  if (!item) return;

  document.getElementById('validateItemId').value = item.id;
  document.getElementById('validateItemType').value = type;
  
  const title = item.type === 'restok' ? `Restok: ${item.supplier} - ${item.nama}` : `Penarikan: ${item.kategori} - ${item.keterangan}`;
  document.getElementById('validateItemDesc').innerText = title;
  document.getElementById('validateItemAmount').innerText = formatRupiah(item.nominal);
  document.getElementById('validateItemDate').innerText = `Tanggal: ${item.tanggal || '-'} | Status Saat Ini: ${item.statusOwner || 'pending'}`;
  document.getElementById('validateOwnerNote').value = item.ownerNote || '';

  document.getElementById('modalOwnerValidation').classList.remove('hidden');
}

function processOwnerValidation(newStatus) {
  const id = document.getElementById('validateItemId').value;
  const note = document.getElementById('validateOwnerNote').value.trim();
  const settings = getBankSettings();

  const allTxs = getBankTransactions();
  const idx = allTxs.findIndex(tx => tx.id === id);
  if (idx !== -1) {
    allTxs[idx].statusOwner = newStatus;
    allTxs[idx].ownerNote = note;
    allTxs[idx].validatedAt = new Date().toISOString();
    allTxs[idx].validatedBy = settings.ownerName || 'Owner';
    saveBankTransactions(allTxs);
    if (typeof window !== 'undefined' && window.location && window.location.protocol.startsWith('http')) {
      fetch('/api/bank', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          action: 'validateTransaction',
          id,
          statusOwner: newStatus,
          ownerNote: note,
          validatedBy: settings.ownerName || 'Owner'
        })
      }).catch(err => console.warn('Sync validation to SQL error:', err));
    }
    renderAllViews();
    showBankToast(`Validasi SQL berhasil: ${newStatus === 'approved' ? 'Disetujui Owner' : 'Ditolak'}!`, 'success');
  }

  document.getElementById('modalOwnerValidation').classList.add('hidden');
}

// -------------------------------------------------------------
// MODAL CONTROLLERS & ACTIONS
// -------------------------------------------------------------

function openBankSettingsModal() {
  const settings = getBankSettings();
  const elSaldo = document.getElementById('settingBankSaldoAwal');
  if (elSaldo) elSaldo.value = Number(settings.saldoAwal || 0).toLocaleString('id-ID');
  const elAcc = document.getElementById('settingBankAccountName');
  if (elAcc) elAcc.value = settings.accountName || '';
  const elOwner = document.getElementById('settingBankOwnerName');
  if (elOwner) elOwner.value = settings.ownerName || '';
  const modal = document.getElementById('modalBankSettings');
  if (modal) modal.classList.remove('hidden');
}

function saveBankSettingsFromModal() {
  const elSaldo = document.getElementById('settingBankSaldoAwal');
  const elAcc = document.getElementById('settingBankAccountName');
  const elOwner = document.getElementById('settingBankOwnerName');

  const saldoAwal = parseNumber(elSaldo?.value || 0);
  const accountName = elAcc?.value.trim() || 'Bank Mandiri - 1560023250204';
  const ownerName = elOwner?.value.trim() || 'PT DUTARAYA BERJAYA';

  const newSettings = {
    saldoAwal,
    saldoBulanLalu: saldoAwal,
    accountName,
    ownerName,
    bengkelName: 'Shop & Drive & Bima Motor'
  };

  saveBankSettings(newSettings);
  closeModal('modalBankSettings');
  renderAllViews();
  showBankToast('Pengaturan saldo acuan & rekening berhasil disimpan!', 'success');

  if (typeof window !== 'undefined' && window.location && window.location.protocol.startsWith('http')) {
    fetch('/api/bank', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'saveSettings', settings: newSettings })
    }).catch(err => console.warn('Sync settings to /api/bank error:', err));
  }
}

function closeModal(modalId) {
  if (!modalId) return;
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('hidden');
  }
}

function lockOwnerSession() {
  if (confirm('Kunci akses Owner dan kembali ke Beranda Kas Kecil?')) {
    sessionStorage.removeItem(OWNER_AUTH_SESSION_KEY);
    window.location.href = 'index.html';
  }
}

function editBankTransaction(id) {
  openEditModal(id);
}

// Auto Fetch live server database in background
async function autoFetchDatabaseOnLoad() {
  if (typeof window === 'undefined' || !window.location || !window.location.protocol.startsWith('http')) {
    return;
  }
  try {
    const res = await fetch('/api/database', { headers: { 'Accept': 'application/json' } });
    if (res.ok) {
      const data = await res.json();
      if (window.LARAVEL_SQL_MODE) {
        if (Array.isArray(data.records)) saveKasRecords(data.records);
        if (Array.isArray(data.bankTransactions)) saveBankTransactions(data.bankTransactions);
        if (data.bankSettings) saveBankSettings(data.bankSettings);
        renderAllViews();
        return;
      }
      let changed = false;

      if (data && Array.isArray(data.records) && data.records.length > 0) {
        const currentKas = getKasRecords();
        let mergedKas = [...currentKas];
        data.records.forEach(r => {
          const idx = mergedKas.findIndex(k => k.id === r.id || (k.tanggal === r.tanggal && k.tanggal));
          if (idx === -1) {
            mergedKas.push(r);
            changed = true;
          } else if (hasRealMasukValue(r)) {
            const localRec = mergedKas[idx];
            const localTime = localRec.realMasukUpdatedAt || '';
            const serverTime = r.realMasukUpdatedAt || '';
            if (!hasRealMasukValue(localRec) || (serverTime && serverTime > localTime)) {
              mergedKas[idx] = {
                ...localRec,
                realMasukRekening: Number(r.realMasukRekening),
                potonganBankEdc: r.potonganBankEdc,
                realMasukUpdatedAt: r.realMasukUpdatedAt || new Date().toISOString()
              };
              changed = true;
            }
          }
        });
        if (changed) {
          mergedKas.sort((a, b) => (b.tanggal || '').localeCompare(a.tanggal || ''));
          saveKasRecords(mergedKas);
        }
      }

      if (data && Array.isArray(data.bankTransactions) && data.bankTransactions.length > 0) {
        const currentBank = getBankTransactions();
        let mergedBank = [...currentBank];
        data.bankTransactions.forEach(t => {
          if (!mergedBank.some(b => b.id === t.id)) {
            mergedBank.push(t);
            changed = true;
          }
        });
        if (changed) {
          mergedBank.sort((a, b) => (b.tanggal || '').localeCompare(a.tanggal || ''));
          saveBankTransactions(mergedBank);
        }
      }

      if (data && data.bankSettings) {
        const curSettings = getBankSettings();
        if (!curSettings.saldoAwal || curSettings.saldoAwal === 0) {
          saveBankSettings(data.bankSettings);
          changed = true;
        }
      }

      if (changed) {
        renderAllViews();
      }
    }
  } catch (err) {
    console.warn('Auto fetch database error:', err);
  }
}

// -------------------------------------------------------------
// TAB SWITCHER
// -------------------------------------------------------------

function switchTab(tabKey) {
  activeTab = tabKey;
  const tabs = [
    { key: 'restok', btn: 'tabBtnRestok', content: 'tabContentRestok', activeColor: 'border-teal-600 text-teal-900' },
    { key: 'penarikan', btn: 'tabBtnPenarikan', content: 'tabContentPenarikan', activeColor: 'border-rose-600 text-rose-900' },
    { key: 'inflow', btn: 'tabBtnInflow', content: 'tabContentInflow', activeColor: 'border-blue-600 text-blue-900' }
  ];

  tabs.forEach(t => {
    const btn = document.getElementById(t.btn);
    const content = document.getElementById(t.content);

    if (t.key === tabKey) {
      btn?.classList.remove('border-transparent', 'text-slate-500');
      btn?.classList.add(...t.activeColor.split(' '), 'font-extrabold');
      content?.classList.remove('hidden');
    } else {
      btn?.classList.remove('border-teal-600', 'text-teal-900', 'border-rose-600', 'text-rose-900', 'border-blue-600', 'text-blue-900', 'font-extrabold');
      btn?.classList.add('border-transparent', 'text-slate-500', 'font-bold');
      content?.classList.add('hidden');
    }
  });
}

// -------------------------------------------------------------
// POPULATE PRINT / PDF CONTAINER (A4 FORMAT)
// -------------------------------------------------------------

function populateBankPrintContainer() {
  const summary = recalculateBankLedger();
  const settings = summary.settings;

  const periodeText = currentPeriodFilter === 'month' && currentSelectedMonth
    ? `Bulan ${formatMonthIndo(currentSelectedMonth)}`
    : (currentPeriodFilter === 'all' ? 'Semua Data' : (currentPeriodFilter === 'this_month' ? 'Bulan Ini' : 'Hari Ini'));

  document.getElementById('printBankInfo').innerText = `Rekening: ${settings.accountName || 'Bank Mandiri'} • Dicetak pada: ${new Date().toLocaleString('id-ID')}`;
  document.getElementById('printPeriodeLabel').innerText = `Filter Periode: ${periodeText}`;
  document.getElementById('printSignOwner').innerText = `( ${settings.ownerName || 'Pemilik / Owner'} )`;

  document.getElementById('printSaldoAwal').innerText = formatRupiah(summary.saldoAwal);
  document.getElementById('printTotalInflow').innerText = `+${formatRupiah(summary.totalEffectiveInflow)}`;
  const elPrintPotNote = document.getElementById('printPotonganBankNote');
  if (elPrintPotNote) {
    elPrintPotNote.innerText = summary.reconciledCount > 0
      ? `Potongan EDC: -${formatRupiah(summary.totalPotonganBank)} (${summary.potonganPct.toFixed(2)}%)`
      : 'Potongan EDC: Rp 0 (Belum diinput)';
  }
  document.getElementById('printTotalOutflow').innerText = `-${formatRupiah(summary.totalOutflowBank)}`;
  document.getElementById('printPerkiraanSaldo').innerText = formatRupiah(summary.perkiraanSaldoBank);

  document.getElementById('printSubtotalRestok').innerText = formatRupiah(summary.totalRestokBahan);
  document.getElementById('printSubtotalPenarikan').innerText = formatRupiah(summary.totalPenarikanLain);
  const elPrintSubPot = document.getElementById('printSubtotalPotonganBank');
  if (elPrintSubPot) {
    elPrintSubPot.innerText = `Total Potongan Bank (EDC): -${formatRupiah(summary.totalPotonganBank)} (${summary.potonganPct.toFixed(2)}%)`;
  }

  // Table Restok
  const tbodyRestok = document.getElementById('printTableRestokBody');
  if (tbodyRestok) {
    if (summary.restokList.length === 0) {
      tbodyRestok.innerHTML = '<tr><td colspan="6" class="p-2 text-center text-slate-400 italic">Tidak ada pengeluaran restok bahan pada periode ini</td></tr>';
    } else {
      tbodyRestok.innerHTML = summary.restokList.map((item, idx) => `
        <tr class="border-b border-slate-200">
          <td class="p-1.5 text-center">${idx + 1}</td>
          <td class="p-1.5 font-bold">${item.tanggal || '-'}</td>
          <td class="p-1.5">${item.supplier || '-'} ${item.nota ? `(${item.nota})` : ''}</td>
          <td class="p-1.5">${item.nama || '-'} (${item.kategori || 'Bahan'})</td>
          <td class="p-1.5 text-right font-bold text-teal-900">${formatRupiah(item.nominal)}</td>
          <td class="p-1.5 text-center font-bold">${item.statusOwner === 'approved' ? '✅ Disetujui' : (item.statusOwner === 'rejected' ? '❌ Ditolak' : '⏳ Menunggu')}</td>
        </tr>
      `).join('');
    }
  }

  // Table Penarikan
  const tbodyPenarikan = document.getElementById('printTablePenarikanBody');
  if (tbodyPenarikan) {
    if (summary.penarikanList.length === 0) {
      tbodyPenarikan.innerHTML = '<tr><td colspan="6" class="p-2 text-center text-slate-400 italic">Tidak ada penarikan keperluan lain pada periode ini</td></tr>';
    } else {
      tbodyPenarikan.innerHTML = summary.penarikanList.map((item, idx) => `
        <tr class="border-b border-slate-200">
          <td class="p-1.5 text-center">${idx + 1}</td>
          <td class="p-1.5 font-bold">${item.tanggal || '-'}</td>
          <td class="p-1.5">${item.kategori || '-'}: ${item.keterangan || '-'}</td>
          <td class="p-1.5">${item.penerima || '-'}</td>
          <td class="p-1.5 text-right font-bold text-rose-900">${formatRupiah(item.nominal)}</td>
          <td class="p-1.5 text-center font-bold">${item.statusOwner === 'approved' ? '✅ Disetujui' : (item.statusOwner === 'rejected' ? '❌ Ditolak' : '⏳ Menunggu')}</td>
        </tr>
      `).join('');
    }
  }

  // Table Inflow & Potongan Bank EDC
  const tbodyInflowPrint = document.getElementById('printTableInflowBody');
  if (tbodyInflowPrint) {
    if (summary.filteredKas.length === 0) {
      tbodyInflowPrint.innerHTML = '<tr><td colspan="7" class="p-2 text-center text-slate-400 italic">Tidak ada data penerimaan non-tunai pada periode ini</td></tr>';
    } else {
      tbodyInflowPrint.innerHTML = summary.filteredKas.map((r, idx) => {
        const m = getRecordInflowMetrics(r);
        const realText = m.hasReal ? formatRupiah(m.realMasuk) : 'Belum diinput';
        const potText = !m.hasReal
          ? '-'
          : (m.potonganBank > 0 ? `-${formatRupiah(m.potonganBank)} (${m.potonganPct.toFixed(2)}%)` : (m.potonganBank < 0 ? `+${formatRupiah(Math.abs(m.potonganBank))}` : 'Rp 0 (Pas)'));
        return `
          <tr class="border-b border-slate-200">
            <td class="p-1.5 text-center">${idx + 1}</td>
            <td class="p-1.5 font-bold">${r.tanggal || '-'}</td>
            <td class="p-1.5 text-right">${formatRupiah(m.tf)}</td>
            <td class="p-1.5 text-right">${formatRupiah(m.edc)}</td>
            <td class="p-1.5 text-right font-bold text-emerald-900">${realText}</td>
            <td class="p-1.5 text-right font-bold text-rose-700">${potText}</td>
            <td class="p-1.5 text-right font-bold">${formatRupiah(m.effectiveInflow)}</td>
          </tr>
        `;
      }).join('');
    }
  }

  // Table Monthly EDC Fee
  const tbodyMonthlyPrint = document.getElementById('printTableMonthlyEdcBody');
  if (tbodyMonthlyPrint) {
    const monthlyList = computeMonthlyInflowSummary(getKasRecords());
    if (monthlyList.length === 0) {
      tbodyMonthlyPrint.innerHTML = '<tr><td colspan="6" class="p-2 text-center text-slate-400 italic">Belum ada data bulanan</td></tr>';
    } else {
      tbodyMonthlyPrint.innerHTML = monthlyList.map(m => `
        <tr class="border-b border-slate-200">
          <td class="p-1.5 font-bold">${m.monthLabel}</td>
          <td class="p-1.5 text-center">${m.reconciledDays} / ${m.totalDays} hr</td>
          <td class="p-1.5 text-right">${formatRupiah(m.totalEdc)}</td>
          <td class="p-1.5 text-right font-bold text-emerald-900">${m.reconciledDays > 0 ? formatRupiah(m.totalRealMasuk) : '-'}</td>
          <td class="p-1.5 text-right font-bold text-rose-700">${m.reconciledDays > 0 ? `-${formatRupiah(m.totalPotonganBank)} (${m.potonganPct.toFixed(2)}%)` : 'Belum diinput'}</td>
          <td class="p-1.5 text-right font-bold">${formatRupiah(m.totalEffectiveInflow)}</td>
        </tr>
      `).join('');
    }
  }

  return summary;
}

// Download PDF
function downloadBankReportAsPdf() {
  populateBankPrintContainer();
  const element = document.getElementById('pdfBankExportContainer');
  const printArea = document.getElementById('printBankArea');
  printArea.classList.remove('hidden');

  const filename = `Laporan_Rekening_Mandiri_Restok_${new Date().toISOString().slice(0, 10)}.pdf`;

  const opt = {
    margin: [10, 10, 10, 10],
    filename: filename,
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true, letterRendering: true },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
  };

  if (window.html2pdf) {
    window.html2pdf().set(opt).from(element).save().then(() => {
      printArea.classList.add('hidden');
    }).catch(err => {
      console.error('PDF error:', err);
      printArea.classList.add('hidden');
      alert('Terjadi kesalahan membuat PDF: ' + err.message);
    });
  } else {
    printArea.classList.add('hidden');
    window.print();
  }
}

// Export to Excel CSV
function exportBankToExcelCSV() {
  const allTxs = getBankTransactions();
  const kasRecords = getKasRecords();
  const settings = getBankSettings();

  const headers = [
    'Tipe Transaksi',
    'Tanggal Pembayaran / Transaksi',
    'Kategori / Supplier',
    'Keterangan / Rincian Bahan',
    'No Nota / Kasir',
    'Transfer Mandiri',
    'Card / EDC',
    'Total Efektif Masuk Bank (+)',
    'Real Masuk Rekening (EDC)',
    'Potongan EDC (Card/EDC - Real)',
    'Pengeluaran Restok (-)',
    'Penarikan Keperluan Lain (-)',
    'Status Validasi / Rekening',
    'Catatan'
  ];

  const rows = [];

  // 1. Inflow dari Kasir (dengan Real Masuk Rekening & Potongan Bank EDC)
  kasRecords.forEach(r => {
    const m = getRecordInflowMetrics(r);
    const statusRek = !m.hasReal
      ? 'Belum Input Real'
      : (m.potonganBank > 0 ? `Potongan EDC (${m.potonganPct.toFixed(2)}%)` : (m.potonganBank === 0 ? 'Sesuai Rekening' : 'Lebih di Bank'));
    rows.push([
      `"Penerimaan Non-Tunai Kasir"`,
      `"${r.tanggal}"`,
      `"Transfer Mandiri + Card EDC"`,
      `"Omset kasir Shop & Drive & Bima Motor"`,
      `"${(r.kasir || 'Kasir').replace(/"/g, '""')}"`,
      m.tf,
      m.edc,
      m.effectiveInflow,
      m.hasReal ? m.realMasuk : '',
      m.hasReal ? m.potonganBank : '',
      0,
      0,
      `"${statusRek}"`,
      `"TF Mandiri: Rp ${m.tf}, EDC: Rp ${m.edc}${m.hasReal ? `, Real Masuk: Rp ${m.realMasuk}, Potongan Bank: Rp ${m.potonganBank}` : ''}"`
    ].join(';'));
  });

  // 2. Restok Bahan & Penarikan
  allTxs.forEach(tx => {
    const isRestok = tx.type === 'restok';
    const statusText = tx.statusOwner === 'approved' ? 'Disetujui Owner' : (tx.statusOwner === 'rejected' ? 'Ditolak' : 'Menunggu Validasi');
    rows.push([
      `"${isRestok ? 'Pengeluaran Restok Bahan' : 'Penarikan Keperluan Lain'}"`,
      `"${tx.tanggal}"`,
      `"${(isRestok ? tx.supplier : tx.kategori || '').replace(/"/g, '""')}"`,
      `"${(isRestok ? tx.nama : tx.keterangan || '').replace(/"/g, '""')}"`,
      `"${(isRestok ? tx.nota || '-' : tx.penerima || '-').replace(/"/g, '""')}"`,
      0,
      0,
      0,
      '',
      '',
      isRestok ? (tx.nominal || 0) : 0,
      !isRestok ? (tx.nominal || 0) : 0,
      `"${statusText}"`,
      `"${(tx.ownerNote || tx.catatan || '').replace(/"/g, '""')}"`
    ].join(';'));
  });

  const csvContent = '\uFEFF' + headers.join(';') + '\n' + rows.join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.setAttribute('href', url);
  link.setAttribute('download', `Rekap_Rekening_Bank_Mandiri_Restok_${new Date().toISOString().slice(0, 10)}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

// -------------------------------------------------------------
// OWNER SECURITY PIN VERIFICATION (PIN: 2209)
// -------------------------------------------------------------
const OWNER_SECURITY_PIN = '2209';
const OWNER_AUTH_SESSION_KEY = 'owner_pin_auth_session';

function setupOwnerSecurityGate() {
  const overlay = document.getElementById('bankSecurityOverlay');
  const form = document.getElementById('directPinForm');
  const inputPin = document.getElementById('inputDirectPin');
  const errEl = document.getElementById('directPinError');
  const keyBtns = document.querySelectorAll('.direct-pin-key-btn');
  const btnClear = document.getElementById('btnDirectPinClear');
  const btnBackspace = document.getElementById('btnDirectPinBackspace');
  const btnLock = document.getElementById('btnLockOwnerSession');

  // Lock / Logout session button in header
  btnLock?.addEventListener('click', () => {
    if (confirm('Kunci akses Owner dan kembali ke Beranda Kas Kecil?')) {
      sessionStorage.removeItem(OWNER_AUTH_SESSION_KEY);
      window.location.href = 'index.html';
    }
  });

  // Kunci sesi otomatis saat navigasi kembali ke halaman Kas Kecil
  document.querySelectorAll('a[href="index.html"]').forEach(link => {
    link.addEventListener('click', () => {
      sessionStorage.removeItem(OWNER_AUTH_SESSION_KEY);
    });
  });

  // Check current session
  const isAuth = sessionStorage.getItem(OWNER_AUTH_SESSION_KEY) === OWNER_SECURITY_PIN;

  if (!isAuth) {
    if (overlay) {
      overlay.classList.remove('hidden');
      setTimeout(() => inputPin?.focus(), 150);
    }
  } else {
    if (overlay) {
      overlay.classList.add('hidden');
    }
  }

  function handleVerifyDirectPin(e) {
    if (e) e.preventDefault();
    if (!inputPin) return;
    const pin = (inputPin.value || '').trim();
    if (pin === OWNER_SECURITY_PIN) {
      sessionStorage.setItem(OWNER_AUTH_SESSION_KEY, OWNER_SECURITY_PIN);
      overlay?.classList.add('hidden');
      if (errEl) errEl.classList.add('hidden');
      inputPin.classList.remove('border-rose-500', 'bg-rose-50/50');
    } else {
      if (errEl) {
        errEl.classList.remove('hidden');
        inputPin.classList.add('border-rose-500', 'bg-rose-50/50');
      }
      inputPin.value = '';
      inputPin.focus();
    }
  }

  keyBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      if (!inputPin) return;
      if (errEl) errEl.classList.add('hidden');
      inputPin.classList.remove('border-rose-500', 'bg-rose-50/50');
      if (inputPin.value.length < 4) {
        inputPin.value += btn.getAttribute('data-val');
        if (inputPin.value.length === 4) {
          handleVerifyDirectPin();
        }
      }
    });
  });

  btnClear?.addEventListener('click', () => {
    if (!inputPin) return;
    inputPin.value = '';
    if (errEl) errEl.classList.add('hidden');
    inputPin.classList.remove('border-rose-500', 'bg-rose-50/50');
    inputPin.focus();
  });

  btnBackspace?.addEventListener('click', () => {
    if (!inputPin) return;
    inputPin.value = inputPin.value.slice(0, -1);
    if (errEl) errEl.classList.add('hidden');
    inputPin.classList.remove('border-rose-500', 'bg-rose-50/50');
    inputPin.focus();
  });

  inputPin?.addEventListener('input', () => {
    inputPin.value = inputPin.value.replace(/[^0-9]/g, '').slice(0, 4);
    if (errEl) errEl.classList.add('hidden');
    inputPin.classList.remove('border-rose-500', 'bg-rose-50/50');
    if (inputPin.value.length === 4) {
      handleVerifyDirectPin();
    }
  });

  form?.addEventListener('submit', handleVerifyDirectPin);
}

// -------------------------------------------------------------
// INITIALIZATION
// -------------------------------------------------------------

document.addEventListener('DOMContentLoaded', () => {
  // Inisialisasi otomatis data ke local storage jika masih kosong
  initBankDataIfEmpty();

  // Check Owner Security Gate first
  setupOwnerSecurityGate();

  // Setup Number Inputs
  setupNumberInput(document.getElementById('inputRestokNominal'));
  setupNumberInput(document.getElementById('inputPenarikanNominal'));
  setupNumberInput(document.getElementById('settingBankSaldoAwal'));

  // Tab Main Switchers
  document.getElementById('tabBtnRestok')?.addEventListener('click', () => switchTab('restok'));
  document.getElementById('tabBtnPenarikan')?.addEventListener('click', () => switchTab('penarikan'));
  document.getElementById('tabBtnInflow')?.addEventListener('click', () => switchTab('inflow'));

  // Period Filter Buttons
  document.querySelectorAll('.btn-filter-period').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.btn-filter-period').forEach(b => {
        b.classList.remove('bg-white', 'text-blue-900', 'shadow-sm');
        b.classList.add('text-slate-600');
      });
      btn.classList.add('bg-white', 'text-blue-900', 'shadow-sm');
      btn.classList.remove('text-slate-600');

      currentPeriodFilter = btn.dataset.period;
      currentSelectedMonth = '';
      const monthSelect = document.getElementById('filterBankMonth');
      if (monthSelect) monthSelect.value = '';
      renderAllViews();
    });
  });

  // Month Filter Dropdown
  document.getElementById('filterBankMonth')?.addEventListener('change', (e) => {
    const val = e.target.value;
    if (val) {
      currentPeriodFilter = 'month';
      currentSelectedMonth = val;
      document.querySelectorAll('.btn-filter-period').forEach(b => {
        b.classList.remove('bg-white', 'text-blue-900', 'shadow-sm');
        b.classList.add('text-slate-600');
      });
      renderAllViews();
    } else {
      selectMonthFilter('');
    }
  });

  // Search & Status Filters
  document.getElementById('filterBankSearch')?.addEventListener('input', (e) => {
    currentSearchQuery = e.target.value;
    renderAllViews();
  });

  document.getElementById('filterOwnerValidation')?.addEventListener('change', (e) => {
    currentOwnerFilter = e.target.value;
    renderAllViews();
  });

  // Buttons to open Modals
  document.getElementById('btnOpenRestokModal')?.addEventListener('click', openAddRestokModal);
  document.getElementById('btnTambahRestokInline')?.addEventListener('click', openAddRestokModal);
  document.getElementById('btnTambahRestokEmpty')?.addEventListener('click', openAddRestokModal);

  document.getElementById('btnOpenPenarikanModal')?.addEventListener('click', openAddPenarikanModal);
  document.getElementById('btnTambahPenarikanInline')?.addEventListener('click', openAddPenarikanModal);
  document.getElementById('btnTambahPenarikanEmpty')?.addEventListener('click', openAddPenarikanModal);

  // Settings Modal
  document.getElementById('btnOpenBankSettings')?.addEventListener('click', openBankSettingsModal);
  document.getElementById('btnSaveBankSettings')?.addEventListener('click', saveBankSettingsFromModal);

  // Close modals buttons
  document.querySelectorAll('.btn-close-modal').forEach(btn => {
    btn.addEventListener('click', () => {
      const modalId = btn.dataset.modal;
      if (modalId) document.getElementById(modalId)?.classList.add('hidden');
    });
  });

  // Form Submit: Restok Bahan
  document.getElementById('formRestok')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const id = document.getElementById('inputRestokId').value || 'RESTOK-' + Date.now();
    const tanggal = document.getElementById('inputRestokTanggal').value;
    const supplier = document.getElementById('inputRestokSupplier').value.trim();
    const kategori = document.getElementById('inputRestokKategori').value;
    const nota = document.getElementById('inputRestokNota').value.trim();
    const nama = document.getElementById('inputRestokNama').value.trim();
    const nominal = parseNumber(document.getElementById('inputRestokNominal').value);
    const statusOwner = document.getElementById('inputRestokStatusOwner').value;

    if (!tanggal || nominal <= 0) {
      showBankToast('Mohon lengkapi tanggal dan nominal pembayaran restok bahan.', 'warning');
      return;
    }

    const allTxs = getBankTransactions();
    const existingIdx = allTxs.findIndex(tx => tx.id === id);

    const record = {
      id,
      type: 'restok',
      tanggal,
      supplier,
      kategori,
      nota,
      nama,
      nominal,
      statusOwner,
      updatedAt: new Date().toISOString()
    };

    if (existingIdx !== -1) {
      record.createdAt = allTxs[existingIdx].createdAt;
      allTxs[existingIdx] = record;
    } else {
      record.createdAt = new Date().toISOString();
      allTxs.unshift(record);
    }

    saveBankTransactions(allTxs);
    syncBankTxToServer(record);
    document.getElementById('modalRestok').classList.add('hidden');
    renderAllViews();
    showBankToast(`Transaksi Restok Bahan berhasil ${existingIdx !== -1 ? 'diperbarui' : 'dicatat'} ke SQL!`, 'success');
  });

  // Form Submit: Penarikan Lain
  document.getElementById('formPenarikan')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const id = document.getElementById('inputPenarikanId').value || 'TARIK-' + Date.now();
    const tanggal = document.getElementById('inputPenarikanTanggal').value;
    const kategori = document.getElementById('inputPenarikanKategori').value;
    const keterangan = document.getElementById('inputPenarikanKeterangan').value.trim();
    const penerima = document.getElementById('inputPenarikanPenerima').value.trim();
    const nominal = parseNumber(document.getElementById('inputPenarikanNominal').value);
    const statusOwner = document.getElementById('inputPenarikanStatusOwner').value;

    if (!tanggal || nominal <= 0) {
      showBankToast('Mohon lengkapi tanggal dan nominal penarikan.', 'warning');
      return;
    }

    const allTxs = getBankTransactions();
    const existingIdx = allTxs.findIndex(tx => tx.id === id);

    const record = {
      id,
      type: 'penarikan',
      tanggal,
      kategori,
      keterangan,
      penerima,
      nominal,
      statusOwner,
      updatedAt: new Date().toISOString()
    };

    if (existingIdx !== -1) {
      record.createdAt = allTxs[existingIdx].createdAt;
      allTxs[existingIdx] = record;
    } else {
      record.createdAt = new Date().toISOString();
      allTxs.unshift(record);
    }

    saveBankTransactions(allTxs);
    syncBankTxToServer(record);
    document.getElementById('modalPenarikan').classList.add('hidden');
    renderAllViews();
    showBankToast(`Transaksi Penarikan Lain berhasil ${existingIdx !== -1 ? 'diperbarui' : 'dicatat'} ke SQL!`, 'success');
  });

  // Owner Validation Modal Action Buttons
  document.getElementById('btnApproveByOwner')?.addEventListener('click', () => processOwnerValidation('approved'));
  document.getElementById('btnRejectByOwner')?.addEventListener('click', () => processOwnerValidation('rejected'));

  // Sync from Kasir button
  document.getElementById('btnSyncFromKasir')?.addEventListener('click', syncFromKasirAndDatabase);

  // PDF & Excel Buttons
  document.getElementById('btnDownloadBankPdf')?.addEventListener('click', downloadBankReportAsPdf);
  document.getElementById('btnExportBankExcel')?.addEventListener('click', exportBankToExcelCSV);

  // Initial render
  renderAllViews();

  // Background auto-sync from central live API / database
  autoFetchDatabaseOnLoad();
});

// Explicitly expose all functions on window for inline onclick & global execution
if (typeof window !== 'undefined') {
  window.openAddRestokModal = openAddRestokModal;
  window.openAddPenarikanModal = openAddPenarikanModal;
  window.openBankSettingsModal = openBankSettingsModal;
  window.saveBankSettingsFromModal = saveBankSettingsFromModal;
  window.closeModal = closeModal;
  window.openEditModal = openEditModal;
  window.editBankTransaction = openEditModal;
  window.deleteTransaction = deleteTransaction;
  window.deleteBankTransaction = deleteTransaction;
  window.openValidationDialog = openValidationDialog;
  window.openOwnerValidationModal = openValidationDialog;
  window.processOwnerValidation = processOwnerValidation;
  window.switchTab = switchTab;
  window.exportBankToExcelCSV = exportBankToExcelCSV;
  window.downloadBankReportAsPdf = downloadBankReportAsPdf;
  window.syncFromKasirAndDatabase = syncFromKasirAndDatabase;
  window.lockOwnerSession = lockOwnerSession;
  window.kunciSesiOwner = lockOwnerSession;
  window.recalculateBankLedger = recalculateBankLedger;
  window.renderAllViews = renderAllViews;
  window.formatRupiah = formatRupiah;
  window.parseNumber = parseNumber;
  window.selectMonthFilter = selectMonthFilter;
  window.saveRealMasukForRecord = saveRealMasukForRecord;
}
