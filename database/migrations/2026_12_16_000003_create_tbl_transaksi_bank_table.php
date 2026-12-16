<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_transaksi_bank', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('type', 20)->index('idx_bank_type'); // restok, penarikan, inflow
            $table->date('tanggal')->index('idx_bank_tanggal');
            $table->string('supplier', 150)->nullable();
            $table->string('kategori', 120)->nullable();
            $table->string('nota', 120)->nullable();
            $table->string('nama', 200)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('penerima', 150)->nullable();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->string('status_owner', 20)->default('pending')->index('idx_bank_status'); // approved, pending, rejected
            $table->text('owner_note')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->string('validated_by', 120)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_transaksi_bank');
    }
};
