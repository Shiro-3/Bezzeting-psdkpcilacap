@extends('layouts.app')

@section('title', 'Dashboard — E-Bezetting PSDKP Cilacap')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Dashboard Kondisi Kepegawaian &amp; Bezetting</h1>
        <p class="text-muted small mb-0">Ringkasan data aktual ASN, Peta Jabatan, dan kebutuhan pegawai Pangkalan PSDKP Cilacap.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('bezetting.index') }}" class="btn btn-navy btn-sm">
            <i class="bi bi-calculator me-1" aria-hidden="true"></i> Analisis Bezetting
        </a>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i> Laporan
        </a>
    </div>
</div>

@if ($summary['unmapped_count'] > 0 || $summary['unmapped_units_count'] > 0)
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="status">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-diamond-fill fs-5" aria-hidden="true"></i>
            <div>
                <strong>Perhatian Pemetaan:</strong>
                Terdapat <strong>{{ $summary['unmapped_count'] }}</strong> pegawai dan <strong>{{ $summary['unmapped_units_count'] }}</strong> unit kerja yang belum terpetakan ke Peta Jabatan sehingga belum masuk perhitungan Bezetting.
            </div>
        </div>
        @if (auth()->user()?->canManageKepegawaian())
            <a href="{{ route('pemetaan.index') }}" class="btn btn-sm btn-warning fw-semibold">Kelola Pemetaan</a>
        @else
            <a href="{{ route('bezetting.index', ['#unmapped']) }}" class="btn btn-sm btn-warning fw-semibold">Lihat Detail</a>
        @endif
    </div>
@endif

