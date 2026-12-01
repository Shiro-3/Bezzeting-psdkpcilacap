<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataPolsus extends Model
{
    protected $table = 'data_polsus';

    protected $fillable = [
        'pegawai_id',
        'no_kta',
        'tanggal_terbit',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }
}
