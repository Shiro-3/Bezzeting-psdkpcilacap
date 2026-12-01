@extends('layouts.app')

@php
    $isEdit = $petaJabatan->exists;
    $title = $isEdit ? 'Edit Peta Jabatan' : 'Tambah Peta Jabatan';
    $action = $isEdit ? route('peta-jabatan.update', $petaJabatan) : route('peta-jabatan.store');
@endphp

@section('title', $title.' — Master Peta Jabatan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('peta-jabatan.index') }}" class="text-decoration-none">Master Peta Jabatan</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 fw-bold mb-0" style="color: #0f2c59;">{{ $title }}</h1>
    <a href="{{ route('peta-jabatan.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="alert alert-info small" role="note">
    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
    Kolom <strong>Bezetting PNS, Bezetting PPPK, Total Bezetting, dan Indikator +/-</strong> tidak diinput secara manual karena dihitung otomatis oleh sistem dari Data ASN yang telah dipetakan.
</div>

<form action="{{ $action }}" method="POST" class="surface-card p-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label for="unit_organisasi_id" class="form-label fw-semibold">Unit Organisasi <span class="text-danger">*</span></label>
            <select id="unit_organisasi_id" name="unit_organisasi_id" class="form-select" required>
                <option value="">-- Pilih Unit Organisasi --</option>
                @foreach ($unitOrganisasiList as $uo)
                    <option value="{{ $uo->id }}" @selected((string) old('unit_organisasi_id', $petaJabatan->unit_organisasi_id) === (string) $uo->id)>
                        {{ $uo->kode_organisasi }} — {{ $uo->nama_organisasi }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label for="kedudukan_peta" class="form-label fw-semibold">Kedudukan pada Peta Jabatan</label>
            <input type="text" id="kedudukan_peta" name="kedudukan_peta" class="form-control"
                   value="{{ old('kedudukan_peta', $petaJabatan->kedudukan_peta) }}">
        </div>

        <div class="col-md-8">
            <label for="nama_jabatan" class="form-label fw-semibold">Nama Jabatan <span class="text-danger">*</span></label>
            <input type="text" id="nama_jabatan" name="nama_jabatan" class="form-control"
                   value="{{ old('nama_jabatan', $petaJabatan->nama_jabatan) }}" required>
        </div>

        <div class="col-md-4">
            <label for="kebutuhan" class="form-label fw-semibold">Kebutuhan Pegawai <span class="text-danger">*</span></label>
            <input type="number" id="kebutuhan" name="kebutuhan" class="form-control" min="0"
                   value="{{ old('kebutuhan', $petaJabatan->kebutuhan) }}" required>
        </div>

        <div class="col-md-3">
            <label for="jenis_jabatan" class="form-label fw-semibold">Jenis Jabatan</label>
            <input type="text" id="jenis_jabatan" name="jenis_jabatan" class="form-control"
                   value="{{ old('jenis_jabatan', $petaJabatan->jenis_jabatan) }}" placeholder="Struktural / Fungsional / Pelaksana">
        </div>

        <div class="col-md-3">
            <label for="eselon" class="form-label fw-semibold">Eselon</label>
            <input type="text" id="eselon" name="eselon" class="form-control" value="{{ old('eselon', $petaJabatan->eselon) }}">
        </div>

        <div class="col-md-3">
            <label for="jabatan_fungsional" class="form-label fw-semibold">Jabatan Fungsional</label>
            <input type="text" id="jabatan_fungsional" name="jabatan_fungsional" class="form-control"
                   value="{{ old('jabatan_fungsional', $petaJabatan->jabatan_fungsional) }}">
        </div>

        <div class="col-md-3">
            <label for="jenjang" class="form-label fw-semibold">Jenjang</label>
            <input type="text" id="jenjang" name="jenjang" class="form-control" value="{{ old('jenjang', $petaJabatan->jenjang) }}">
        </div>

        <div class="col-md-3">
            <label for="urutan" class="form-label fw-semibold">Urutan Tampil</label>
            <input type="number" id="urutan" name="urutan" class="form-control" min="0" value="{{ old('urutan', $petaJabatan->urutan ?? 0) }}">
        </div>

        <div class="col-md-3 d-flex align-items-end">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                       @checked(old('is_active', $petaJabatan->is_active ?? true))>
                <label class="form-check-label fw-semibold" for="is_active">Aktif pada Peta Jabatan</label>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4">
        <a href="{{ route('peta-jabatan.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-navy">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Peta Jabatan' }}</button>
    </div>
</form>
@endsection