{{-- 10 Required Statistical Cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card label="Total PNS" :value="number_format($summary['total_pns'])" icon="bi-person-badge" tone="primary" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card label="Total PPPK" :value="number_format($summary['total_pppk'])" icon="bi-person-vcard" tone="teal" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card label="Total ASN" :value="number_format($summary['total_asn'])" icon="bi-people-fill" tone="info" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card label="Unit Kerja" :value="number_format($summary['jumlah_unit_kerja'])" icon="bi-building" tone="primary" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card label="Unit Organisasi" :value="number_format($summary['jumlah_unit_organisasi'])" icon="bi-diagram-2" tone="teal" />
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <x-stat-card label="Jabatan Peta" :value="number_format($summary['jumlah_jabatan_peta'])" icon="bi-briefcase" tone="info" />
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Kebutuhan Pegawai" :value="number_format($summary['total_kebutuhan'])" icon="bi-clipboard-check" tone="primary" hint="Berdasarkan Master Peta Jabatan" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Total Bezetting Terpetakan" :value="number_format($summary['total_bezetting'])" icon="bi-person-check-fill" tone="teal" :hint="'Pemenuhan: '.$summary['persentase_pemenuhan_total'].'%'" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Jumlah Kekurangan (-)" :value="number_format($summary['jumlah_kekurangan'])" icon="bi-arrow-down-circle" tone="danger" hint="Total selisih negatif" />
    </div>
    <div class="col-6 col-lg-3">
        <x-stat-card label="Jumlah Kelebihan (+)" :value="number_format($summary['jumlah_kelebihan'])" icon="bi-arrow-up-circle" tone="warning" hint="Total selisih positif" />
    </div>
</div>

@php
    $komposisiChart = [
        'type' => 'doughnut',
        'data' => [
            'labels' => ['PNS', 'PPPK'],
            'datasets' => [[
                'data' => [$summary['total_pns'], $summary['total_pppk']],
                'backgroundColor' => ['#0f2c59', '#0d9488'],
            ]],
        ],
        'options' => ['responsive' => true, 'maintainAspectRatio' => false],
    ];

    $unitLabels = $summary['rekap_unit_kerja']->pluck('nama_unit')->values()->all();
    $unitPns = $summary['rekap_unit_kerja']->pluck('jumlah_pns')->values()->all();
    $unitPppk = $summary['rekap_unit_kerja']->pluck('jumlah_pppk')->values()->all();
    $unitChart = [
        'type' => 'bar',
        'data' => [
            'labels' => $unitLabels,
            'datasets' => [
                ['label' => 'PNS', 'data' => $unitPns, 'backgroundColor' => '#0f2c59'],
                ['label' => 'PPPK', 'data' => $unitPppk, 'backgroundColor' => '#0d9488'],
            ],
        ],
        'options' => [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'scales' => ['x' => ['stacked' => true], 'y' => ['stacked' => true, 'beginAtZero' => true]],
        ],
    ];

    $topJabatan = $summary['rekap_jabatan']->take(8);
    $jabatanChart = [
        'type' => 'bar',
        'data' => [
            'labels' => $topJabatan->pluck('nama_jabatan')->values()->all(),
            'datasets' => [[
                'label' => 'Jumlah Pegawai',
                'data' => $topJabatan->pluck('jumlah_pegawai')->values()->all(),
                'backgroundColor' => '#334e68',
            ]],
        ],
        'options' => [
            'indexAxis' => 'y',
            'responsive' => true,
            'maintainAspectRatio' => false,
            'scales' => ['x' => ['beginAtZero' => true]],
        ],
    ];

    $orgStats = $summary['statistik_unit_organisasi'];
    $bezettingChart = [
        'type' => 'bar',
        'data' => [
            'labels' => $orgStats->pluck('nama_organisasi')->values()->all(),
            'datasets' => [
                ['label' => 'Kebutuhan', 'data' => $orgStats->pluck('kebutuhan')->values()->all(), 'backgroundColor' => '#94a3b8'],
                ['label' => 'Total Bezetting', 'data' => $orgStats->pluck('total_bezetting')->values()->all(), 'backgroundColor' => '#0f2c59'],
            ],
        ],
        'options' => [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'scales' => ['y' => ['beginAtZero' => true]],
        ],
    ];
@endphp

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="surface-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Komposisi PNS &amp; PPPK</h2>
            <div style="height: 250px;">
                <canvas data-chart='@json($komposisiChart)' aria-label="Grafik komposisi PNS dan PPPK" role="img"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="surface-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Rekap Pegawai per Unit Kerja</h2>
            <div style="height: 250px;">
                <canvas data-chart='@json($unitChart)' aria-label="Grafik rekap pegawai per unit kerja" role="img"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="surface-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Rekap Pegawai per Jabatan (Top 8)</h2>
            <div style="height: 270px;">
                <canvas data-chart='@json($jabatanChart)' aria-label="Grafik rekap pegawai per jabatan" role="img"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="surface-card p-3 h-100">
            <h2 class="h6 fw-bold mb-3">Kondisi Kebutuhan &amp; Bezetting per Unit Organisasi</h2>
            <div style="height: 270px;">
                <canvas data-chart='@json($bezettingChart)' aria-label="Grafik perbandingan kebutuhan dan bezetting" role="img"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="surface-card p-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 id="org-stats-title" class="h6 fw-bold mb-0">Statistik Unit Organisasi</h2>
        <a href="{{ route('bezetting.index') }}" class="btn btn-sm btn-outline-primary">Lihat Analisis Lengkap</a>
    </div>

    @if ($orgStats->isEmpty())
        <x-empty-state title="Belum ada data Unit Organisasi pada Peta Jabatan"
                       description="Tambahkan Unit Organisasi dan Master Peta Jabatan untuk melihat statistik Bezetting."
                       icon="bi-diagram-3" />
    @else
        <div tabindex="0" role="region" aria-labelledby="org-stats-title" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Unit Organisasi</th>
                    <th class="text-end">Jabatan</th>
                    <th class="text-end">Kebutuhan</th>
                    <th class="text-end">PNS</th>
                    <th class="text-end">PPPK</th>
                    <th class="text-end">Total Bezetting</th>
                    <th class="text-center">+/-</th>
                    <th class="text-end">Pemenuhan</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($orgStats as $org)
                    <tr>
                        <th scope="row" class="fw-semibold">{{ $org->nama_organisasi }}</th>
                        <td class="text-end">{{ $org->jumlah_jabatan }}</td>
                        <td class="text-end fw-semibold">{{ $org->kebutuhan }}</td>
                        <td class="text-end">{{ $org->bezetting_pns }}</td>
                        <td class="text-end">{{ $org->bezetting_pppk }}</td>
                        <td class="text-end fw-bold">{{ $org->total_bezetting }}</td>
                        <td class="text-center">
                            @if ($org->selisih > 0)
                                <x-status-badge variant="warning" :text="$org->indikator" />
                            @elseif ($org->selisih < 0)
                                <x-status-badge variant="danger" :text="$org->indikator" />
                            @else
                                <x-status-badge variant="success" text="0" />
                            @endif
                        </td>
                        <td class="text-end">{{ $org->persentase_pemenuhan }}%</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
