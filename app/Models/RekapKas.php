<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RekapKas extends Model
{
    protected $table = 'tbl_rekap_kas';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'tanggal',
        'kasir',
        'saldo_awal',
        'penjualan_shop_drive',
        'penjualan_bima_motor',
        'pemasukan_lain',
        'keterangan_pemasukan_lain',
        'total_pemasukan',
        'transfer_mandiri',
        'card_edc',
        'real_masuk_rekening',
        'potongan_bank_edc',
        'real_masuk_updated_at',
        'penghematan_trade_in',
        'biaya_operasional',
        'total_pengeluaran_kas',
        'sisa_uang_kas_kecil',
        'fisik_riil',
        'selisih',
        'sudah_diambil',
        'status_updated_at',
        'catatan',
    ];

    protected $casts = [
        'saldo_awal' => 'float',
        'penjualan_shop_drive' => 'float',
        'penjualan_bima_motor' => 'float',
        'pemasukan_lain' => 'float',
        'total_pemasukan' => 'float',
        'transfer_mandiri' => 'float',
        'card_edc' => 'float',
        'real_masuk_rekening' => 'float',
        'potongan_bank_edc' => 'float',
        'penghematan_trade_in' => 'float',
        'biaya_operasional' => 'float',
        'total_pengeluaran_kas' => 'float',
        'sisa_uang_kas_kecil' => 'float',
        'fisik_riil' => 'float',
        'selisih' => 'float',
        'sudah_diambil' => 'boolean',
    ];

    public function expenses(): HasMany
    {
        return $this->hasMany(RincianPengeluaran::class, 'rekap_kas_id', 'id')->orderBy('id');
    }

    public function toFrontendArray(): array
    {
        $hasReal = $this->real_masuk_rekening !== null;
        $cardEdc = (float) $this->card_edc;
        $realMasuk = $hasReal ? (float) $this->real_masuk_rekening : null;
        $potonganEdc = $hasReal ? ($cardEdc - $realMasuk) : 0.0;

        $expenses = $this->relationLoaded('expenses')
            ? $this->expenses->map(fn (RincianPengeluaran $e) => [
                'id' => $e->id,
                'desc' => $e->keterangan ?? '',
                'amount' => (float) $e->nominal,
            ])->values()->all()
            : [];

        $tanggal = $this->tanggal instanceof \DateTimeInterface
            ? $this->tanggal->format('Y-m-d')
            : substr((string) $this->tanggal, 0, 10);

        return [
            'id' => $this->id,
            'tanggal' => $tanggal,
            'kasir' => $this->kasir ?? 'Kasir',
            'catatan' => $this->catatan ?? '',
            'saldoAwal' => (float) $this->saldo_awal,
            'penjualanShopDrive' => (float) $this->penjualan_shop_drive,
            'penjualanBimaMotor' => (float) $this->penjualan_bima_motor,
            'pemasukanLain' => (float) $this->pemasukan_lain,
            'keteranganPemasukanLain' => $this->keterangan_pemasukan_lain ?? '',
            'totalPemasukan' => (float) $this->total_pemasukan,
            'transferMandiri' => (float) $this->transfer_mandiri,
            'cardEdc' => $cardEdc,
            'realMasukRekening' => $realMasuk,
            'potonganBankEdc' => $potonganEdc,
            'realMasukUpdatedAt' => $this->real_masuk_updated_at
                ? \Carbon\Carbon::parse($this->real_masuk_updated_at)->toISOString()
                : null,
            'penghematanTradeIn' => (float) $this->penghematan_trade_in,
            'biayaOperasional' => (float) $this->biaya_operasional,
            'totalPengeluaranKas' => (float) $this->total_pengeluaran_kas,
            'sisaUangKasKecil' => (float) $this->sisa_uang_kas_kecil,
            'fisikRiil' => (float) $this->fisik_riil,
            'selisih' => (float) $this->selisih,
            'expenses' => $expenses,
            'sudahDiambil' => (bool) $this->sudah_diambil,
            'statusUpdatedAt' => $this->status_updated_at
                ? \Carbon\Carbon::parse($this->status_updated_at)->toISOString()
                : null,
            'createdAt' => $this->created_at ? $this->created_at->toISOString() : null,
            'updatedAt' => $this->updated_at ? $this->updated_at->toISOString() : null,
        ];
    }
}
