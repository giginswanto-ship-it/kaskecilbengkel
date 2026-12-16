<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiBank extends Model
{
    protected $table = 'tbl_transaksi_bank';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'type',
        'tanggal',
        'supplier',
        'kategori',
        'nota',
        'nama',
        'keterangan',
        'penerima',
        'nominal',
        'status_owner',
        'owner_note',
        'validated_at',
        'validated_by',
        'catatan',
    ];

    protected $casts = [
        'nominal' => 'float',
    ];

    public function toFrontendArray(): array
    {
        $tanggal = $this->tanggal instanceof \DateTimeInterface
            ? $this->tanggal->format('Y-m-d')
            : substr((string) $this->tanggal, 0, 10);

        return [
            'id' => $this->id,
            'type' => $this->type,
            'tanggal' => $tanggal,
            'supplier' => $this->supplier ?? '',
            'kategori' => $this->kategori ?? '',
            'nota' => $this->nota ?? '',
            'nama' => $this->nama ?? '',
            'keterangan' => $this->keterangan ?? '',
            'penerima' => $this->penerima ?? '',
            'nominal' => (float) $this->nominal,
            'statusOwner' => $this->status_owner ?? 'pending',
            'ownerNote' => $this->owner_note ?? '',
            'validatedAt' => $this->validated_at
                ? \Carbon\Carbon::parse($this->validated_at)->toISOString()
                : null,
            'validatedBy' => $this->validated_by ?? '',
            'catatan' => $this->catatan ?? '',
            'createdAt' => $this->created_at ? $this->created_at->toISOString() : null,
            'updatedAt' => $this->updated_at ? $this->updated_at->toISOString() : null,
        ];
    }
}
