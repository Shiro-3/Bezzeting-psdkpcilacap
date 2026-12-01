<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemetaanJabatan extends Model
{
    protected $table = 'pemetaan_jabatan';

    protected $fillable = [
        'jabatan_id',
        'peta_jabatan_id',
        'is_active',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function petaJabatan(): BelongsTo
    {
        return $this->belongsTo(PetaJabatan::class);
    }
}
