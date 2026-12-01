<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'app_name',
                'value' => 'E-Bezetting PSDKP Cilacap',
                'group' => 'aplikasi',
                'label' => 'Nama Aplikasi',
                'type' => 'text',
            ],
            [
                'key' => 'app_tagline',
                'value' => 'Sistem Informasi Pengelolaan, Pemetaan & Analisis Bezetting ASN',
                'group' => 'aplikasi',
                'label' => 'Subjudul Aplikasi',
                'type' => 'text',
            ],
            [
                'key' => 'upt_nama',
                'value' => 'Pangkalan Pengawasan Sumber Daya Kelautan dan Perikanan (PSDKP) Cilacap',
                'group' => 'upt',
                'label' => 'Nama UPT',
                'type' => 'text',
            ],
            [
                'key' => 'upt_kementerian',
                'value' => 'Kementerian Kelautan dan Perikanan Republik Indonesia',
                'group' => 'upt',
                'label' => 'Kementerian / Induk Instansi',
                'type' => 'text',
            ],
            [
                'key' => 'upt_alamat',
                'value' => 'Jl. Lingkar Selatan, Tegalkamulyan, Kec. Cilacap Selatan, Kabupaten Cilacap, Jawa Tengah',
                'group' => 'upt',
                'label' => 'Alamat UPT',
                'type' => 'textarea',
            ],
            [
                'key' => 'upt_kepala',
                'value' => 'Kepala Pangkalan PSDKP Cilacap',
                'group' => 'upt',
                'label' => 'Jabatan Penandatangan Laporan',
                'type' => 'text',
            ],
            [
                'key' => 'laporan_ukuran_kertas',
                'value' => 'A4',
                'group' => 'laporan',
                'label' => 'Ukuran Kertas PDF',
                'type' => 'text',
            ],
            [
                'key' => 'laporan_orientasi',
                'value' => 'landscape',
                'group' => 'laporan',
                'label' => 'Orientasi Laporan Bezetting',
                'type' => 'text',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
