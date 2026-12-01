<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitKerja extends Model
{
    protected $table = 'unit_kerja';

    protected $fillable = [
        'kode_unit',
        'nama_unit',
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

    public function penempatanAktif(): HasMany
    {
        return $this->hasMany(PenempatanPegawai::class)->where('is_current', true);
    }

    public function pemetaanUnit(): HasMany
    {
        return $this->hasMany(PemetaanUnit::class);
    }

    public function unitOrganisasi(): BelongsToMany
    {
        return $this->belongsToMany(UnitOrganisasi::class, 'pemetaan_unit')
            ->withPivot(['id', 'is_active', 'keterangan'])
            ->withTimestamps();
    }
}
