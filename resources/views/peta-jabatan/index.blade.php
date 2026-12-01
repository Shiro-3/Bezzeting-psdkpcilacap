@extends('layouts.app')

@section('title', 'Master Peta Jabatan — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Master Peta Jabatan</li>
@endsection

@section('content')
@php
    $canHr = auth()->user()?->canManageKepegawaian() ?? false;
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Master Peta Jabatan</h1>
        <p class="text-muted small mb-0">Nilai Bezetting PNS, PPPK, Total, dan Indikator +/- dihitung otomatis oleh sistem dari Data ASN &amp; Pemetaan.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.excel', ['type' => 'peta_jabatan']) }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> Ekspor Excel
        </a>
        @if ($canHr)
            <a href="{{ route('peta-jabatan.create') }}" class="btn btn-navy btn-sm">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Peta Jabatan
            </a>
        @endif
    </div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('peta-jabatan.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="pj-q" class="form-label small fw-semibold">Cari Nama Jabatan</label>
                <input type="search" id="pj-q" name="q" class="form-control form-control-sm" value="{{ request('q') }}" placeholder="Nama jabatan...">
            </div>
            <div class="col-md-3">
                <label for="pj-uo" class="form-label small fw-semibold">Unit Organisasi</label>
                <select id="pj-uo" name="unit_organisasi_id" class="form-select form-select-sm">
                    <option value="">Semua Unit Organisasi</option>
                    @foreach ($unitOrganisasiList as $uo)
                        <option value="{{ $uo->id }}" @selected((string) request('unit_organisasi_id') === (string) $uo->id)>{{ $uo->nama_organisasi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="pj-jenis" class="form-label small fw-semibold">Jenis Jabatan</label>
                <select id="pj-jenis" name="jenis_jabatan" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach ($jenisJabatanOptions as $opt)
                        <option value="{{ $opt }}" @selected(request('jenis_jabatan') === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="pj-eselon" class="form-label small fw-semibold">Eselon</label>
                <select id="pj-eselon" name="eselon" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach ($eselonOptions as $opt)
                        <option value="{{ $opt }}" @selected(request('eselon') === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="pj-jenjang" class="form-label small fw-semibold">Jenjang</label>
                <select id="pj-jenjang" name="jenjang" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach ($jenjangOptions as $opt)
                        <option value="{{ $opt }}" @selected(request('jenjang') === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">Terapkan</button>
                <a href="{{ route('peta-jabatan.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3">
    @if ($petaList->isEmpty())
        <x-empty-state title="Belum ada Master Peta Jabatan" description="Tambahkan jabatan pada Master Peta Jabatan atau impor melalui menu Impor Excel." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel Master Peta Jabatan" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Unit Organisasi</th>
                    <th>Kedudukan pada Peta Jabatan</th>
                    <th>Nama Jabatan</th>
                    <th class="text-end">Kebutuhan</th>
                    <th class="text-end">Bezetting PNS</th>
                    <th class="text-end">Bezetting PPPK</th>
                    <th class="text-end">Total Bezetting</th>
                    <th class="text-center">+/-</th>
                    <th>Jenis Jabatan</th>
                    <th>Eselon</th>
                    <th>Jabatan Fungsional</th>
                    <th>Jenjang</th>
                    <th class="text-end">Aksi</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($petaList as $row)
                    <tr>
                        <td>{{ $row->nama_organisasi }}</td>
                        <td>{{ $row->kedudukan_peta ?? '-' }}</td>
                        <th scope="row" class="fw-semibold">
                            <a href="{{ route('peta-jabatan.show', $row->id) }}" class="text-decoration-none text-dark">{{ $row->nama_jabatan }}</a>
                        </th>
                        <td class="text-end fw-bold">{{ $row->kebutuhan }}</td>
                        <td class="text-end">{{ $row->bezetting_pns }}</td>
                        <td class="text-end">{{ $row->bezetting_pppk }}</td>
                        <td class="text-end fw-semibold">{{ $row->total_bezetting }}</td>
                        <td class="text-center">
                            @if ($row->selisih > 0)
                                <x-status-badge variant="warning" :text="$row->indikator" />
                            @elseif ($row->selisih < 0)
                                <x-status-badge variant="danger" :text="$row->indikator" />
                            @else
                                <x-status-badge variant="success" text="0" />
                            @endif
                        </td>
                        <td>{{ $row->jenis_jabatan ?? '-' }}</td>
                        <td>{{ $row->eselon ?? '-' }}</td>
                        <td>{{ $row->jabatan_fungsional ?? '-' }}</td>
                        <td>{{ $row->jenjang ?? '-' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('peta-jabatan.show', $row->id) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            @if ($canHr)
                                <a href="{{ route('peta-jabatan.edit', $row->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form action="{{ route('peta-jabatan.destroy', $row->id) }}" method="POST" class="d-inline" data-confirm="Hapus atau nonaktifkan jabatan peta ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="3">TOTAL</th>
                    <td class="text-end">{{ $petaList->sum('kebutuhan') }}</td>
                    <td class="text-end">{{ $petaList->sum('bezetting_pns') }}</td>
                    <td class="text-end">{{ $petaList->sum('bezetting_pppk') }}</td>
                    <td class="text-end">{{ $petaList->sum('total_bezetting') }}</td>
                    @php $totalGap = $petaList->sum('total_bezetting') - $petaList->sum('kebutuhan'); @endphp
                    <td class="text-center">{{ $totalGap > 0 ? '+'.$totalGap : $totalGap }}</td>
                    <td colspan="5"></td>
                </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
@endsection
