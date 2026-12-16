<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PengaturanSistem;
use App\Models\RekapKas;
use App\Models\RincianPengeluaran;
use App\Models\TransaksiBank;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class KasApiController extends Controller
{
    public function health(): JsonResponse
    {
        $driver = config('database.default');
        return response()->json([
            'status' => 'OK',
            'framework' => 'Laravel ' . app()->version(),
            'driver' => $driver,
            'database' => config("database.connections.{$driver}.database"),
            'recordsCount' => RekapKas::count(),
            'expensesCount' => RincianPengeluaran::count(),
            'bankTransactionsCount' => TransaksiBank::count(),
        ]);
    }

    public function exportDatabase(): JsonResponse
    {
        $records = RekapKas::with('expenses')
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (RekapKas $r) => $r->toFrontendArray())
            ->values();

        $bankTransactions = TransaksiBank::orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (TransaksiBank $t) => $t->toFrontendArray())
            ->values();

        return response()->json([
            'appName' => 'Monitor Kas Kecil Bengkel',
            'version' => '2.0.0-laravel-sql',
            'driver' => config('database.default'),
            'lastBackup' => now()->toISOString(),
            'appSettings' => PengaturanSistem::getAppSettings(),
            'bankSettings' => PengaturanSistem::getBankSettings(),
            'records' => $records,
            'bankTransactions' => $bankTransactions,
        ]);
    }

    public function restoreDatabase(Request $request): JsonResponse
    {
        $payload = $request->all();

        DB::transaction(function () use ($payload) {
            if (!empty($payload['appSettings']) && is_array($payload['appSettings'])) {
                $this->persistAppSettings($payload['appSettings']);
            }

            if (!empty($payload['bankSettings']) && is_array($payload['bankSettings'])) {
                $this->persistBankSettings($payload['bankSettings']);
            }

            if (isset($payload['records']) && is_array($payload['records'])) {
                foreach ($payload['records'] as $r) {
                    if (!empty($r['tanggal'])) {
                        $this->upsertKasRecord($r);
                    }
                }
            }

            if (isset($payload['bankTransactions']) && is_array($payload['bankTransactions'])) {
                foreach ($payload['bankTransactions'] as $tx) {
                    if (!empty($tx['tanggal'])) {
                        $this->upsertBankTransaction($tx);
                    }
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Database SQL berhasil disinkronkan.',
            'recordsCount' => RekapKas::count(),
            'bankTransactionsCount' => TransaksiBank::count(),
        ]);
    }

    public function listRecords(): JsonResponse
    {
        $records = RekapKas::with('expenses')
            ->orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (RekapKas $r) => $r->toFrontendArray())
            ->values();

        return response()->json($records);
    }

    public function saveRecord(Request $request): JsonResponse
    {
        $payload = $request->all();
        if (empty($payload['tanggal'])) {
            return response()->json(['success' => false, 'error' => 'Tanggal wajib diisi'], 422);
        }

        $rekap = DB::transaction(fn () => $this->upsertKasRecord($payload));
        $rekap->load('expenses');

        return response()->json([
            'success' => true,
            'message' => 'Rekap kas berhasil disimpan ke database SQL.',
            'record' => $rekap->toFrontendArray(),
        ]);
    }

    public function updateRealMasuk(Request $request, string $id): JsonResponse
    {
        $rekap = RekapKas::with('expenses')->find($id);
        if (!$rekap) {
            return response()->json(['success' => false, 'error' => 'Record kas tidak ditemukan'], 404);
        }

        $rawVal = $request->input('realMasukRekening');
        $hasReal = $rawVal !== null && $rawVal !== '' && is_numeric($rawVal);

        if (!$hasReal) {
            $rekap->real_masuk_rekening = null;
            $rekap->potongan_bank_edc = 0;
            $rekap->real_masuk_updated_at = null;
        } else {
            $realVal = max(0, (float) $rawVal);
            $rekap->real_masuk_rekening = $realVal;
            // Rumus: Potongan EDC = Card/EDC - Real Masuk Rekening
            $rekap->potongan_bank_edc = ((float) $rekap->card_edc) - $realVal;
            $rekap->real_masuk_updated_at = now();
        }

        $rekap->save();

        return response()->json([
            'success' => true,
            'message' => 'Real masuk rekening & potongan EDC berhasil diperbarui di SQL.',
            'record' => $rekap->toFrontendArray(),
        ]);
    }

    public function deleteRecord(string $id): JsonResponse
    {
        $deleted = RekapKas::where('id', $id)->delete();
        return response()->json([
            'success' => true,
            'deleted' => $deleted > 0,
            'message' => $deleted > 0 ? 'Data kas berhasil dihapus dari SQL.' : 'Data tidak ditemukan.',
        ]);
    }

    public function clearRecords(): JsonResponse
    {
        DB::transaction(function () {
            RincianPengeluaran::query()->delete();
            RekapKas::query()->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Seluruh riwayat kas berhasil dibersihkan dari SQL.',
        ]);
    }

    public function listBank(): JsonResponse
    {
        $txs = TransaksiBank::orderByDesc('tanggal')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (TransaksiBank $t) => $t->toFrontendArray())
            ->values();

        return response()->json([
            'bankTransactions' => $txs,
            'bankSettings' => PengaturanSistem::getBankSettings(),
        ]);
    }

    public function saveBank(Request $request): JsonResponse
    {
        $payload = $request->all();
        $action = $payload['action'] ?? null;

        $savedTx = null;

        DB::transaction(function () use ($payload, $action, &$savedTx) {
            if ($action === 'saveTransaction' && !empty($payload['transaction'])) {
                $savedTx = $this->upsertBankTransaction($payload['transaction']);
            } elseif ($action === 'saveSettings' && !empty($payload['settings'])) {
                $this->persistBankSettings($payload['settings']);
            } elseif ($action === 'validateTransaction' && !empty($payload['id'])) {
                $tx = TransaksiBank::find($payload['id']);
                if ($tx) {
                    $tx->status_owner = $payload['statusOwner'] ?? $tx->status_owner;
                    $tx->owner_note = $payload['ownerNote'] ?? $tx->owner_note;
                    $tx->validated_at = now();
                    $tx->validated_by = $payload['validatedBy'] ?? 'Owner';
                    $tx->save();
                    $savedTx = $tx;
                }
            } elseif (isset($payload['bankTransactions']) && is_array($payload['bankTransactions'])) {
                foreach ($payload['bankTransactions'] as $tx) {
                    if (!empty($tx['tanggal'])) {
                        $this->upsertBankTransaction($tx);
                    }
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Data rekening bank berhasil disimpan ke SQL.',
            'transaction' => $savedTx ? $savedTx->toFrontendArray() : null,
            'bankSettings' => PengaturanSistem::getBankSettings(),
        ]);
    }

    public function deleteBank(string $id): JsonResponse
    {
        $deleted = TransaksiBank::where('id', $id)->delete();
        return response()->json([
            'success' => true,
            'deleted' => $deleted > 0,
            'message' => $deleted > 0 ? 'Transaksi bank berhasil dihapus dari SQL.' : 'Transaksi tidak ditemukan.',
        ]);
    }

    public function saveAppSettings(Request $request): JsonResponse
    {
        $settings = $request->input('settings', $request->all());
        $this->persistAppSettings($settings);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan sistem berhasil disimpan ke SQL.',
            'appSettings' => PengaturanSistem::getAppSettings(),
        ]);
    }

    public function downloadSql(): Response
    {
        $records = RekapKas::with('expenses')->orderByDesc('tanggal')->get();
        $bankTxs = TransaksiBank::orderByDesc('tanggal')->get();
        $appSettings = PengaturanSistem::getAppSettings();
        $bankSettings = PengaturanSistem::getBankSettings();
        $now = now()->toISOString();

        $esc = fn ($v) => $v === null ? 'NULL' : "'" . str_replace(["\\", "'"], ["\\\\", "''"], (string) $v) . "'";

        $sql = "-- ============================================================================\n";
        $sql .= "-- SQL DUMP LIVE LARAVEL: MONITOR KAS KECIL BENGKEL\n";
        $sql .= "-- Entitas Bisnis : {$appSettings['bengkelName']} / {$bankSettings['ownerName']}\n";
        $sql .= "-- Tanggal Ekspor : {$now}\n";
        $sql .= "-- Total Record   : {$records->count()} Kas Harian | {$bankTxs->count()} Transaksi Bank\n";
        $sql .= "-- ============================================================================\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

        $sql .= "DROP TABLE IF EXISTS tbl_rincian_pengeluaran;\n";
        $sql .= "DROP TABLE IF EXISTS tbl_rekap_kas;\n";
        $sql .= "CREATE TABLE tbl_rekap_kas (\n";
        $sql .= "  id VARCHAR(64) NOT NULL PRIMARY KEY,\n";
        $sql .= "  tanggal DATE NOT NULL,\n";
        $sql .= "  kasir VARCHAR(120) NOT NULL,\n";
        $sql .= "  saldo_awal DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  penjualan_shop_drive DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  penjualan_bima_motor DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  pemasukan_lain DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  keterangan_pemasukan_lain TEXT DEFAULT NULL,\n";
        $sql .= "  total_pemasukan DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  transfer_mandiri DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  card_edc DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  real_masuk_rekening DECIMAL(15, 2) DEFAULT NULL,\n";
        $sql .= "  potongan_bank_edc DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  penghematan_trade_in DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  biaya_operasional DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  total_pengeluaran_kas DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  sisa_uang_kas_kecil DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  fisik_riil DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  selisih DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  sudah_diambil TINYINT(1) NOT NULL DEFAULT 0,\n";
        $sql .= "  catatan TEXT DEFAULT NULL,\n";
        $sql .= "  created_at DATETIME DEFAULT CURRENT_TIMESTAMP\n";
        $sql .= ");\n\n";

        $sql .= "CREATE TABLE tbl_rincian_pengeluaran (\n";
        $sql .= "  id BIGINT AUTO_INCREMENT PRIMARY KEY,\n";
        $sql .= "  rekap_kas_id VARCHAR(64) NOT NULL,\n";
        $sql .= "  keterangan VARCHAR(255) NOT NULL,\n";
        $sql .= "  nominal DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  FOREIGN KEY (rekap_kas_id) REFERENCES tbl_rekap_kas(id) ON DELETE CASCADE\n";
        $sql .= ");\n\n";

        $sql .= "DROP TABLE IF EXISTS tbl_transaksi_bank;\n";
        $sql .= "CREATE TABLE tbl_transaksi_bank (\n";
        $sql .= "  id VARCHAR(64) NOT NULL PRIMARY KEY,\n";
        $sql .= "  type VARCHAR(20) NOT NULL,\n";
        $sql .= "  tanggal DATE NOT NULL,\n";
        $sql .= "  supplier VARCHAR(150) DEFAULT NULL,\n";
        $sql .= "  kategori VARCHAR(120) DEFAULT NULL,\n";
        $sql .= "  nota VARCHAR(120) DEFAULT NULL,\n";
        $sql .= "  nama VARCHAR(200) DEFAULT NULL,\n";
        $sql .= "  keterangan TEXT DEFAULT NULL,\n";
        $sql .= "  penerima VARCHAR(150) DEFAULT NULL,\n";
        $sql .= "  nominal DECIMAL(15, 2) NOT NULL DEFAULT 0.00,\n";
        $sql .= "  status_owner VARCHAR(20) NOT NULL DEFAULT 'pending',\n";
        $sql .= "  owner_note TEXT DEFAULT NULL\n";
        $sql .= ");\n\n";

        if ($records->isNotEmpty()) {
            $sql .= "INSERT INTO tbl_rekap_kas (id, tanggal, kasir, saldo_awal, penjualan_shop_drive, penjualan_bima_motor, pemasukan_lain, keterangan_pemasukan_lain, total_pemasukan, transfer_mandiri, card_edc, real_masuk_rekening, potongan_bank_edc, penghematan_trade_in, biaya_operasional, total_pengeluaran_kas, sisa_uang_kas_kecil, fisik_riil, selisih, sudah_diambil, catatan) VALUES\n";
            $rows = [];
            $expRows = [];
            foreach ($records as $r) {
                $hasReal = $r->real_masuk_rekening !== null;
                $realSql = $hasReal ? (float) $r->real_masuk_rekening : 'NULL';
                $potSql = $hasReal ? ((float) $r->card_edc - (float) $r->real_masuk_rekening) : 0;
                $rows[] = sprintf(
                    '(%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %d, %s)',
                    $esc($r->id), $esc(substr((string) $r->tanggal, 0, 10)), $esc($r->kasir),
                    (float) $r->saldo_awal, (float) $r->penjualan_shop_drive, (float) $r->penjualan_bima_motor,
                    (float) $r->pemasukan_lain, $esc($r->keterangan_pemasukan_lain ?? ''),
                    (float) $r->total_pemasukan, (float) $r->transfer_mandiri, (float) $r->card_edc,
                    $realSql, $potSql, (float) $r->penghematan_trade_in, (float) $r->biaya_operasional,
                    (float) $r->total_pengeluaran_kas, (float) $r->sisa_uang_kas_kecil,
                    (float) $r->fisik_riil, (float) $r->selisih, $r->sudah_diambil ? 1 : 0,
                    $esc($r->catatan ?? '')
                );
                foreach ($r->expenses as $e) {
                    $expRows[] = sprintf('(%s, %s, %s)', $esc($r->id), $esc($e->keterangan ?? ''), (float) $e->nominal);
                }
            }
            $sql .= implode(",\n", $rows) . ";\n\n";

            if (!empty($expRows)) {
                $sql .= "INSERT INTO tbl_rincian_pengeluaran (rekap_kas_id, keterangan, nominal) VALUES\n";
                $sql .= implode(",\n", $expRows) . ";\n\n";
            }
        }

        if ($bankTxs->isNotEmpty()) {
            $sql .= "INSERT INTO tbl_transaksi_bank (id, type, tanggal, supplier, kategori, nota, nama, keterangan, penerima, nominal, status_owner, owner_note) VALUES\n";
            $bRows = [];
            foreach ($bankTxs as $tx) {
                $bRows[] = sprintf(
                    '(%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)',
                    $esc($tx->id), $esc($tx->type), $esc(substr((string) $tx->tanggal, 0, 10)),
                    $esc($tx->supplier), $esc($tx->kategori), $esc($tx->nota),
                    $esc($tx->nama), $esc($tx->keterangan), $esc($tx->penerima),
                    (float) $tx->nominal, $esc($tx->status_owner), $esc($tx->owner_note)
                );
            }
            $sql .= implode(",\n", $bRows) . ";\n\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        $filename = 'Database_Kas_Bengkel_SQL_' . now()->format('Y-m-d') . '.sql';
        return response($sql, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function upsertKasRecord(array $r): RekapKas
    {
        $tanggal = substr((string) $r['tanggal'], 0, 10);
        $kasir = $r['kasir'] ?? 'Kasir';

        $existing = null;
        if (!empty($r['id'])) {
            $existing = RekapKas::find($r['id']);
        }
        if (!$existing) {
            $existing = RekapKas::where('tanggal', $tanggal)->where('kasir', $kasir)->first();
        }

        $id = $existing?->id ?? ($r['id'] ?? ('REC-' . str_replace('-', '', $tanggal) . '-' . substr((string) round(microtime(true) * 1000), -4)));

        $cardEdc = (float) ($r['cardEdc'] ?? $existing?->card_edc ?? 0);

        // Handle realMasukRekening: preserve existing if key not provided in payload
        if (array_key_exists('realMasukRekening', $r)) {
            $rawReal = $r['realMasukRekening'];
            $hasReal = $rawReal !== null && $rawReal !== '' && is_numeric($rawReal);
            $realMasuk = $hasReal ? max(0, (float) $rawReal) : null;
            $realUpdatedAt = $hasReal
                ? (!empty($r['realMasukUpdatedAt']) ? \Carbon\Carbon::parse($r['realMasukUpdatedAt']) : now())
                : null;
        } else {
            $realMasuk = $existing?->real_masuk_rekening;
            $realUpdatedAt = $existing?->real_masuk_updated_at;
        }

        $potonganEdc = $realMasuk !== null ? ($cardEdc - (float) $realMasuk) : 0.0;

        $rekap = RekapKas::updateOrCreate(
            ['id' => $id],
            [
                'tanggal' => $tanggal,
                'kasir' => $kasir,
                'saldo_awal' => (float) ($r['saldoAwal'] ?? $existing?->saldo_awal ?? 0),
                'penjualan_shop_drive' => (float) ($r['penjualanShopDrive'] ?? $existing?->penjualan_shop_drive ?? 0),
                'penjualan_bima_motor' => (float) ($r['penjualanBimaMotor'] ?? $existing?->penjualan_bima_motor ?? 0),
                'pemasukan_lain' => (float) ($r['pemasukanLain'] ?? $existing?->pemasukan_lain ?? 0),
                'keterangan_pemasukan_lain' => $r['keteranganPemasukanLain'] ?? $existing?->keterangan_pemasukan_lain ?? '',
                'total_pemasukan' => (float) ($r['totalPemasukan'] ?? $existing?->total_pemasukan ?? 0),
                'transfer_mandiri' => (float) ($r['transferMandiri'] ?? $existing?->transfer_mandiri ?? 0),
                'card_edc' => $cardEdc,
                'real_masuk_rekening' => $realMasuk,
                'potongan_bank_edc' => $potonganEdc,
                'real_masuk_updated_at' => $realUpdatedAt,
                'penghematan_trade_in' => (float) ($r['penghematanTradeIn'] ?? $existing?->penghematan_trade_in ?? 0),
                'biaya_operasional' => (float) ($r['biayaOperasional'] ?? $existing?->biaya_operasional ?? 0),
                'total_pengeluaran_kas' => (float) ($r['totalPengeluaranKas'] ?? $existing?->total_pengeluaran_kas ?? 0),
                'sisa_uang_kas_kecil' => (float) ($r['sisaUangKasKecil'] ?? $existing?->sisa_uang_kas_kecil ?? 0),
                'fisik_riil' => (float) ($r['fisikRiil'] ?? $existing?->fisik_riil ?? 0),
                'selisih' => (float) ($r['selisih'] ?? $existing?->selisih ?? 0),
                'sudah_diambil' => array_key_exists('sudahDiambil', $r)
                    ? (bool) $r['sudahDiambil']
                    : (bool) ($existing?->sudah_diambil ?? false),
                'status_updated_at' => !empty($r['statusUpdatedAt'])
                    ? \Carbon\Carbon::parse($r['statusUpdatedAt'])
                    : $existing?->status_updated_at,
                'catatan' => $r['catatan'] ?? $existing?->catatan ?? '',
            ]
        );

        if (isset($r['expenses']) && is_array($r['expenses'])) {
            $rekap->expenses()->delete();
            foreach ($r['expenses'] as $exp) {
                $desc = $exp['desc'] ?? $exp['keterangan'] ?? $exp['nama'] ?? '';
                $amount = (float) ($exp['amount'] ?? $exp['nominal'] ?? 0);
                if ($desc !== '' || $amount != 0.0) {
                    RincianPengeluaran::create([
                        'rekap_kas_id' => $rekap->id,
                        'keterangan' => $desc,
                        'nominal' => $amount,
                    ]);
                }
            }
        }

        return $rekap;
    }

    private function upsertBankTransaction(array $tx): TransaksiBank
    {
        $type = $tx['type'] ?? 'penarikan';
        $prefix = $type === 'restok' ? 'RESTOK-' : 'TARIK-';
        $id = !empty($tx['id']) ? $tx['id'] : ($prefix . round(microtime(true) * 1000));

        return TransaksiBank::updateOrCreate(
            ['id' => $id],
            [
                'type' => $type,
                'tanggal' => substr((string) $tx['tanggal'], 0, 10),
                'supplier' => $tx['supplier'] ?? null,
                'kategori' => $tx['kategori'] ?? null,
                'nota' => $tx['nota'] ?? null,
                'nama' => $tx['nama'] ?? null,
                'keterangan' => $tx['keterangan'] ?? null,
                'penerima' => $tx['penerima'] ?? null,
                'nominal' => (float) ($tx['nominal'] ?? 0),
                'status_owner' => $tx['statusOwner'] ?? 'pending',
                'owner_note' => $tx['ownerNote'] ?? null,
                'validated_at' => !empty($tx['validatedAt'])
                    ? \Carbon\Carbon::parse($tx['validatedAt'])
                    : null,
                'validated_by' => $tx['validatedBy'] ?? null,
                'catatan' => $tx['catatan'] ?? null,
            ]
        );
    }

    private function persistAppSettings(array $settings): void
    {
        if (array_key_exists('bengkelName', $settings)) {
            PengaturanSistem::setValue('bengkel_name', $settings['bengkelName'], 'Nama bengkel / unit bisnis');
        }
        if (array_key_exists('defaultKasir', $settings)) {
            PengaturanSistem::setValue('default_kasir', $settings['defaultKasir'], 'Nama kasir default');
        }
        if (array_key_exists('defaultModal', $settings)) {
            PengaturanSistem::setValue('default_modal', (float) $settings['defaultModal'], 'Modal awal kasir default');
        }
        if (array_key_exists('pinOwner', $settings)) {
            PengaturanSistem::setValue('pin_owner', $settings['pinOwner'], 'PIN verifikasi owner');
        }
    }

    private function persistBankSettings(array $settings): void
    {
        if (array_key_exists('saldoAwal', $settings)) {
            PengaturanSistem::setValue('saldo_awal_rekening', (float) $settings['saldoAwal'], 'Saldo awal acuan rekening Bank Mandiri');
        }
        if (array_key_exists('saldoBulanLalu', $settings)) {
            PengaturanSistem::setValue('saldo_bulan_lalu', (float) $settings['saldoBulanLalu'], 'Saldo buku rekening bulan lalu');
        }
        if (array_key_exists('accountName', $settings)) {
            PengaturanSistem::setValue('rekening_mandiri_name', $settings['accountName'], 'Nama & nomor rekening operasional');
        }
        if (array_key_exists('ownerName', $settings)) {
            PengaturanSistem::setValue('owner_name', $settings['ownerName'], 'Nama pemilik / perusahaan');
        }
    }
}
