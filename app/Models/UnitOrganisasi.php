<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitOrganisasi extends Model
{
    protected $table = 'unit_organisasi';

    protected $fillable = [
        'kode_organisasi',
        'nama_organisasi',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function petaJabatan(): HasMany
    {
        return $this->hasMany(PetaJabatan::class);
    }

    public function pemetaanUnit(): HasMany
    {
        return $this->hasMany(PemetaanUnit::class);
    }

    public function unitKerja(): BelongsToMany
    {
        return $this->belongsToMany(UnitKerja::class, 'pemetaan_unit')
            ->withPivot(['id', 'is_active', 'keterangan'])
            ->withTimestamps();
    }
}
