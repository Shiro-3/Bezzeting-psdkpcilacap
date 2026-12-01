@extends('layouts.app')

@section('title', 'Data Polsus — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item">Kewenangan &amp; Kompetensi</li>
    <li class="breadcrumb-item active" aria-current="page">Data Polsus</li>
@endsection

@section('content')
@php $canWrite = auth()->user()?->canManageUnitData() ?? false; @endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Data Polisi Khusus (Polsus)</h1>
        <p class="text-muted small mb-0">Nomor KTA Polsus dikelola terpisah dari kolom sertifikat pada Data ASN.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.excel', ['type' => 'polsus']) }}" class="btn btn-outline-success btn-sm">Ekspor Excel</a>
        @if ($canWrite)
            <button type="button" class="btn btn-navy btn-sm" data-dialog-open="polsus-create-dialog">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Data Polsus
            </button>
        @endif
    </div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('polsus.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="pol-q" class="form-label small fw-semibold">Cari NIP / Nama / No. KTA</label>
                <input type="search" id="pol-q" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="NIP, nama, atau No. KTA...">
            </div>
            <div class="col-md-4">
                <label for="pol-uk" class="form-label small fw-semibold">Penempatan Unit Kerja</label>
                <select id="pol-uk" name="unit_kerja_id" class="form-select form-select-sm">
                    <option value="">Semua Penempatan</option>
                    @foreach ($unitKerjaList as $uk)
                        <option value="{{ $uk->id }}" @selected((string) request('unit_kerja_id') === (string) $uk->id)>{{ $uk->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">Filter</button>
                <a href="{{ route('polsus.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3">
    @if ($items->isEmpty())
        <x-empty-state title="Belum ada data Polsus" description="Tambahkan data Polsus atau impor melalui Excel." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel Data Polsus" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Nama</th>
                    <th>NIP</th>
                    <th>Jabatan</th>
                    <th>Penempatan</th>
                    <th>No. KTA</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($items as $item)
                    @php
                        $payload = [
                            'no_kta' => $item->no_kta,
                            'tanggal_terbit' => $item->tanggal_terbit?->format('Y-m-d'),
                            'keterangan' => $item->keterangan,
                        ];
                    @endphp
                    <tr>
                        <th scope="row" class="fw-semibold">
                            <a href="{{ route('polsus.show', $item) }}" class="text-decoration-none text-dark">{{ $item->pegawai?->nama_pegawai }}</a>
                        </th>
                        <td class="font-monospace">{{ $item->pegawai?->nip }}</td>
                        <td>{{ $item->pegawai?->penempatanAktif?->jabatan?->nama_jabatan ?? '-' }}</td>
                        <td>{{ $item->pegawai?->penempatanAktif?->unitKerja?->nama_unit ?? '-' }}</td>
                        <td class="fw-semibold">{{ $item->no_kta }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('polsus.show', $item) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            @if ($canWrite)
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-edit-modal="polsus-edit-dialog"
                                        data-action="{{ route('polsus.update', $item) }}"
                                        data-payload='@json($payload)'>Edit</button>
                                <form action="{{ route('polsus.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus data Polsus ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $items->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

@if ($canWrite)
<dialog id="polsus-create-dialog" class="ebz-dialog" aria-labelledby="pol-create-title" closedby="any">
    <form action="{{ route('polsus.store') }}" method="POST" class="p-4">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="pol-create-title" class="h5 fw-bold mb-0">Tambah Data Polsus</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="pol-pegawai" class="form-label fw-semibold">Pegawai ASN <span class="text-danger">*</span></label>
            <select id="pol-pegawai" name="pegawai_id" class="form-select" required>
                <option value="">-- Pilih Pegawai --</option>
                @foreach ($pegawaiList as $p)
                    <option value="{{ $p->id }}">{{ $p->nip }} — {{ $p->nama_pegawai }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="pol-kta" class="form-label fw-semibold">No. KTA Polsus <span class="text-danger">*</span></label>
            <input type="text" id="pol-kta" name="no_kta" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="pol-tgl" class="form-label fw-semibold">Tanggal Terbit</label>
            <input type="date" id="pol-tgl" name="tanggal_terbit" class="form-control">
        </div>
        <div class="mb-4">
            <label for="pol-ket" class="form-label fw-semibold">Keterangan</label>
            <input type="text" id="pol-ket" name="keterangan" class="form-control">
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="polsus-edit-dialog" class="ebz-dialog" aria-labelledby="pol-edit-title" closedby="any">
    <form action="" method="POST" class="p-4">
        @csrf @method('PUT')
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="pol-edit-title" class="h5 fw-bold mb-0">Edit Data Polsus</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="pol-edit-kta" class="form-label fw-semibold">No. KTA Polsus <span class="text-danger">*</span></label>
            <input type="text" id="pol-edit-kta" name="no_kta" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="pol-edit-tgl" class="form-label fw-semibold">Tanggal Terbit</label>
            <input type="date" id="pol-edit-tgl" name="tanggal_terbit" class="form-control">
        </div>
        <div class="mb-4">
            <label for="pol-edit-ket" class="form-label fw-semibold">Keterangan</label>
            <input type="text" id="pol-edit-ket" name="keterangan" class="form-control">
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Perbarui</button>
        </div>
    </form>
</dialog>
@endif
@endsection
