<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_rekap_kas', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->date('tanggal')->index('idx_rekap_tanggal');
            $table->string('kasir', 120)->default('Kasir')->index('idx_rekap_kasir');
            $table->decimal('saldo_awal', 15, 2)->default(0);
            $table->decimal('penjualan_shop_drive', 15, 2)->default(0);
            $table->decimal('penjualan_bima_motor', 15, 2)->default(0);
            $table->decimal('pemasukan_lain', 15, 2)->default(0);
            $table->text('keterangan_pemasukan_lain')->nullable();
            $table->decimal('total_pemasukan', 15, 2)->default(0);
            $table->decimal('transfer_mandiri', 15, 2)->default(0);
            $table->decimal('card_edc', 15, 2)->default(0);
            $table->decimal('real_masuk_rekening', 15, 2)->nullable();
            $table->decimal('potongan_bank_edc', 15, 2)->default(0);
            $table->timestamp('real_masuk_updated_at')->nullable();
            $table->decimal('penghematan_trade_in', 15, 2)->default(0);
            $table->decimal('biaya_operasional', 15, 2)->default(0);
            $table->decimal('total_pengeluaran_kas', 15, 2)->default(0);
            $table->decimal('sisa_uang_kas_kecil', 15, 2)->default(0);
            $table->decimal('fisik_riil', 15, 2)->default(0);
            $table->decimal('selisih', 15, 2)->default(0);
            $table->boolean('sudah_diambil')->default(false)->index('idx_rekap_status_diambil');
            $table->timestamp('status_updated_at')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_rekap_kas');
    }
};
