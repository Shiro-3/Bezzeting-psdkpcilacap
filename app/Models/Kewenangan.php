<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kewenangan extends Model
{
    protected $table = 'kewenangan';

    protected $fillable = [
        'nama_kewenangan',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function pegawaiKewenangan(): HasMany
    {
        return $this->hasMany(PegawaiKewenangan::class);
    }

    public function pegawai(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'pegawai_kewenangan')
            ->withPivot(['id', 'nomor_sk', 'tanggal_sk', 'keterangan'])
            ->withTimestamps();
    }

    public function pengawasPerikanan(): HasMany
    {
        return $this->hasMany(PengawasPerikanan::class);
    }
}
