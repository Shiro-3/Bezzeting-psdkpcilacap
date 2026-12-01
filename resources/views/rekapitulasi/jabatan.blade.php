@extends('layouts.app')

@section('title', 'Rekapitulasi Pegawai per Jabatan — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item">Rekapitulasi</li>
    <li class="breadcrumb-item active" aria-current="page">Per Jabatan</li>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Rekapitulasi Pegawai per Jabatan</h1>
        <p class="text-muted small mb-0">Distribusi ASN berdasarkan referensi jabatan penempatan saat ini.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.excel', ['type' => 'rekap_jabatan']) }}" class="btn btn-outline-success btn-sm">Ekspor Excel</a>
        <a href="{{ route('reports.pdf', ['type' => 'rekap_jabatan']) }}" class="btn btn-outline-danger btn-sm">Ekspor PDF</a>
    </div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('rekap.jabatan') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="rjab-uk" class="form-label small fw-semibold">Filter Unit Kerja</label>
                <select id="rjab-uk" name="unit_kerja_id" class="form-select form-select-sm">
                    <option value="">Semua Unit Kerja</option>
                    @foreach ($unitKerjaList as $uk)
                        <option value="{{ $uk->id }}" @selected((string) request('unit_kerja_id') === (string) $uk->id)>{{ $uk->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="rjab-jenis" class="form-label small fw-semibold">Jenis ASN</label>
                <select id="rjab-jenis" name="jenis_asn" class="form-select form-select-sm">
                    <option value="">Semua (PNS &amp; PPPK)</option>
                    <option value="PNS" @selected(request('jenis_asn') === 'PNS')>PNS</option>
                    <option value="PPPK" @selected(request('jenis_asn') === 'PPPK')>PPPK</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">Filter</button>
                <a href="{{ route('rekap.jabatan') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

@php
    $chartData = [
        'type' => 'bar',
        'data' => [
            'labels' => $rekap->take(12)->pluck('nama_jabatan')->values()->all(),
            'datasets' => [
                ['label' => 'PNS', 'data' => $rekap->take(12)->pluck('jumlah_pns')->values()->all(), 'backgroundColor' => '#0f2c59'],
                ['label' => 'PPPK', 'data' => $rekap->take(12)->pluck('jumlah_pppk')->values()->all(), 'backgroundColor' => '#0d9488'],
            ],
        ],
        'options' => [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true, 'beginAtZero' => true]],
        ],
    ];
@endphp

@if ($rekap->isNotEmpty())
    <div class="surface-card p-3 mb-3">
        <h2 class="h6 fw-bold mb-3">Grafik Rekapitulasi per Jabatan (Top 12)</h2>
        <div style="height: 260px;">
            <canvas data-chart='@json($chartData)' aria-label="Grafik rekapitulasi pegawai per jabatan" role="img"></canvas>
        </div>
    </div>
@endif

<div class="surface-card p-3">
    @if ($rekap->isEmpty())
        <x-empty-state title="Belum ada data jabatan" description="Tambahkan Referensi Jabatan dan penempatan Data ASN." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel Rekapitulasi Pegawai per Jabatan" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Jabatan</th>
                    <th>Jabatan</th>
                    <th class="text-end">PNS</th>
                    <th class="text-end">PPPK</th>
                    <th class="text-end">Jumlah Pegawai</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($rekap as $idx => $row)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-monospace">{{ $row->kode_jabatan }}</td>
                        <th scope="row" class="fw-semibold">{{ $row->nama_jabatan }}</th>
                        <td class="text-end">{{ $row->jumlah_pns }}</td>
                        <td class="text-end">{{ $row->jumlah_pppk }}</td>
                        <td class="text-end fw-bold">{{ $row->jumlah_pegawai }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="3">TOTAL KESELURUHAN</th>
                    <td class="text-end">{{ $rekap->sum('jumlah_pns') }}</td>
                    <td class="text-end">{{ $rekap->sum('jumlah_pppk') }}</td>
                    <td class="text-end">{{ $rekap->sum('jumlah_pegawai') }}</td>
                </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
@endsection
