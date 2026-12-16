<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RincianPengeluaran extends Model
{
    protected $table = 'tbl_rincian_pengeluaran';

    protected $fillable = [
        'rekap_kas_id',
        'keterangan',
        'nominal',
    ];

    protected $casts = [
        'nominal' => 'float',
    ];

    public function rekapKas(): BelongsTo
    {
        return $this->belongsTo(RekapKas::class, 'rekap_kas_id', 'id');
    }
}
