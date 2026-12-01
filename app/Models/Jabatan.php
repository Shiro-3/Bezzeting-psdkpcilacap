<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    protected $table = 'jabatan';

    protected $fillable = [
        'kode_jabatan',
        'nama_jabatan',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function penempatanPegawai(): HasMany
    {
        return $this->hasMany(PenempatanPegawai::class);
    }

    public function pemetaanJabatan(): HasMany
    {
        return $this->hasMany(PemetaanJabatan::class);
    }

    public function petaJabatan(): BelongsToMany
    {
        return $this->belongsToMany(PetaJabatan::class, 'pemetaan_jabatan')
            ->withPivot(['id', 'is_active', 'keterangan'])
            ->withTimestamps();
    }
}
