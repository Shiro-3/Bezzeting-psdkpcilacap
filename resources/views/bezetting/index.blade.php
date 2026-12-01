@extends('layouts.app')

@section('title', 'Analisis Bezetting — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Bezetting</li>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Analisis Bezetting Berdasarkan Master Peta Jabatan</h1>
        <p class="text-muted small mb-0">Seluruh PNS dan PPPK pada penempatan berlaku dihitung otomatis.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('reports.excel', ['type' => 'bezetting']) }}" class="btn btn-outline-success btn-sm">Ekspor Excel</a>
        <a href="{{ route('reports.pdf', ['type' => 'bezetting']) }}" class="btn btn-outline-danger btn-sm">Ekspor PDF</a>
        @if (auth()->user()?->canManageKepegawaian())
            <a href="{{ route('pemetaan.index') }}" class="btn btn-navy btn-sm">Kelola Pemetaan</a>
        @endif
    </div>
</div>

@php
    $sumKeb = $rows->sum('kebutuhan');
    $sumPns = $rows->sum('bezetting_pns');
    $sumPppk = $rows->sum('bezetting_pppk');
    $sumBez = $rows->sum('total_bezetting');
    $sumSel = $sumBez - $sumKeb;
    $pemenuhan = $sumKeb > 0 ? round(($sumBez / $sumKeb) * 100, 1) : ($sumBez > 0 ? 100.0 : 0.0);
