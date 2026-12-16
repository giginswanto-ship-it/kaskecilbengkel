<?php

namespace Database\Seeders;

use App\Models\PengaturanSistem;
use App\Models\RekapKas;
use App\Models\RincianPengeluaran;
use App\Models\TransaksiBank;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KasBengkelSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = base_path('database_kas_bengkel.json');
        if (!file_exists($jsonPath)) {
            $this->command?->warn("File database_kas_bengkel.json tidak ditemukan di {$jsonPath}.");
            return;
        }

        $data = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($data)) {
            $this->command?->error('Format database_kas_bengkel.json tidak valid.');
            return;
        }

        DB::transaction(function () use ($data) {
            // 1. Seed App & Bank Settings
            $appSettings = $data['appSettings'] ?? [];
            $bankSettings = $data['bankSettings'] ?? [];

            $defaultSettings = [
                'bengkel_name' => [$appSettings['bengkelName'] ?? 'Shop & Drive & Bima Motor', 'Nama bengkel / unit bisnis'],
                'default_kasir' => [$appSettings['defaultKasir'] ?? 'Adis Setiawan', 'Nama kasir default'],
                'default_modal' => [$appSettings['defaultModal'] ?? 0, 'Modal awal kasir default'],
                'pin_owner' => [$appSettings['pinOwner'] ?? '2209', 'PIN verifikasi owner'],
                'rekening_mandiri_name' => [$bankSettings['accountName'] ?? 'Bank Mandiri - 1560023250204', 'Nama & nomor rekening operasional'],
                'owner_name' => [$bankSettings['ownerName'] ?? 'PT DUTARAYA BERJAYA', 'Nama pemilik / perusahaan'],
                'saldo_awal_rekening' => [$bankSettings['saldoAwal'] ?? $bankSettings['saldoBulanLalu'] ?? 29384422, 'Saldo awal acuan rekening Bank Mandiri'],
                'saldo_bulan_lalu' => [$bankSettings['saldoBulanLalu'] ?? $bankSettings['saldoAwal'] ?? 29384422, 'Saldo buku rekening bulan lalu'],
            ];

            foreach ($defaultSettings as $key => [$val, $desc]) {
                PengaturanSistem::updateOrCreate(
                    ['setting_key' => $key],
                    ['setting_value' => (string) $val, 'deskripsi' => $desc]
                );
            }

            // 2. Seed Rekap Kas Harian + Rincian Pengeluaran Operasional
            $records = $data['records'] ?? [];
            foreach ($records as $r) {
                if (empty($r['id']) || empty($r['tanggal'])) {
                    continue;
                }

                $hasReal = isset($r['realMasukRekening']) && $r['realMasukRekening'] !== '' && is_numeric($r['realMasukRekening']);
                $cardEdc = (float) ($r['cardEdc'] ?? 0);
                $realMasuk = $hasReal ? (float) $r['realMasukRekening'] : null;
                $potonganEdc = $hasReal ? ($cardEdc - $realMasuk) : 0.0;

                $rekap = RekapKas::updateOrCreate(
                    ['id' => $r['id']],
                    [
                        'tanggal' => substr((string) $r['tanggal'], 0, 10),
                        'kasir' => $r['kasir'] ?? 'Kasir',
                        'saldo_awal' => (float) ($r['saldoAwal'] ?? 0),
                        'penjualan_shop_drive' => (float) ($r['penjualanShopDrive'] ?? 0),
                        'penjualan_bima_motor' => (float) ($r['penjualanBimaMotor'] ?? 0),
                        'pemasukan_lain' => (float) ($r['pemasukanLain'] ?? 0),
                        'keterangan_pemasukan_lain' => $r['keteranganPemasukanLain'] ?? '',
                        'total_pemasukan' => (float) ($r['totalPemasukan'] ?? 0),
                        'transfer_mandiri' => (float) ($r['transferMandiri'] ?? 0),
                        'card_edc' => $cardEdc,
                        'real_masuk_rekening' => $realMasuk,
                        'potongan_bank_edc' => $potonganEdc,
                        'real_masuk_updated_at' => !empty($r['realMasukUpdatedAt'])
                            ? \Carbon\Carbon::parse($r['realMasukUpdatedAt'])
                            : null,
                        'penghematan_trade_in' => (float) ($r['penghematanTradeIn'] ?? 0),
                        'biaya_operasional' => (float) ($r['biayaOperasional'] ?? 0),
                        'total_pengeluaran_kas' => (float) ($r['totalPengeluaranKas'] ?? 0),
                        'sisa_uang_kas_kecil' => (float) ($r['sisaUangKasKecil'] ?? 0),
                        'fisik_riil' => (float) ($r['fisikRiil'] ?? 0),
                        'selisih' => (float) ($r['selisih'] ?? 0),
                        'sudah_diambil' => (bool) ($r['sudahDiambil'] ?? false),
                        'status_updated_at' => !empty($r['statusUpdatedAt'])
                            ? \Carbon\Carbon::parse($r['statusUpdatedAt'])
                            : null,
                        'catatan' => $r['catatan'] ?? '',
                    ]
                );

                // Replace expenses cleanly
                $rekap->expenses()->delete();
                if (!empty($r['expenses']) && is_array($r['expenses'])) {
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
            }

            // 3. Seed Transaksi Bank Mandiri
            $bankTxs = $data['bankTransactions'] ?? [];
            foreach ($bankTxs as $tx) {
                if (empty($tx['id']) || empty($tx['tanggal'])) {
                    continue;
                }

                TransaksiBank::updateOrCreate(
                    ['id' => $tx['id']],
                    [
                        'type' => $tx['type'] ?? 'penarikan',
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
        });

        $this->command?->info(
            'KasBengkelSeeder selesai: ' .
            RekapKas::count() . ' rekap kas, ' .
            RincianPengeluaran::count() . ' rincian biaya operasional, ' .
            TransaksiBank::count() . ' transaksi bank Mandiri.'
        );
    }
}
