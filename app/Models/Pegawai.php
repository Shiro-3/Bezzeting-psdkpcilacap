<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pegawai extends Model
{
    use SoftDeletes;

    protected $table = 'pegawai';

    protected $fillable = [
        'nip',
        'nama_pegawai',
        'golongan',
        'pangkat',
        'tmt_pangkat_golongan',
        'jenis_asn',
        'status',
        'jfu_jft',
        'grade',
        'pendidikan',
        'jurusan_pendidikan',
        'diklat_pengawas_perikanan',
        'lhkpn',
        'polsus_nomor_sertifikat',
        'no_hp',
        'email_aktif',
        'email_kkp',
        'jenis_asn_id',
        'status_kepegawaian_id',
        'pangkat_golongan_id',
        'jenjang_pendidikan_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tmt_pangkat_golongan' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function penempatan(): HasMany
    {
        return $this->hasMany(PenempatanPegawai::class)->orderByDesc('is_current')->orderByDesc('tanggal_mulai');
    }

    public function penempatanAktif(): HasOne
    {
        return $this->hasOne(PenempatanPegawai::class)->where('is_current', true)->latestOfMany();
    }

    public function jenisAsnRef(): BelongsTo
    {
        return $this->belongsTo(JenisAsn::class, 'jenis_asn_id');
    }

    public function statusKepegawaianRef(): BelongsTo
    {
        return $this->belongsTo(StatusKepegawaian::class, 'status_kepegawaian_id');
    }

    public function pangkatGolonganRef(): BelongsTo
    {
        return $this->belongsTo(PangkatGolongan::class, 'pangkat_golongan_id');
    }

    public function jenjangPendidikanRef(): BelongsTo
    {
        return $this->belongsTo(JenjangPendidikan::class, 'jenjang_pendidikan_id');
    }

    public function pegawaiKewenangan(): HasMany
    {
        return $this->hasMany(PegawaiKewenangan::class);
    }

    public function kewenangan(): BelongsToMany
    {
        return $this->belongsToMany(Kewenangan::class, 'pegawai_kewenangan')
            ->withPivot(['id', 'nomor_sk', 'tanggal_sk', 'keterangan'])
            ->withTimestamps();
    }

    public function pengawasPerikanan(): HasOne
    {
        return $this->hasOne(PengawasPerikanan::class);
    }

    public function dataPolsus(): HasOne
    {
        return $this->hasOne(DataPolsus::class);
    }

    public function dataPpns(): HasOne
    {
        return $this->hasOne(DataPpns::class);
    }
}
