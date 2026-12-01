<?php

namespace Database\Seeders;

use App\Models\JenisAsn;
use App\Models\JenjangPendidikan;
use App\Models\PangkatGolongan;
use App\Models\StatusKepegawaian;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $jenisAsn = [
            ['kode' => 'PNS', 'nama' => 'Pegawai Negeri Sipil', 'is_bezetting_counted' => true],
            ['kode' => 'PPPK', 'nama' => 'Pegawai Pemerintah dengan Perjanjian Kerja', 'is_bezetting_counted' => true],
        ];

        foreach ($jenisAsn as $item) {
            JenisAsn::query()->updateOrCreate(['kode' => $item['kode']], $item + ['is_active' => true]);
        }

        $statuses = [
            ['kode' => 'AKTIF', 'nama' => 'Aktif', 'keterangan' => 'ASN aktif bertugas pada unit kerja'],
            ['kode' => 'TUGAS_BELAJAR', 'nama' => 'Tugas Belajar', 'keterangan' => 'ASN dalam masa tugas belajar'],
            ['kode' => 'CLTN', 'nama' => 'Cuti di Luar Tanggungan Negara', 'keterangan' => 'ASN dalam masa CLTN'],
            ['kode' => 'PENSIUN', 'nama' => 'Pensiun / BUP', 'keterangan' => 'ASN memasuki masa purna tugas'],
        ];

        foreach ($statuses as $item) {
            StatusKepegawaian::query()->updateOrCreate(['kode' => $item['kode']], $item + ['is_active' => true]);
        }

        $pangkatGolongan = [
            ['golongan' => 'I/a', 'pangkat' => 'Juru Muda', 'urutan' => 1],
            ['golongan' => 'I/b', 'pangkat' => 'Juru Muda Tingkat I', 'urutan' => 2],
            ['golongan' => 'I/c', 'pangkat' => 'Juru', 'urutan' => 3],
            ['golongan' => 'I/d', 'pangkat' => 'Juru Tingkat I', 'urutan' => 4],
            ['golongan' => 'II/a', 'pangkat' => 'Pengatur Muda', 'urutan' => 5],
            ['golongan' => 'II/b', 'pangkat' => 'Pengatur Muda Tingkat I', 'urutan' => 6],
            ['golongan' => 'II/c', 'pangkat' => 'Pengatur', 'urutan' => 7],
            ['golongan' => 'II/d', 'pangkat' => 'Pengatur Tingkat I', 'urutan' => 8],
            ['golongan' => 'III/a', 'pangkat' => 'Penata Muda', 'urutan' => 9],
            ['golongan' => 'III/b', 'pangkat' => 'Penata Muda Tingkat I', 'urutan' => 10],
            ['golongan' => 'III/c', 'pangkat' => 'Penata', 'urutan' => 11],
            ['golongan' => 'III/d', 'pangkat' => 'Penata Tingkat I', 'urutan' => 12],
            ['golongan' => 'IV/a', 'pangkat' => 'Pembina', 'urutan' => 13],
            ['golongan' => 'IV/b', 'pangkat' => 'Pembina Tingkat I', 'urutan' => 14],
            ['golongan' => 'IV/c', 'pangkat' => 'Pembina Utama Muda', 'urutan' => 15],
            ['golongan' => 'IV/d', 'pangkat' => 'Pembina Utama Madya', 'urutan' => 16],
            ['golongan' => 'IV/e', 'pangkat' => 'Pembina Utama', 'urutan' => 17],
            ['golongan' => 'V', 'pangkat' => 'PPPK Golongan V', 'urutan' => 25],
            ['golongan' => 'VI', 'pangkat' => 'PPPK Golongan VI', 'urutan' => 26],
            ['golongan' => 'VII', 'pangkat' => 'PPPK Golongan VII', 'urutan' => 27],
            ['golongan' => 'VIII', 'pangkat' => 'PPPK Golongan VIII', 'urutan' => 28],
            ['golongan' => 'IX', 'pangkat' => 'PPPK Golongan IX', 'urutan' => 29],
            ['golongan' => 'X', 'pangkat' => 'PPPK Golongan X', 'urutan' => 30],
            ['golongan' => 'XI', 'pangkat' => 'PPPK Golongan XI', 'urutan' => 31],
            ['golongan' => 'XII', 'pangkat' => 'PPPK Golongan XII', 'urutan' => 32],
        ];

        foreach ($pangkatGolongan as $item) {
            PangkatGolongan::query()->updateOrCreate(['golongan' => $item['golongan']], $item + ['is_active' => true]);
        }

        $pendidikan = [
            ['kode' => 'SD', 'nama' => 'Sekolah Dasar', 'urutan' => 1],
            ['kode' => 'SMP', 'nama' => 'SMP / Sederajat', 'urutan' => 2],
            ['kode' => 'SMA', 'nama' => 'SMA / SMK / Sederajat', 'urutan' => 3],
            ['kode' => 'D-I', 'nama' => 'Diploma I', 'urutan' => 4],
            ['kode' => 'D-II', 'nama' => 'Diploma II', 'urutan' => 5],
            ['kode' => 'D-III', 'nama' => 'Diploma III', 'urutan' => 6],
            ['kode' => 'D-IV', 'nama' => 'Diploma IV', 'urutan' => 7],
            ['kode' => 'S1', 'nama' => 'Sarjana (S1)', 'urutan' => 8],
            ['kode' => 'S2', 'nama' => 'Magister (S2)', 'urutan' => 9],
            ['kode' => 'S3', 'nama' => 'Doktor (S3)', 'urutan' => 10],
        ];

        foreach ($pendidikan as $item) {
            JenjangPendidikan::query()->updateOrCreate(['kode' => $item['kode']], $item + ['is_active' => true]);
        }
    }
}
