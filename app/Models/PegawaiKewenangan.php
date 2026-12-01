<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiKewenangan extends Model
{
    protected $table = 'pegawai_kewenangan';

    protected $fillable = [
        'pegawai_id',
        'kewenangan_id',
        'nomor_sk',
        'tanggal_sk',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function kewenangan(): BelongsTo
    {
        return $this->belongsTo(Kewenangan::class);
    }
}
