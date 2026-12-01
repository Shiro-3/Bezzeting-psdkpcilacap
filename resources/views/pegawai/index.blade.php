@extends('layouts.app')

@section('title', 'Data ASN — E-Bezetting PSDKP Cilacap')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Data ASN</li>
@endsection

@section('content')
@php
    $canWrite = auth()->user()?->canManageUnitData() ?? false;
    $canHr = auth()->user()?->canManageKepegawaian() ?? false;
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Data Aparatur Sipil Negara (ASN)</h1>
        <p class="text-muted small mb-0">Pengelolaan data PNS dan PPPK di Pangkalan PSDKP Cilacap.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('pegawai.export') }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> Ekspor Excel
        </a>
        @if ($canHr)
            <a href="{{ route('import.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-upload me-1" aria-hidden="true"></i> Impor Excel
            </a>
        @endif
        @if ($canWrite)
            <a href="{{ route('pegawai.create') }}" class="btn btn-navy btn-sm">
                <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Tambah Data
            </a>
        @endif
    </div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('pegawai.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-4 col-lg-3">
                <label for="filter-q" class="form-label small fw-semibold">Cari NIP / Nama Pegawai</label>
                <input type="search" id="filter-q" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="NIP atau nama...">
            </div>
            <div class="col-md-4 col-lg-3">
                <label for="filter-uk" class="form-label small fw-semibold">Unit Kerja</label>
                <select id="filter-uk" name="unit_kerja_id" class="form-select form-select-sm">
                    <option value="">Semua Unit Kerja</option>
                    @foreach ($unitKerjaList as $uk)
                        <option value="{{ $uk->id }}" @selected((string) request('unit_kerja_id') === (string) $uk->id)>{{ $uk->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="filter-jenis" class="form-label small fw-semibold">Jenis ASN</label>
                <select id="filter-jenis" name="jenis_asn" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach ($jenisAsnList as $ja)
                        <option value="{{ $ja->kode }}" @selected(request('jenis_asn') === $ja->kode)>{{ $ja->kode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="filter-status" class="form-label small fw-semibold">Status</label>
                <select id="filter-status" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statusList as $st)
                        <option value="{{ $st->nama }}" @selected(request('status') === $st->nama)>{{ $st->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label for="filter-gol" class="form-label small fw-semibold">Golongan</label>
                <select id="filter-gol" name="golongan" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach ($golonganList as $gol)
                        <option value="{{ $gol->golongan }}" @selected(request('golongan') === $gol->golongan)>{{ $gol->golongan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-3">
                <label for="filter-jabatan" class="form-label small fw-semibold">Jabatan</label>
                <select id="filter-jabatan" name="jabatan_id" class="form-select form-select-sm">
                    <option value="">Semua Jabatan</option>
                    @foreach ($jabatanList as $jab)
                        <option value="{{ $jab->id }}" @selected((string) request('jabatan_id') === (string) $jab->id)>{{ $jab->nama_jabatan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-3">
                <label for="filter-pend" class="form-label small fw-semibold">Pendidikan</label>
                <select id="filter-pend" name="pendidikan" class="form-select form-select-sm">
                    <option value="">Semua Pendidikan</option>
                    @foreach ($pendidikanList as $pend)
                        <option value="{{ $pend->kode }}" @selected(request('pendidikan') === $pend->kode)>{{ $pend->kode }} — {{ $pend->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-lg-6 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i> Terapkan Filter
                </button>
                <a href="{{ route('pegawai.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3">
    @if ($pegawai->isEmpty())
        <x-empty-state title="Data ASN tidak ditemukan"
                       description="Belum ada data ASN yang sesuai filter atau data belum diimpor/ditambahkan."
                       icon="bi-people" />
    @else
        <div tabindex="0" role="region" aria-label="Daftar Data ASN" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>No</th>
                    <th>NIP</th>
                    <th>Nama Pegawai</th>
                    <th>Jenis ASN</th>
                    <th>Pangkat / Golongan</th>
                    <th>Unit Kerja</th>
                    <th>Jabatan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($pegawai as $idx => $item)
                    <tr>
                        <td>{{ $pegawai->firstItem() + $idx }}</td>
                        <td class="font-monospace">{{ $item->nip }}</td>
                        <th scope="row" class="fw-semibold">
                            <a href="{{ route('pegawai.show', $item) }}" class="text-decoration-none text-dark">{{ $item->nama_pegawai }}</a>
                        </th>
                        <td>
                            <x-status-badge :variant="$item->jenis_asn === 'PNS' ? 'primary' : 'teal'" :text="$item->jenis_asn" />
                        </td>
                        <td>
                            <div>{{ $item->pangkat ?? '-' }}</div>
                            <div class="small text-muted">{{ $item->golongan ?? '-' }}</div>
                        </td>
                        <td>{{ $item->penempatanAktif?->unitKerja?->nama_unit ?? 'Belum ditempatkan' }}</td>
                        <td>{{ $item->penempatanAktif?->jabatan?->nama_jabatan ?? '-' }}</td>
                        <td>{{ $item->status ?? '-' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('pegawai.show', $item) }}" class="btn btn-sm btn-outline-secondary" aria-label="Detail {{ $item->nama_pegawai }}">
                                <i class="bi bi-eye" aria-hidden="true"></i> Detail
                            </a>
                            @if ($canWrite)
                                <a href="{{ route('pegawai.edit', $item) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil" aria-hidden="true"></i> Edit
                                </a>
                                <form action="{{ route('pegawai.destroy', $item) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm="Nonaktifkan data ASN {{ $item->nama_pegawai }} ({{ $item->nip }})?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Nonaktifkan {{ $item->nama_pegawai }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $pegawai->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