@endphp

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><x-stat-card label="Total Kebutuhan" :value="number_format($sumKeb)" icon="bi-clipboard-check" tone="primary" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Bezetting PNS" :value="number_format($sumPns)" icon="bi-person-badge" tone="info" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Bezetting PPPK" :value="number_format($sumPppk)" icon="bi-person-vcard" tone="teal" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Selisih (+/-)" :value="$sumSel > 0 ? '+'.$sumSel : (string) $sumSel" icon="bi-calculator" :tone="$sumSel < 0 ? 'danger' : ($sumSel > 0 ? 'warning' : 'success')" :hint="'Pemenuhan: '.$pemenuhan.'%'" /></div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('bezetting.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="bez-q" class="form-label small fw-semibold">Cari Nama Jabatan</label>
                <input type="search" id="bez-q" name="q" class="form-control form-control-sm" value="{{ request('q') }}">
            </div>
            <div class="col-md-3">
                <label for="bez-uo" class="form-label small fw-semibold">Unit Organisasi</label>
                <select id="bez-uo" name="unit_organisasi_id" class="form-select form-select-sm">
                    <option value="">Semua Unit Organisasi</option>
                    @foreach ($unitOrganisasiList as $uo)
                        <option value="{{ $uo->id }}" @selected((string) request('unit_organisasi_id') === (string) $uo->id)>{{ $uo->nama_organisasi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="bez-jenis" class="form-label small fw-semibold">Jenis Jabatan</label>
                <select id="bez-jenis" name="jenis_jabatan" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    @foreach ($jenisJabatanOptions as $opt)
                        <option value="{{ $opt }}" @selected(request('jenis_jabatan') === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="bez-status" class="form-label small fw-semibold">Kondisi</label>
                <select id="bez-status" name="status_bezetting" class="form-select form-select-sm">
                    <option value="">Semua Kondisi</option>
                    <option value="Kekurangan" @selected(request('status_bezetting') === 'Kekurangan')>Kekurangan (-)</option>
                    <option value="Sesuai" @selected(request('status_bezetting') === 'Sesuai')>Sesuai (0)</option>
                    <option value="Kelebihan" @selected(request('status_bezetting') === 'Kelebihan')>Kelebihan (+)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">Terapkan</button>
                <a href="{{ route('bezetting.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3 mb-4">
    @if ($rows->isEmpty())
        <x-empty-state title="Tidak ada data Bezetting" description="Tambahkan Master Peta Jabatan atau ubah filter pencarian." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel Analisis Bezetting" class="table-wrapper">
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
                    <th class="text-center">Indikator +/-</th>
                    <th>Jenis Jabatan</th>
                    <th>Eselon</th>
                    <th>Jenjang</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row->nama_organisasi }}</td>
                        <td>{{ $row->kedudukan_peta ?? '-' }}</td>
                        <th scope="row" class="fw-semibold">{{ $row->nama_jabatan }}</th>
                        <td class="text-end fw-bold">{{ $row->kebutuhan }}</td>
                        <td class="text-end">{{ $row->bezetting_pns }}</td>
                        <td class="text-end">{{ $row->bezetting_pppk }}</td>
                        <td class="text-end fw-semibold">{{ $row->total_bezetting }}</td>
                        <td class="text-center">
                            @if ($row->selisih > 0)
                                <x-status-badge variant="warning" :text="$row->indikator.' (Kelebihan)'" />
                            @elseif ($row->selisih < 0)
                                <x-status-badge variant="danger" :text="$row->indikator.' (Kekurangan)'" />
                            @else
                                <x-status-badge variant="success" text="0 (Sesuai)" />
                            @endif
                        </td>
                        <td>{{ $row->jenis_jabatan ?? '-' }}</td>
                        <td>{{ $row->eselon ?? '-' }}</td>
                        <td>{{ $row->jenjang ?? '-' }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="3">TOTAL KESELURUHAN</th>
                    <td class="text-end">{{ $sumKeb }}</td>
                    <td class="text-end">{{ $sumPns }}</td>
                    <td class="text-end">{{ $sumPppk }}</td>
                    <td class="text-end">{{ $sumBez }}</td>
                    <td class="text-center">{{ $sumSel > 0 ? '+'.$sumSel : $sumSel }}</td>
                    <td colspan="3"></td>
                </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

{{-- Data Belum Terpetakan --}}
<div id="unmapped" class="surface-card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0">Laporan Data Belum Dapat Dimasukkan ke Analisis Bezetting</h2>
        <span class="badge text-bg-warning">Total Pegawai Belum Terpetakan: {{ $unmapped['total_pegawai_belum_terpetakan'] }}</span>
    </div>

    <div class="row g-3 small">
        <div class="col-md-4">
            <h3 class="h6 fw-semibold">Pegawai Tanpa Penempatan ({{ $unmapped['pegawai_tanpa_penempatan']->count() }})</h3>
            <ul class="ps-3 mb-0">
                @forelse ($unmapped['pegawai_tanpa_penempatan'] as $p)
                    <li><a href="{{ route('pegawai.show', $p->id) }}">{{ $p->nama_pegawai }}</a> ({{ $p->nip }})</li>
                @empty
                    <li class="text-success list-unstyled">Semua pegawai memiliki penempatan.</li>
                @endforelse
            </ul>
        </div>
        <div class="col-md-4">
            <h3 class="h6 fw-semibold">Unit Kerja Belum Dipetakan ({{ $unmapped['pegawai_unit_belum_dipetakan']->count() }} ASN)</h3>
            <ul class="ps-3 mb-0">
                @forelse ($unmapped['pegawai_unit_belum_dipetakan'] as $p)
                    <li>{{ $p->nama_pegawai }} &mdash; {{ $p->nama_unit }}</li>
                @empty
                    <li class="text-success list-unstyled">Semua unit penempatan telah dipetakan.</li>
                @endforelse
            </ul>
        </div>
        <div class="col-md-4">
            <h3 class="h6 fw-semibold">Jabatan Belum Dipetakan ({{ $unmapped['pegawai_jabatan_belum_dipetakan']->count() }} ASN)</h3>
            <ul class="ps-3 mb-0">
                @forelse ($unmapped['pegawai_jabatan_belum_dipetakan'] as $p)
                    <li>{{ $p->nama_pegawai }} &mdash; {{ $p->nama_jabatan }} ({{ $p->nama_organisasi }})</li>
                @empty
                    <li class="text-success list-unstyled">Semua jabatan penempatan telah dipetakan.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
