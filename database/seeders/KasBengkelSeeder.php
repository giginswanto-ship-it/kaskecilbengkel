<?php

namespace Database\Seeders;

use App\Models\PengaturanSistem;
use Illuminate\Database\Seeder;

class KasBengkelSeeder extends Seeder
{
    /**
     * Hanya mengisi pengaturan dasar jika belum ada di server (firstOrCreate),
     * tanpa menimpa atau memasukkan data transaksi lokal.
     */
    public function run(): void
    {
        $defaults = [
            'bengkel_name' => ['Shop & Drive & Bima Motor', 'Nama bengkel / unit bisnis'],
            'default_kasir' => ['', 'Nama kasir default'],
            'default_modal' => ['0', 'Modal awal kasir default'],
            'pin_owner' => ['2209', 'PIN verifikasi owner'],
            'rekening_mandiri_name' => ['Rekening Bank Mandiri', 'Nama & nomor rekening operasional'],
            'owner_name' => ['PT DUTARAYA BERJAYA', 'Nama pemilik / perusahaan'],
            'saldo_awal_rekening' => ['0', 'Saldo awal acuan rekening Bank Mandiri'],
            'saldo_bulan_lalu' => ['0', 'Saldo buku rekening bulan lalu'],
        ];

        foreach ($defaults as $key => [$val, $desc]) {
            PengaturanSistem::firstOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $val, 'deskripsi' => $desc]
            );
        }

        $this->command?->info('KasBengkelSeeder selesai: pengaturan dasar siap tanpa menimpa data server.');
    }
}
