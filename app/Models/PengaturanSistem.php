<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanSistem extends Model
{
    protected $table = 'tbl_pengaturan_sistem';
    protected $primaryKey = 'setting_key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'deskripsi',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::find($key);
        return $row ? $row->setting_value : $default;
    }

    public static function setValue(string $key, mixed $value, ?string $deskripsi = null): void
    {
        static::updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value' => (string) $value,
                'deskripsi' => $deskripsi ?? static::find($key)?->deskripsi,
            ]
        );
    }

    public static function getAppSettings(): array
    {
        $map = static::pluck('setting_value', 'setting_key');
        return [
            'defaultKasir' => $map['default_kasir'] ?? 'Adis Setiawan',
            'defaultModal' => (float) ($map['default_modal'] ?? 0),
            'bengkelName' => $map['bengkel_name'] ?? 'Shop & Drive & Bima Motor',
            'pinOwner' => $map['pin_owner'] ?? '2209',
        ];
    }

    public static function getBankSettings(): array
    {
        $map = static::pluck('setting_value', 'setting_key');
        $saldoAwal = (float) ($map['saldo_awal_rekening'] ?? $map['saldo_bulan_lalu'] ?? 29384422);
        $saldoBulanLalu = (float) ($map['saldo_bulan_lalu'] ?? $saldoAwal);
        return [
            'saldoAwal' => $saldoAwal,
            'saldoBulanLalu' => $saldoBulanLalu,
            'accountName' => $map['rekening_mandiri_name'] ?? 'Bank Mandiri - 1560023250204',
            'ownerName' => $map['owner_name'] ?? 'PT DUTARAYA BERJAYA',
            'bengkelName' => $map['bengkel_name'] ?? 'Shop & Drive & Bima Motor',
        ];
    }
}
