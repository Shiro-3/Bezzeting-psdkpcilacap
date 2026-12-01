@extends('layouts.app')

@php
    $isEdit = $pegawai->exists;
    $title = $isEdit ? 'Edit Data ASN' : 'Tambah Data ASN';
    $action = $isEdit ? route('pegawai.update', $pegawai) : route('pegawai.store');
@endphp

@section('title', $title.' — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pegawai.index') }}" class="text-decoration-none">Data ASN</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
@endsection

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="h4 fw-bold mb-0" style="color: #0f2c59;">{{ $title }}</h1>
    <a href="{{ route('pegawai.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
    </a>
</div>

<form action="{{ $action }}" method="POST" class="surface-card p-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <fieldset class="mb-4">
        <legend class="h6 fw-bold border-bottom pb-2 mb-3 text-primary">1. Identitas &amp; Kepegawaian</legend>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="nip" class="form-label fw-semibold">NIP <span class="text-danger">*</span></label>
                <input type="text" id="nip" name="nip" class="form-control" inputmode="numeric"
                       value="{{ old('nip', $pegawai->nip) }}" required data-error="nip-err">
                <div id="nip-err" class="field-error-msg">NIP wajib diisi dengan format yang valid.</div>
            </div>
            <div class="col-md-8">
                <label for="nama_pegawai" class="form-label fw-semibold">Nama Pegawai <span class="text-danger">*</span></label>
                <input type="text" id="nama_pegawai" name="nama_pegawai" class="form-control"
                       value="{{ old('nama_pegawai', $pegawai->nama_pegawai) }}" required>
            </div>
            <div class="col-md-3">
                <label for="jenis_asn" class="form-label fw-semibold">Jenis ASN <span class="text-danger">*</span></label>
                <select id="jenis_asn" name="jenis_asn" class="form-select" required>
                    <option value="">-- Pilih --</option>
                    @foreach ($jenisAsnList as $ja)
                        <option value="{{ $ja->kode }}" @selected(old('jenis_asn', $pegawai->jenis_asn) === $ja->kode)>{{ $ja->kode }} — {{ $ja->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label fw-semibold">Status Kepegawaian</label>
                <input type="text" id="status" name="status" class="form-control" list="status-options"
                       value="{{ old('status', $pegawai->status) }}" placeholder="Contoh: Aktif">
                <datalist id="status-options">
                    @foreach ($statusList as $st)
                        <option value="{{ $st->nama }}">
                    @endforeach
                </datalist>
            </div>
            <div class="col-md-3">
                <label for="jfu_jft" class="form-label fw-semibold">JFU / JFT</label>
                <input type="text" id="jfu_jft" name="jfu_jft" class="form-control" value="{{ old('jfu_jft', $pegawai->jfu_jft) }}" placeholder="JFT / JFU / Struktural">
            </div>
            <div class="col-md-3">
                <label for="grade" class="form-label fw-semibold">Grade / Kelas Jabatan</label>
                <input type="text" id="grade" name="grade" class="form-control" value="{{ old('grade', $pegawai->grade) }}">
            </div>
        </div>
    </fieldset>

    <fieldset class="mb-4">
        <legend class="h6 fw-bold border-bottom pb-2 mb-3 text-primary">2. Pangkat, Golongan &amp; Pendidikan</legend>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="golongan" class="form-label fw-semibold">Golongan</label>
                <input type="text" id="golongan" name="golongan" class="form-control" list="golongan-options"
                       value="{{ old('golongan', $pegawai->golongan) }}" placeholder="Contoh: III/b">
                <datalist id="golongan-options">
                    @foreach ($golonganList as $gol)
                        <option value="{{ $gol->golongan }}">{{ $gol->pangkat }}</option>
                    @endforeach
                </datalist>
            </div>
            <div class="col-md-4">
                <label for="pangkat" class="form-label fw-semibold">Pangkat</label>
                <input type="text" id="pangkat" name="pangkat" class="form-control" value="{{ old('pangkat', $pegawai->pangkat) }}">
            </div>
            <div class="col-md-4">
                <label for="tmt_pangkat_golongan" class="form-label fw-semibold">TMT Pangkat/Golongan</label>
                <input type="date" id="tmt_pangkat_golongan" name="tmt_pangkat_golongan" class="form-control"
                       value="{{ old('tmt_pangkat_golongan', $pegawai->tmt_pangkat_golongan?->format('Y-m-d')) }}">
            </div>
            <div class="col-md-4">
                <label for="pendidikan" class="form-label fw-semibold">Jenjang Pendidikan</label>
                <input type="text" id="pendidikan" name="pendidikan" class="form-control" list="pendidikan-options"
                       value="{{ old('pendidikan', $pegawai->pendidikan) }}" placeholder="Contoh: S1">
                <datalist id="pendidikan-options">
                    @foreach ($pendidikanList as $pend)
                        <option value="{{ $pend->kode }}">{{ $pend->nama }}</option>
                    @endforeach
                </datalist>
            </div>
            <div class="col-md-8">
                <label for="jurusan_pendidikan" class="form-label fw-semibold">Jurusan Pendidikan</label>
                <input type="text" id="jurusan_pendidikan" name="jurusan_pendidikan" class="form-control"
                       value="{{ old('jurusan_pendidikan', $pegawai->jurusan_pendidikan) }}">
            </div>
        </div>
    </fieldset>

    <fieldset class="mb-4">
        <legend class="h6 fw-bold border-bottom pb-2 mb-3 text-primary">3. Penempatan Unit Kerja &amp; Jabatan Saat Ini</legend>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="unit_kerja_id" class="form-label fw-semibold">Unit Kerja</label>
                <select id="unit_kerja_id" name="unit_kerja_id" class="form-select">
                    <option value="">-- Pilih Unit Kerja --</option>
                    @foreach ($unitKerjaList as $uk)
                        <option value="{{ $uk->id }}" @selected((string) old('unit_kerja_id', $pegawai->penempatanAktif?->unit_kerja_id) === (string) $uk->id)>
                            {{ $uk->nama_unit }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="jabatan_id" class="form-label fw-semibold">Jabatan ASN</label>
                <select id="jabatan_id" name="jabatan_id" class="form-select">
                    <option value="">-- Pilih Jabatan --</option>
                    @foreach ($jabatanList as $jab)
                        <option value="{{ $jab->id }}" @selected((string) old('jabatan_id', $pegawai->penempatanAktif?->jabatan_id) === (string) $jab->id)>
                            {{ $jab->nama_jabatan }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="tanggal_mulai" class="form-label fw-semibold">Tanggal Mulai Penempatan</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control"
                       value="{{ old('tanggal_mulai', $pegawai->penempatanAktif?->tanggal_mulai?->format('Y-m-d')) }}">
            </div>
        </div>
    </fieldset>

    <fieldset class="mb-4">
        <legend class="h6 fw-bold border-bottom pb-2 mb-3 text-primary">4. Kompetensi, Kepatuhan &amp; Kontak</legend>
        <div class="row g-3">
            <div class="col-md-4">
                <label for="diklat_pengawas_perikanan" class="form-label fw-semibold">Diklat Pengawas Perikanan</label>
                <input type="text" id="diklat_pengawas_perikanan" name="diklat_pengawas_perikanan" class="form-control"
                       value="{{ old('diklat_pengawas_perikanan', $pegawai->diklat_pengawas_perikanan) }}">
            </div>
            <div class="col-md-4">
                <label for="lhkpn" class="form-label fw-semibold">LHKPN</label>
                <input type="text" id="lhkpn" name="lhkpn" class="form-control" value="{{ old('lhkpn', $pegawai->lhkpn) }}">
            </div>
            <div class="col-md-4">
                <label for="polsus_nomor_sertifikat" class="form-label fw-semibold">Polsus / Nomor Sertifikat</label>
                <input type="text" id="polsus_nomor_sertifikat" name="polsus_nomor_sertifikat" class="form-control"
                       value="{{ old('polsus_nomor_sertifikat', $pegawai->polsus_nomor_sertifikat) }}">
            </div>
            <div class="col-md-4">
                <label for="no_hp" class="form-label fw-semibold">No. HP</label>
                <input type="tel" id="no_hp" name="no_hp" class="form-control" autocomplete="tel"
                       value="{{ old('no_hp', $pegawai->no_hp) }}">
            </div>
            <div class="col-md-4">
                <label for="email_aktif" class="form-label fw-semibold">Email Aktif</label>
                <input type="email" id="email_aktif" name="email_aktif" class="form-control" autocomplete="email"
                       value="{{ old('email_aktif', $pegawai->email_aktif) }}">
            </div>
            <div class="col-md-4">
                <label for="email_kkp" class="form-label fw-semibold">Email KKP</label>
                <input type="email" id="email_kkp" name="email_kkp" class="form-control"
                       value="{{ old('email_kkp', $pegawai->email_kkp) }}">
            </div>
        </div>
    </fieldset>

    <div class="d-flex justify-content-end gap-2">
        <a href="{{ route('pegawai.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-navy">
            <i class="bi bi-save me-1" aria-hidden="true"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data ASN' }}
        </button>
    </div>
</form>
@endsection
