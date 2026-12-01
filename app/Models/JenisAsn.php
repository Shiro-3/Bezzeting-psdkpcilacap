<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisAsn extends Model
{
    protected $table = 'jenis_asn';

    protected $fillable = [
        'kode',
        'nama',
        'is_bezetting_counted',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_bezetting_counted' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function pegawai(): HasMany
    {
        return $this->hasMany(Pegawai::class);
    }
}
