@extends('layouts.app')

@section('title', 'Impor Excel — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Impor Excel</li>
@endsection

@section('content')
<div class="mb-3">
    <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Impor Data Excel</h1>
    <p class="text-muted small mb-0">Unggah file Excel untuk melihat preview, validasi kolom/NIP/duplikat, lalu simpan secara atomik (upsert aman tanpa menghapus data lama).</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="surface-card p-4">
            <h2 class="h6 fw-bold mb-3">1. Unggah &amp; Preview File</h2>
            <form action="{{ route('import.preview') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="import-entity" class="form-label fw-semibold">Jenis Entitas <span class="text-danger">*</span></label>
                    <select id="import-entity" name="entity" class="form-select" required>
                        @foreach ($entities as $key => $meta)
                            <option value="{{ $key }}" @selected(($preview['entity'] ?? old('entity')) === $key)>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="import-file" class="form-label fw-semibold">File Excel (.xlsx / .xls / .csv) <span class="text-danger">*</span></label>
                    <input type="file" id="import-file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                </div>

                <button type="submit" class="btn btn-navy w-100">
                    <i class="bi bi-eye me-1" aria-hidden="true"></i> Preview &amp; Validasi
                </button>
            </form>

            <hr class="my-4">
            <h3 class="h6 fw-bold mb-2">Unduh Template Format Excel</h3>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($entities as $key => $meta)
                    <a href="{{ route('import.template', $key) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-download me-1" aria-hidden="true"></i> {{ $meta['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        @if ($result)
            <div class="surface-card p-4 mb-3 border-success">
                <h2 class="h6 fw-bold text-success mb-2">Laporan Hasil Impor</h2>
                <p class="mb-2 small">
                    Berhasil diproses: <strong>{{ $result['success_count'] }}</strong> baris &bull;
                    Gagal: <strong>{{ $result['failed_count'] }}</strong> baris.
                </p>
                @if (! empty($result['failed_rows']))
                    <ul class="small text-danger mb-0">
                        @foreach ($result['failed_rows'] as $f)
                            <li>Baris {{ $f['row_number'] }}: {{ $f['reason'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @if ($preview)
            <div class="surface-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-0">2. Preview Impor: {{ $preview['label'] }}</h2>
                        <div class="small text-muted">
                            Valid: <strong class="text-success">{{ $preview['valid_count'] }}</strong> &bull;
                            Bermasalah: <strong class="text-danger">{{ $preview['error_count'] }}</strong> &bull;
                            Duplikat dalam file: <strong>{{ $preview['duplicate_count'] }}</strong>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <form action="{{ route('import.cancel') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Batal</button>
                        </form>
                        @if (empty($preview['header_errors']) && $preview['valid_count'] > 0)
                            <form action="{{ route('import.commit') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-teal btn-sm">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Simpan {{ $preview['valid_count'] }} Baris Valid
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if (! empty($preview['header_errors']))
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            @foreach ($preview['header_errors'] as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @elseif (empty($preview['rows']))
                    <x-empty-state title="Tidak ada baris data" description="Pastikan file memiliki data di bawah baris header." />
                @else
                    <div tabindex="0" role="region" aria-label="Preview Hasil Validasi Impor" class="table-wrapper">
                        <table>
                            <thead>
                            <tr>
                                <th>Baris</th>
                                <th>Aksi</th>
                                <th>Ringkasan Data</th>
                                <th>Status Validasi</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($preview['rows'] as $r)
                                <tr>
                                    <td>{{ $r['row_number'] }}</td>
                                    <td><span class="badge text-bg-light border">{{ strtoupper($r['action']) }}</span></td>
                                    <td class="small">{{ collect($r['data'])->take(4)->map(fn($v, $k) => "$k: $v")->implode(' | ') }}</td>
                                    <td>
                                        @if ($r['is_valid'])
                                            <x-status-badge variant="success" text="Valid" />
                                        @else
                                            <x-status-badge variant="danger" text="Error" />
                                            <div class="small text-danger mt-1">{{ implode('; ', $r['errors']) }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @else
            <div class="surface-card p-4">
                <x-empty-state title="Menunggu File Excel" description="Pilih jenis entitas dan unggah file Excel di panel sebelah kiri untuk memulai preview." icon="bi-file-earmark-spreadsheet" />
            </div>
        @endif
    </div>
</div>
@endsection
