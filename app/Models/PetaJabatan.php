<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PetaJabatan extends Model
{
    protected $table = 'peta_jabatan';

    protected $fillable = [
        'unit_organisasi_id',
        'kedudukan_peta',
        'nama_jabatan',
        'kebutuhan',
        'jenis_jabatan',
        'eselon',
        'jabatan_fungsional',
        'jenjang',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'kebutuhan' => 'integer',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function unitOrganisasi(): BelongsTo
    {
        return $this->belongsTo(UnitOrganisasi::class);
    }

    public function pemetaanJabatan(): HasMany
    {
        return $this->hasMany(PemetaanJabatan::class);
    }

    public function jabatan(): BelongsToMany
    {
        return $this->belongsToMany(Jabatan::class, 'pemetaan_jabatan')
            ->withPivot(['id', 'is_active', 'keterangan'])
            ->withTimestamps();
    }
}
