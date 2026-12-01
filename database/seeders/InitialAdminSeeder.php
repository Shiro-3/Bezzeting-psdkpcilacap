<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialAdminSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Super Administrator',
                'email' => 'superadmin@psdkp-cilacap.go.id',
                'password' => 'PsdkpCilacap#2026',
                'role' => Role::SUPER_ADMIN,
            ],
            [
                'name' => 'Admin Kepegawaian PSDKP',
                'email' => 'kepegawaian@psdkp-cilacap.go.id',
                'password' => 'Kepegawaian#2026',
                'role' => Role::ADMIN_KEPEGAWAIAN,
            ],
            [
                'name' => 'Pimpinan PSDKP Cilacap',
                'email' => 'pimpinan@psdkp-cilacap.go.id',
                'password' => 'Pimpinan#2026',
                'role' => Role::PIMPINAN_VIEWER,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $role = Role::query()->where('slug', $account['role'])->first();
            if ($role) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        }
    }
}
