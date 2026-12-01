@extends('layouts.app')

@section('title', 'Laporan Kepegawaian — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Laporan</li>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Pusat Pelaporan E-Bezetting</h1>
        <p class="text-muted small mb-0">Seluruh laporan dihasilkan langsung dari kondisi data aktual database pada saat diunduh.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.excel', ['type' => $selectedType]) }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> Ekspor Excel
        </a>
        <a href="{{ route('reports.pdf', ['type' => $selectedType]) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i> Ekspor PDF
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-3">
        <div class="surface-card p-2">
            <div class="list-group list-group-flush small">
                @foreach ($reports as $key => $label)
                    <a href="{{ route('reports.index', ['type' => $key]) }}"
                       class="list-group-item list-group-item-action rounded border-0 mb-1 {{ $selectedType === $key ? 'bg-navy text-white fw-semibold' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="surface-card p-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Preview: {{ $previewDataset['title'] }}</h2>
                <span class="badge text-bg-light border">{{ count($previewDataset['rows']) }} baris</span>
            </div>

            @if (empty($previewDataset['rows']))
                <x-empty-state title="Data laporan kosong" description="Belum ada data aktual untuk kategori laporan ini." />
            @else
                <div tabindex="0" role="region" aria-label="Preview {{ $previewDataset['title'] }}" class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            @foreach ($previewDataset['headers'] as $header)
                                <th>{{ $header }}</th>
                            @endforeach
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($previewDataset['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td>{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
