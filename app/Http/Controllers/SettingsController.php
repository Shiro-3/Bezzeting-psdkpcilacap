<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $settings = SystemSetting::query()->orderBy('group')->orderBy('id')->get();
        $users = User::query()->with(['roles', 'unitKerja'])->orderBy('name')->get();
        $roles = Role::query()->orderBy('id')->get();
        $unitKerjaList = UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get();
        $auditLogs = AuditLog::query()->with('user')->latest()->paginate(20)->withQueryString();

        return view('settings.index', compact(
            'settings',
            'users',
            'roles',
            'unitKerjaList',
            'auditLogs'
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $settings = SystemSetting::query()->get();
        $input = $request->input('settings', []);

        foreach ($settings as $setting) {
            if (array_key_exists($setting->key, $input)) {
                $setting->update(['value' => $input[$setting->key]]);
            }
        }

        $this->auditLog->record('update_settings', null, 'Memperbarui pengaturan sistem dan identitas UPT');

        return redirect()->route('settings.index')
            ->with('success', 'Pengaturan aplikasi & identitas UPT berhasil disimpan.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'unit_kerja_id' => ['nullable', 'exists:unit_kerja,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'unit_kerja_id' => $validated['unit_kerja_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        $user->roles()->sync([$validated['role_id']]);

        $this->auditLog->record('create_user', $user, "Membuat akun pengguna {$user->email}");

        return redirect()->route('settings.index', ['tab' => 'users'])
            ->with('success', 'Akun pengguna baru berhasil dibuat.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'unit_kerja_id' => ['nullable', 'exists:unit_kerja,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'unit_kerja_id' => $validated['unit_kerja_id'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);
        $user->roles()->sync([$validated['role_id']]);

        $this->auditLog->record('update_user', $user, "Memperbarui akun pengguna {$user->email}");

        return redirect()->route('settings.index', ['tab' => 'users'])
            ->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'nama_role' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ]);

        $role->update($validated);
        $this->auditLog->record('update_role', $role, "Memperbarui deskripsi role {$role->slug}");

        return redirect()->route('settings.index', ['tab' => 'roles'])
            ->with('success', 'Data role berhasil diperbarui.');
    }
}
