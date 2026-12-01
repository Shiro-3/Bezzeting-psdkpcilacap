<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => Role::SUPER_ADMIN,
                'nama_role' => 'Super Admin',
                'deskripsi' => 'Akses penuh manajemen pengguna, role, pengaturan sistem, dan seluruh data kepegawaian.',
            ],
            [
                'slug' => Role::ADMIN_KEPEGAWAIAN,
                'nama_role' => 'Admin Kepegawaian',
                'deskripsi' => 'Pengelolaan Data ASN, Master Data, Peta Jabatan, Pemetaan, Kewenangan, Impor/Ekspor, dan Laporan.',
            ],
            [
                'slug' => Role::ADMIN_UNIT,
                'nama_role' => 'Admin Unit',
                'deskripsi' => 'Pengelolaan dan pemantauan data kepegawaian lingkup unit kerja yang ditugaskan.',
            ],
            [
                'slug' => Role::PIMPINAN_VIEWER,
                'nama_role' => 'Pimpinan / Viewer',
                'deskripsi' => 'Akses baca Dashboard, Rekapitulasi, Analisis Bezetting, dan Unduh Laporan.',
            ],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(
                ['slug' => $role['slug']],
                [
                    'nama_role' => $role['nama_role'],
                    'deskripsi' => $role['deskripsi'],
                    'is_active' => true,
                ]
            );
        }
    }
}
