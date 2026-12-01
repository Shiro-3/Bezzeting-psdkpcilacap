@extends('layouts.app')

@section('title', 'Pengaturan Sistem — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Pengaturan Sistem</li>
@endsection

@section('content')
@php $activeTab = request('tab', 'general'); @endphp

<div class="mb-3">
    <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Pengaturan Sistem, Pengguna &amp; Audit Log</h1>
    <p class="text-muted small mb-0">Konfigurasi profil aplikasi, identitas UPT PSDKP Cilacap, akun pengguna, role RBAC, dan riwayat perubahan data.</p>
</div>

<div class="surface-card" data-ebz-tabs>
    <div role="tablist" aria-label="Menu Pengaturan" class="ebz-tablist">
        <button type="button" role="tab" id="tab-general" data-panel="panel-general" class="ebz-tab" aria-selected="{{ $activeTab === 'general' ? 'true' : 'false' }}" tabindex="{{ $activeTab === 'general' ? '0' : '-1' }}">Profil &amp; Identitas UPT</button>
        <button type="button" role="tab" id="tab-users" data-panel="panel-users" class="ebz-tab" aria-selected="{{ $activeTab === 'users' ? 'true' : 'false' }}" tabindex="{{ $activeTab === 'users' ? '0' : '-1' }}">Pengelolaan Pengguna</button>
        <button type="button" role="tab" id="tab-roles" data-panel="panel-roles" class="ebz-tab" aria-selected="{{ $activeTab === 'roles' ? 'true' : 'false' }}" tabindex="{{ $activeTab === 'roles' ? '0' : '-1' }}">Pengelolaan Role</button>
        <button type="button" role="tab" id="tab-audit" data-panel="panel-audit" class="ebz-tab" aria-selected="{{ $activeTab === 'audit' ? 'true' : 'false' }}" tabindex="{{ $activeTab === 'audit' ? '0' : '-1' }}">Audit Log</button>
    </div>

    <div role="tabpanel" id="panel-general" aria-labelledby="tab-general" @if ($activeTab !== 'general') hidden="until-found" @endif>
        <form action="{{ route('settings.update') }}" method="POST" class="p-4">
            @csrf @method('PUT')
            <div class="row g-3">
                @foreach ($settings as $setting)
                    <div class="col-md-6">
                        <label for="set-{{ $setting->key }}" class="form-label small fw-semibold">{{ $setting->label }} <span class="text-muted">({{ $setting->group }})</span></label>
                        @if ($setting->type === 'textarea')
                            <textarea id="set-{{ $setting->key }}" name="settings[{{ $setting->key }}]" class="form-control form-control-sm" rows="2">{{ $setting->value }}</textarea>
                        @else
                            <input type="text" id="set-{{ $setting->key }}" name="settings[{{ $setting->key }}]" class="form-control form-control-sm" value="{{ $setting->value }}">
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-4 text-end">
                <button type="submit" class="btn btn-navy btn-sm">Simpan Pengaturan</button>
            </div>
        </form>
    </div>

    <div role="tabpanel" id="panel-users" aria-labelledby="tab-users" @if ($activeTab !== 'users') hidden="until-found" @endif>
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Daftar Akun Pengguna</h2>
                <button type="button" class="btn btn-navy btn-sm" data-dialog-open="user-create-dialog">Tambah Pengguna</button>
            </div>

            <div tabindex="0" role="region" aria-label="Tabel Pengguna" class="table-wrapper">
                <table>
                    <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Unit Kerja</th>
                        <th class="text-center">Status</th>
                        <th>Login Terakhir</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $u)
                        @php
                            $uPayload = [
                                'name' => $u->name,
                                'email' => $u->email,
                                'role_id' => $u->roles->first()?->id,
                                'unit_kerja_id' => $u->unit_kerja_id,
                                'is_active' => $u->is_active,
                            ];
                        @endphp
                        <tr>
                            <th scope="row" class="fw-semibold">{{ $u->name }}</th>
                            <td>{{ $u->email }}</td>
                            <td><x-status-badge variant="primary" :text="$u->primaryRoleLabel()" /></td>
                            <td>{{ $u->unitKerja?->nama_unit ?? 'Semua Unit' }}</td>
                            <td class="text-center">
                                <x-status-badge :variant="$u->is_active ? 'success' : 'secondary'" :text="$u->is_active ? 'Aktif' : 'Nonaktif'" />
                            </td>
                            <td class="small text-muted">{{ $u->last_login_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-edit-modal="user-edit-dialog"
                                        data-action="{{ route('settings.users.update', $u) }}"
                                        data-payload='@json($uPayload)'>Edit</button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div role="tabpanel" id="panel-roles" aria-labelledby="tab-roles" @if ($activeTab !== 'roles') hidden="until-found" @endif>
        <div class="p-4">
            <h2 class="h6 fw-bold mb-3">Role &amp; Hak Akses Sistem (RBAC)</h2>
            <div class="row g-3">
                @foreach ($roles as $role)
                    <div class="col-md-6">
                        <form action="{{ route('settings.roles.update', $role) }}" method="POST" class="border rounded p-3">
                            @csrf @method('PUT')
                            <div class="small text-muted font-monospace mb-1">Slug: {{ $role->slug }}</div>
                            <div class="mb-2">
                                <label for="role-name-{{ $role->id }}" class="form-label small fw-semibold">Nama Role</label>
                                <input type="text" id="role-name-{{ $role->id }}" name="nama_role" class="form-control form-control-sm" value="{{ $role->nama_role }}" required>
                            </div>
                            <div class="mb-2">
                                <label for="role-desc-{{ $role->id }}" class="form-label small fw-semibold">Deskripsi</label>
                                <input type="text" id="role-desc-{{ $role->id }}" name="deskripsi" class="form-control form-control-sm" value="{{ $role->deskripsi }}">
                            </div>
                            <div class="text-end">
                                <button type="submit" class="btn btn-outline-primary btn-sm">Simpan Role</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div role="tabpanel" id="panel-audit" aria-labelledby="tab-audit" @if ($activeTab !== 'audit') hidden="until-found" @endif>
        <div class="p-4">
            <h2 class="h6 fw-bold mb-3">Audit Log Perubahan Data Penting</h2>
            @if ($auditLogs->isEmpty())
                <x-empty-state title="Belum ada aktivitas audit" description="Aktivitas perubahan data penting akan tercatat otomatis." />
            @else
                <div tabindex="0" role="region" aria-label="Tabel Audit Log" class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>IP</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($auditLogs as $log)
                            <tr>
                                <td class="small text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="small fw-semibold">{{ $log->user?->name ?? 'Sistem' }}</td>
                                <td><span class="badge text-bg-light border font-monospace">{{ $log->action }}</span></td>
                                <td class="small">{{ $log->description }}</td>
                                <td class="small font-monospace">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $auditLogs->appends(['tab' => 'audit'])->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
</div>

<dialog id="user-create-dialog" class="ebz-dialog" aria-labelledby="uc-title" closedby="any">
    <form action="{{ route('settings.users.store') }}" method="POST" class="p-4">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="uc-title" class="h5 fw-bold mb-0">Tambah Pengguna</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="uc-name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" id="uc-name" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="uc-email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
            <input type="email" id="uc-email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="uc-pass" class="form-label fw-semibold">Kata Sandi (min 8 karakter) <span class="text-danger">*</span></label>
            <input type="password" id="uc-pass" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
        </div>
        <div class="mb-3">
            <label for="uc-role" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
            <select id="uc-role" name="role_id" class="form-select" required>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}">{{ $r->nama_role }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="uc-uk" class="form-label fw-semibold">Unit Kerja (Opsional untuk Admin Unit)</label>
            <select id="uc-uk" name="unit_kerja_id" class="form-select">
                <option value="">-- Semua Unit --</option>
                @foreach ($unitKerjaList as $uk)
                    <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="uc-active" name="is_active" value="1" checked>
            <label class="form-check-label" for="uc-active">Aktif</label>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="user-edit-dialog" class="ebz-dialog" aria-labelledby="ue-title" closedby="any">
    <form action="" method="POST" class="p-4">
        @csrf @method('PUT')
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="ue-title" class="h5 fw-bold mb-0">Edit Pengguna</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="ue-name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" id="ue-name" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="ue-email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
            <input type="email" id="ue-email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="ue-pass" class="form-label fw-semibold">Kata Sandi Baru (kosongkan jika tidak diubah)</label>
            <input type="password" id="ue-pass" name="password" class="form-control" minlength="8" autocomplete="new-password">
        </div>
        <div class="mb-3">
            <label for="ue-role" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
            <select id="ue-role" name="role_id" class="form-select" required>
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}">{{ $r->nama_role }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="ue-uk" class="form-label fw-semibold">Unit Kerja</label>
            <select id="ue-uk" name="unit_kerja_id" class="form-select">
                <option value="">-- Semua Unit --</option>
                @foreach ($unitKerjaList as $uk)
                    <option value="{{ $uk->id }}">{{ $uk->nama_unit }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" id="ue-active" name="is_active" value="1">
            <label class="form-check-label" for="ue-active">Aktif</label>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Perbarui</button>
        </div>
    </form>
</dialog>
@endsection
