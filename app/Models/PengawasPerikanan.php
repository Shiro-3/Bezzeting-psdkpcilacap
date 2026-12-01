<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengawasPerikanan extends Model
{
    protected $table = 'pengawas_perikanan';

    protected $fillable = [
        'pegawai_id',
        'nama_organisasi',
        'kewenangan_id',
        'keterangan',
    ];

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function kewenangan(): BelongsTo
    {
        return $this->belongsTo(Kewenangan::class);
    }
}
