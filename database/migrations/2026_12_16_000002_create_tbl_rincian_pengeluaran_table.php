<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tbl_rincian_pengeluaran', function (Blueprint $table) {
            $table->id();
            $table->string('rekap_kas_id', 64)->index('idx_rincian_rekap_id');
            $table->string('keterangan', 255)->default('');
            $table->decimal('nominal', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('rekap_kas_id', 'fk_rincian_rekap_kas')
                ->references('id')
                ->on('tbl_rekap_kas')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_rincian_pengeluaran');
    }
};
