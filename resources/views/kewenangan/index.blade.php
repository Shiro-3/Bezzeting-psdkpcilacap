@extends('layouts.app')

@section('title', 'Data Kewenangan — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item">Kewenangan &amp; Kompetensi</li>
    <li class="breadcrumb-item active" aria-current="page">Data Kewenangan</li>
@endsection

@section('content')
@php
    $canWrite = auth()->user()?->canManageUnitData() ?? false;
    $canHr = auth()->user()?->canManageKepegawaian() ?? false;
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Data Kewenangan Pegawai</h1>
        <p class="text-muted small mb-0">Pengelolaan referensi kewenangan per ASN.</p>
    </div>
    <div class="d-flex gap-2">
        @if ($canHr)
            <button type="button" class="btn btn-outline-primary btn-sm" data-dialog-open="kewenangan-master-dialog">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Tambah Referensi Kewenangan
            </button>
        @endif
        @if ($canWrite)
            <button type="button" class="btn btn-navy btn-sm" data-dialog-open="kewenangan-assign-dialog">
                <i class="bi bi-person-check me-1" aria-hidden="true"></i> Tetapkan Kewenangan ASN
            </button>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="surface-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Referensi Jenis Kewenangan</h2>
            @if ($masterKewenangan->isEmpty())
                <x-empty-state title="Belum ada referensi kewenangan" description="Tambahkan jenis kewenangan terlebih dahulu." />
            @else
                <ul class="list-group list-group-flush small">
                    @foreach ($masterKewenangan as $kw)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold">{{ $kw->nama_kewenangan }}</div>
                                @if ($kw->deskripsi)
                                    <div class="text-muted">{{ $kw->deskripsi }}</div>
                                @endif
                            </div>
                            <span class="badge text-bg-light border">{{ $kw->pegawai_kewenangan_count }} ASN</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="col-lg-8">
        <div class="surface-card p-3 mb-3">
            <search>
                <form action="{{ route('kewenangan.index') }}" method="GET" class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <label for="kw-q" class="form-label small fw-semibold">Cari NIP / Nama Pegawai</label>
                        <input type="search" id="kw-q" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="NIP atau nama...">
                    </div>
                    <div class="col-md-4">
                        <label for="kw-filter" class="form-label small fw-semibold">Kewenangan</label>
                        <select id="kw-filter" name="kewenangan_id" class="form-select form-select-sm">
                            <option value="">Semua Kewenangan</option>
                            @foreach ($masterKewenangan as $kw)
                                <option value="{{ $kw->id }}" @selected((string) request('kewenangan_id') === (string) $kw->id)>{{ $kw->nama_kewenangan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-navy btn-sm">Filter</button>
                        <a href="{{ route('kewenangan.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </search>
        </div>

        <div class="surface-card p-3">
            @if ($penugasan->isEmpty())
                <x-empty-state title="Belum ada pegawai dengan kewenangan" description="Klik tombol Tetapkan Kewenangan ASN untuk menghubungkan pegawai." />
            @else
                <div tabindex="0" role="region" aria-label="Daftar Kewenangan Pegawai" class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>NIP &amp; Nama Pegawai</th>
                            <th>Unit Kerja &amp; Jabatan</th>
                            <th>Kewenangan</th>
                            <th>Nomor / Tgl SK</th>
                            @if ($canWrite)
                                <th class="text-end">Aksi</th>
                            @endif
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($penugasan as $row)
                            <tr>
                                <td>
                                    <a href="{{ route('pegawai.show', $row->pegawai_id) }}" class="fw-semibold text-decoration-none text-dark">{{ $row->pegawai?->nama_pegawai }}</a>
                                    <div class="small text-muted font-monospace">{{ $row->pegawai?->nip }} &bull; {{ $row->pegawai?->jenis_asn }}</div>
                                </td>
                                <td>
                                    <div>{{ $row->pegawai?->penempatanAktif?->unitKerja?->nama_unit ?? '-' }}</div>
                                    <div class="small text-muted">{{ $row->pegawai?->penempatanAktif?->jabatan?->nama_jabatan ?? '-' }}</div>
                                </td>
                                <td><x-status-badge variant="teal" :text="$row->kewenangan?->nama_kewenangan ?? '-'" /></td>
                                <td class="small">
                                    <div>{{ $row->nomor_sk ?? '-' }}</div>
                                    <div class="text-muted">{{ $row->tanggal_sk?->format('d/m/Y') ?? '' }}</div>
                                </td>
                                @if ($canWrite)
                                    <td class="text-end">
                                        <form action="{{ route('kewenangan.assignment.destroy', $row) }}" method="POST" data-confirm="Hapus kewenangan pegawai ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $penugasan->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
</div>

@if ($canHr)
<dialog id="kewenangan-master-dialog" class="ebz-dialog" aria-labelledby="kw-master-title" closedby="any">
    <form action="{{ route('kewenangan.master.store') }}" method="POST" class="p-4">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="kw-master-title" class="h5 fw-bold mb-0">Tambah Referensi Kewenangan</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="nama_kewenangan" class="form-label fw-semibold">Nama Kewenangan <span class="text-danger">*</span></label>
            <input type="text" id="nama_kewenangan" name="nama_kewenangan" class="form-control" required autofocus>
        </div>
        <div class="mb-4">
            <label for="deskripsi_kw" class="form-label fw-semibold">Deskripsi</label>
            <textarea id="deskripsi_kw" name="deskripsi" class="form-control" rows="2"></textarea>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Simpan</button>
        </div>
    </form>
</dialog>
@endif

@if ($canWrite)
<dialog id="kewenangan-assign-dialog" class="ebz-dialog" aria-labelledby="kw-assign-title" closedby="any">
    <form action="{{ route('kewenangan.assignment.store') }}" method="POST" class="p-4">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="kw-assign-title" class="h5 fw-bold mb-0">Tetapkan Kewenangan Pegawai</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="assign-pegawai" class="form-label fw-semibold">Pegawai ASN <span class="text-danger">*</span></label>
            <select id="assign-pegawai" name="pegawai_id" class="form-select" required>
                <option value="">-- Pilih Pegawai --</option>
                @foreach ($pegawaiList as $p)
                    <option value="{{ $p->id }}">{{ $p->nip }} — {{ $p->nama_pegawai }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="assign-kw" class="form-label fw-semibold">Kewenangan <span class="text-danger">*</span></label>
            <select id="assign-kw" name="kewenangan_id" class="form-select" required>
                <option value="">-- Pilih Kewenangan --</option>
                @foreach ($masterKewenangan as $kw)
                    <option value="{{ $kw->id }}">{{ $kw->nama_kewenangan }}</option>
                @endforeach
            </select>
        </div>
        <div class="row g-2 mb-4">
            <div class="col-md-7">
                <label for="assign-sk" class="form-label fw-semibold">Nomor SK</label>
                <input type="text" id="assign-sk" name="nomor_sk" class="form-control">
            </div>
            <div class="col-md-5">
                <label for="assign-tgl" class="form-label fw-semibold">Tanggal SK</label>
                <input type="date" id="assign-tgl" name="tanggal_sk" class="form-control">
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Simpan</button>
        </div>
    </form>
</dialog>
@endif
@endsection
