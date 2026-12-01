@extends('layouts.app')

@section('title', 'Pemetaan Unit & Jabatan — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item">Master Data</li>
    <li class="breadcrumb-item active" aria-current="page">Pemetaan Unit &amp; Jabatan</li>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Pemetaan Unit Kerja, Unit Organisasi &amp; Jabatan</h1>
        <p class="text-muted small mb-0">Pemetaan antara Data ASN dengan Master Peta Jabatan.</p>
    </div>
    <a href="{{ route('bezetting.index') }}" class="btn btn-teal btn-sm">
        <i class="bi bi-calculator me-1" aria-hidden="true"></i> Cek Hasil Bezetting
    </a>
</div>

<div class="row g-4 mb-4">
    {{-- Pemetaan Unit Kerja -> Unit Organisasi --}}
    <div class="col-lg-6">
        <div class="surface-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">1. Pemetaan Unit Kerja &rarr; Unit Organisasi</h2>
            <form action="{{ route('pemetaan.unit.store') }}" method="POST" class="row g-2 mb-3">
                @csrf
                <div class="col-md-5">
                    <label for="map-uk" class="form-label small fw-semibold">Unit Kerja (Data ASN)</label>
                    <select id="map-uk" name="unit_kerja_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Unit Kerja --</option>
                        @foreach ($unitKerjaList as $uk)
                            <option value="{{ $uk->id }}">{{ $uk->kode_unit }} — {{ $uk->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="map-uo" class="form-label small fw-semibold">Unit Organisasi (Peta)</label>
                    <select id="map-uo" name="unit_organisasi_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Unit Organisasi --</option>
                        @foreach ($unitOrganisasiList as $uo)
                            <option value="{{ $uo->id }}">{{ $uo->kode_organisasi }} — {{ $uo->nama_organisasi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-navy btn-sm w-100">Petakan</button>
                </div>
            </form>

            @if ($pemetaanUnit->isEmpty())
                <x-empty-state title="Belum ada pemetaan unit" description="Hubungkan Unit Kerja dengan Unit Organisasi di atas." />
            @else
                <div tabindex="0" role="region" aria-label="Daftar Pemetaan Unit" class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Unit Kerja</th>
                            <th>Unit Organisasi</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($pemetaanUnit as $pu)
                            <tr>
                                <td>{{ $pu->unitKerja?->nama_unit }}</td>
                                <td>{{ $pu->unitOrganisasi?->nama_organisasi }}</td>
                                <td class="text-end">
                                    <form action="{{ route('pemetaan.unit.destroy', $pu) }}" method="POST" data-confirm="Hapus pemetaan unit ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Pemetaan Jabatan ASN -> Peta Jabatan --}}
    <div class="col-lg-6">
        <div class="surface-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">2. Pemetaan Jabatan ASN &rarr; Peta Jabatan</h2>
            <form action="{{ route('pemetaan.jabatan.store') }}" method="POST" class="row g-2 mb-3">
                @csrf
                <div class="col-md-5">
                    <label for="map-jab" class="form-label small fw-semibold">Jabatan (Data ASN)</label>
                    <select id="map-jab" name="jabatan_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Jabatan ASN --</option>
                        @foreach ($jabatanList as $j)
                            <option value="{{ $j->id }}">{{ $j->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label for="map-pj" class="form-label small fw-semibold">Jabatan pada Peta Jabatan</label>
                    <select id="map-pj" name="peta_jabatan_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Peta Jabatan --</option>
                        @foreach ($petaJabatanList as $pj)
                            <option value="{{ $pj->id }}">{{ $pj->unitOrganisasi?->nama_organisasi }} &mdash; {{ $pj->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-navy btn-sm w-100">Petakan</button>
                </div>
            </form>

            @if ($pemetaanJabatan->isEmpty())
                <x-empty-state title="Belum ada pemetaan jabatan" description="Hubungkan Jabatan ASN dengan baris Master Peta Jabatan." />
            @else
                <div tabindex="0" role="region" aria-label="Daftar Pemetaan Jabatan" class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Jabatan ASN</th>
                            <th>Peta Jabatan (Unit Organisasi)</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($pemetaanJabatan as $pmj)
                            <tr>
                                <td>{{ $pmj->jabatan?->nama_jabatan }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $pmj->petaJabatan?->nama_jabatan }}</div>
                                    <div class="small text-muted">{{ $pmj->petaJabatan?->unitOrganisasi?->nama_organisasi }}</div>
                                </td>
                                <td class="text-end">
                                    <form action="{{ route('pemetaan.jabatan.destroy', $pmj) }}" method="POST" data-confirm="Hapus pemetaan jabatan ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Indikator Data Belum Terpetakan --}}
<div class="surface-card p-3">
    <h2 class="h6 fw-bold mb-3">Indikator Data Belum Terpetakan</h2>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted fw-semibold">Unit Kerja Belum Dipetakan</div>
                <div class="fs-4 fw-bold text-warning">{{ $unmapped['unit_kerja_belum_dipetakan']->count() }}</div>
                <ul class="small mt-2 mb-0 ps-3">
                    @forelse ($unmapped['unit_kerja_belum_dipetakan'] as $uk)
                        <li>{{ $uk->nama_unit }}</li>
                    @empty
                        <li class="text-success list-unstyled">Semua Unit Kerja sudah dipetakan.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted fw-semibold">Pegawai Unit Belum Dipetakan</div>
                <div class="fs-4 fw-bold text-danger">{{ $unmapped['pegawai_unit_belum_dipetakan']->count() }}</div>
                <ul class="small mt-2 mb-0 ps-3">
                    @forelse ($unmapped['pegawai_unit_belum_dipetakan']->take(8) as $p)
                        <li>{{ $p->nama_pegawai }} ({{ $p->nama_unit }})</li>
                    @empty
                        <li class="text-success list-unstyled">Tidak ada.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="col-md-4">
            <div class="border rounded p-3 h-100">
                <div class="small text-muted fw-semibold">Pegawai Jabatan Belum Dipetakan</div>
                <div class="fs-4 fw-bold text-danger">{{ $unmapped['pegawai_jabatan_belum_dipetakan']->count() }}</div>
                <ul class="small mt-2 mb-0 ps-3">
                    @forelse ($unmapped['pegawai_jabatan_belum_dipetakan']->take(8) as $p)
                        <li>{{ $p->nama_pegawai }} — {{ $p->nama_jabatan }} ({{ $p->nama_organisasi }})</li>
                    @empty
                        <li class="text-success list-unstyled">Tidak ada.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
