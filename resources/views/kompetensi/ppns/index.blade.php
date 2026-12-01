@extends('layouts.app')

@section('title', 'Data PPNS — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item">Kewenangan &amp; Kompetensi</li>
    <li class="breadcrumb-item active" aria-current="page">Data PPNS</li>
@endsection

@section('content')
@php $canWrite = auth()->user()?->canManageUnitData() ?? false; @endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Data Penyidik Pegawai Negeri Sipil (PPNS)</h1>
        <p class="text-muted small mb-0">Informasi SK KEMENKUMHAM, KTA PPNS, masa berlaku, dan dokumen terlampir.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.excel', ['type' => 'ppns']) }}" class="btn btn-outline-success btn-sm">Ekspor Excel</a>
        @if ($canWrite)
            <button type="button" class="btn btn-navy btn-sm" data-dialog-open="ppns-create-dialog">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Data PPNS
            </button>
        @endif
    </div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('ppns.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="ppns-q" class="form-label small fw-semibold">Cari NIP / Nama / No. S-KEP / No. KTA</label>
                <input type="search" id="ppns-q" name="q" class="form-control form-control-sm" value="{{ request('q') }}">
            </div>
            <div class="col-md-4">
                <label for="ppns-kta-st" class="form-label small fw-semibold">Status Masa Berlaku KTA</label>
                <select id="ppns-kta-st" name="status_kta" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status_kta') === 'aktif')>Masih Berlaku</option>
                    <option value="kedaluwarsa" @selected(request('status_kta') === 'kedaluwarsa')>Kedaluwarsa</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">Filter</button>
                <a href="{{ route('ppns.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3">
    @if ($items->isEmpty())
        <x-empty-state title="Belum ada data PPNS" description="Tambahkan data PPNS atau impor melalui Excel." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel Data PPNS" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Nama &amp; NIP</th>
                    <th>Pangkat / Jabatan</th>
                    <th>No. S-KEP PPNS</th>
                    <th>No. KTA PPNS</th>
                    <th>Masa Berlaku KTA</th>
                    <th class="text-center">Dokumen</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>
                            <a href="{{ route('ppns.show', $item) }}" class="fw-semibold text-decoration-none text-dark">{{ $item->pegawai?->nama_pegawai }}</a>
                            <div class="small text-muted font-monospace">{{ $item->pegawai?->nip }}</div>
                        </td>
                        <td>
                            <div>{{ trim(($item->pegawai?->pangkat ?? '').' / '.($item->pegawai?->golongan ?? ''), ' /') ?: '-' }}</div>
                            <div class="small text-muted">{{ $item->pegawai?->penempatanAktif?->jabatan?->nama_jabatan ?? '-' }}</div>
                        </td>
                        <td>{{ $item->nomor_skep_ppns ?? '-' }}</td>
                        <td>{{ $item->nomor_kta_ppns ?? '-' }}</td>
                        <td>
                            @if ($item->masa_berlaku_kta)
                                <div>{{ $item->masa_berlaku_kta->format('d/m/Y') }}</div>
                                @if ($item->isKtaExpired())
                                    <x-status-badge variant="danger" text="Kedaluwarsa" />
                                @else
                                    <x-status-badge variant="success" text="Berlaku" />
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-center"><span class="badge text-bg-light border">{{ $item->dokumen_count }} file</span></td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('ppns.show', $item) }}" class="btn btn-sm btn-outline-primary">Detail &amp; Dokumen</a>
                            @if ($canWrite)
                                <form action="{{ route('ppns.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus data PPNS beserta seluruh dokumennya?">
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
<dialog id="ppns-create-dialog" class="ebz-dialog ebz-dialog-lg" aria-labelledby="ppns-create-title" closedby="any">
    <form action="{{ route('ppns.store') }}" method="POST" class="p-4">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 id="ppns-create-title" class="h5 fw-bold mb-0">Tambah Data PPNS</h1>
            <button type="button" class="btn-close" data-dialog-close aria-label="Tutup"></button>
        </div>
        <div class="row g-3">
            <div class="col-12">
                <label for="ppns-pegawai" class="form-label fw-semibold">Pegawai ASN <span class="text-danger">*</span></label>
                <select id="ppns-pegawai" name="pegawai_id" class="form-select" required>
                    <option value="">-- Pilih Pegawai --</option>
                    @foreach ($pegawaiList as $p)
                        <option value="{{ $p->id }}">{{ $p->nip }} — {{ $p->nama_pegawai }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label for="ppns-instansi" class="form-label fw-semibold">Instansi</label>
                <input type="text" id="ppns-instansi" name="instansi" class="form-control" value="Kementerian Kelautan dan Perikanan">
            </div>
            <div class="col-md-6">
                <label for="ppns-wilayah" class="form-label fw-semibold">Wilayah Kerja</label>
                <input type="text" id="ppns-wilayah" name="wilayah_kerja" class="form-control">
            </div>
            <div class="col-md-6">
                <label for="ppns-skep" class="form-label fw-semibold">Nomor S-KEP PPNS</label>
                <input type="text" id="ppns-skep" name="nomor_skep_ppns" class="form-control">
            </div>
            <div class="col-md-6">
                <label for="ppns-tgl-sk" class="form-label fw-semibold">Tanggal SK</label>
                <input type="date" id="ppns-tgl-sk" name="tanggal_sk" class="form-control">
            </div>
            <div class="col-md-4">
                <label for="ppns-kta" class="form-label fw-semibold">Nomor KTA PPNS</label>
                <input type="text" id="ppns-kta" name="nomor_kta_ppns" class="form-control">
            </div>
            <div class="col-md-4">
                <label for="ppns-tgl-kta" class="form-label fw-semibold">Tanggal KTA</label>
                <input type="date" id="ppns-tgl-kta" name="tanggal_kta" class="form-control">
            </div>
            <div class="col-md-4">
                <label for="ppns-berlaku" class="form-label fw-semibold">Masa Berlaku KTA</label>
                <input type="date" id="ppns-berlaku" name="masa_berlaku_kta" class="form-control">
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn btn-navy">Simpan</button>
        </div>
    </form>
</dialog>
@endif
@endsection
