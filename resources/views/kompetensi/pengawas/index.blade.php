@extends('layouts.app')

@section('title', 'Data Pengawas Perikanan — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item">Kewenangan &amp; Kompetensi</li>
    <li class="breadcrumb-item active" aria-current="page">Pengawas Perikanan</li>
@endsection

@section('content')
@php $canWrite = auth()->user()?->canManageUnitData() ?? false; @endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Data Pengawas Perikanan</h1>
        <p class="text-muted small mb-0">Data identitas, unit kerja, pangkat/golongan, dan jenis ASN diambil otomatis dari relasi Data ASN.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.excel', ['type' => 'pengawas_perikanan']) }}" class="btn btn-outline-success btn-sm">Ekspor Excel</a>
        @if ($canWrite)
            <button type="button" class="btn btn-navy btn-sm" data-dialog-open="pengawas-create-dialog">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Pengawas Perikanan
            </button>
        @endif
    </div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('pengawas-perikanan.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="pp-q" class="form-label small fw-semibold">Cari NIP / Nama / Organisasi</label>
                <input type="search" id="pp-q" name="q" class="form-control form-control-sm" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <label for="pp-uk" class="form-label small fw-semibold">Unit Kerja</label>
                <select id="pp-uk" name="unit_kerja_id" class="form-select form-select-sm">
                    <option value="">Semua Unit Kerja</option>
                    @foreach ($unitKerjaList as $uk)
                        <option value="{{ $uk->id }}" @selected((string) request('unit_kerja_id') === (string) $uk->id)>{{ $uk->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="pp-kw" class="form-label small fw-semibold">Kewenangan</label>
                <select id="pp-kw" name="kewenangan_id" class="form-select form-select-sm">
                    <option value="">Semua Kewenangan</option>
                    @foreach ($kewenanganList as $kw)
                        <option value="{{ $kw->id }}" @selected((string) request('kewenangan_id') === (string) $kw->id)>{{ $kw->nama_kewenangan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">Filter</button>
                <a href="{{ route('pengawas-perikanan.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3">
    @if ($items->isEmpty())
        <x-empty-state title="Belum ada data Pengawas Perikanan" description="Tambahkan data atau impor melalui Excel." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel Pengawas Perikanan" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Unit Kerja</th>
                    <th>Nama Organisasi</th>
                    <th>Nama Pegawai</th>
                    <th>NIP</th>
                    <th>Gol / Pangkat</th>
                    <th>Jenis ASN</th>
                    <th>Kewenangan</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($items as $item)
                    @php
                        $payload = [
                            'nama_organisasi' => $item->nama_organisasi,
                            'kewenangan_id' => $item->kewenangan_id,
                            'keterangan' => $item->keterangan,
                        ];
                    @endphp
                    <tr>
                        <td>{{ $item->pegawai?->penempatanAktif?->unitKerja?->nama_unit ?? '-' }}</td>
                        <td>{{ $item->nama_organisasi ?? '-' }}</td>
                        <th scope="row" class="fw-semibold">
                            <a href="{{ route('pengawas-perikanan.show', $item) }}" class="text-decoration-none text-dark">{{ $item->pegawai?->nama_pegawai }}</a>
                        </th>
                        <td class="font-monospace">{{ $item->pegawai?->nip }}</td>
                        <td>{{ trim(($item->pegawai?->golongan ?? '').' — '.($item->pegawai?->pangkat ?? ''), ' —') ?: '-' }}</td>
                        <td>{{ $item->pegawai?->jenis_asn }}</td>
                        <td>{{ $item->kewenangan?->nama_kewenangan ?? '-' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('pengawas-perikanan.show', $item) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            @if ($canWrite)
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary"
                                        data-edit-modal="pengawas-edit-dialog"
                                        data-action="{{ route('pengawas-perikanan.update', $item) }}"
                                        data-payload='@json($payload)'>Edit</button>
                                <form action="{{ route('pengawas-perikanan.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus data Pengawas Perikanan ini?">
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
<dialog id="pengawas-create-dialog" class="ebz-dialog" aria-labelledby="pp-create-title" closedby="any">
    <form action="{{ route('pengawas-perikanan.store') }}" method="POST" class="p-4">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="pp-create-title" class="h5 fw-bold mb-0">Tambah Pengawas Perikanan</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="pp-pegawai" class="form-label fw-semibold">Pegawai ASN <span class="text-danger">*</span></label>
            <select id="pp-pegawai" name="pegawai_id" class="form-select" required>
                <option value="">-- Pilih Pegawai --</option>
                @foreach ($pegawaiList as $p)
                    <option value="{{ $p->id }}">{{ $p->nip }} — {{ $p->nama_pegawai }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="pp-org" class="form-label fw-semibold">Nama Organisasi</label>
            <input type="text" id="pp-org" name="nama_organisasi" class="form-control">
        </div>
        <div class="mb-3">
            <label for="pp-kew" class="form-label fw-semibold">Kewenangan</label>
            <select id="pp-kew" name="kewenangan_id" class="form-select">
                <option value="">-- Pilih Kewenangan --</option>
                @foreach ($kewenanganList as $kw)
                    <option value="{{ $kw->id }}">{{ $kw->nama_kewenangan }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-4">
            <label for="pp-ket" class="form-label fw-semibold">Keterangan</label>
            <input type="text" id="pp-ket" name="keterangan" class="form-control">
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="pengawas-edit-dialog" class="ebz-dialog" aria-labelledby="pp-edit-title" closedby="any">
    <form action="" method="POST" class="p-4">
        @csrf @method('PUT')
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="pp-edit-title" class="h5 fw-bold mb-0">Edit Pengawas Perikanan</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="mb-3">
            <label for="pp-edit-org" class="form-label fw-semibold">Nama Organisasi</label>
            <input type="text" id="pp-edit-org" name="nama_organisasi" class="form-control">
        </div>
        <div class="mb-3">
            <label for="pp-edit-kew" class="form-label fw-semibold">Kewenangan</label>
            <select id="pp-edit-kew" name="kewenangan_id" class="form-select">
                <option value="">-- Pilih Kewenangan --</option>
                @foreach ($kewenanganList as $kw)
                    <option value="{{ $kw->id }}">{{ $kw->nama_kewenangan }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-4">
            <label for="pp-edit-ket" class="form-label fw-semibold">Keterangan</label>
            <input type="text" id="pp-edit-ket" name="keterangan" class="form-control">
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Perbarui</button>
        </div>
    </form>
</dialog>
@endif
@endsection
