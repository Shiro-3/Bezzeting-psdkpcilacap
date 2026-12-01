<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataPpns extends Model
{
    protected $table = 'data_ppns';

    protected $fillable = [
        'pegawai_id',
        'instansi',
        'nomor_skep_ppns',
        'tanggal_sk',
        'wilayah_kerja',
        'nomor_kta_ppns',
        'tanggal_kta',
        'masa_berlaku_kta',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'tanggal_kta' => 'date',
            'masa_berlaku_kta' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(PpnsDokumen::class, 'data_ppns_id');
    }

    public function isKtaExpired(): bool
    {
        return $this->masa_berlaku_kta !== null && $this->masa_berlaku_kta->isPast();
    }
}
