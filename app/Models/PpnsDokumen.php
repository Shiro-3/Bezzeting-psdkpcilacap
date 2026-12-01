<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpnsDokumen extends Model
{
    public const KATEGORI_LIST = [
        'BA Sumpah',
        'Sertifikat',
        'SK KEMENKUMHAM',
        'KTA PPNS',
    ];

    protected $table = 'ppns_dokumen';

    protected $fillable = [
        'data_ppns_id',
        'kategori_dokumen',
        'nama_file_asli',
        'path_file',
        'mime_type',
        'ukuran_file',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'ukuran_file' => 'integer',
        ];
    }

    public function dataPpns(): BelongsTo
    {
        return $this->belongsTo(DataPpns::class, 'data_ppns_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
