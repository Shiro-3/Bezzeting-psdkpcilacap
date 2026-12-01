@extends('layouts.app')

@section('title', 'Detail & Dokumen PPNS — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('ppns.index') }}" class="text-decoration-none">Data PPNS</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $item->pegawai?->nama_pegawai }}</li>
@endsection

@section('content')
@php $canWrite = auth()->user()?->canManageUnitData() ?? false; @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">{{ $item->pegawai?->nama_pegawai }}</h1>
        <p class="text-muted small mb-0">NIP: <span class="font-monospace">{{ $item->pegawai?->nip }}</span> &bull; {{ $item->pegawai?->penempatanAktif?->jabatan?->nama_jabatan ?? '-' }}</p>
    </div>
    <a href="{{ route('ppns.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="surface-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Informasi SK KEMENKUMHAM &amp; KTA PPNS</h2>
            <form action="{{ route('ppns.update', $item) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="instansi" class="form-label small fw-semibold">Instansi</label>
                        <input type="text" id="instansi" name="instansi" class="form-control form-control-sm" value="{{ old('instansi', $item->instansi) }}" @disabled(! $canWrite)>
                    </div>
                    <div class="col-md-6">
                        <label for="wilayah_kerja" class="form-label small fw-semibold">Wilayah Kerja</label>
                        <input type="text" id="wilayah_kerja" name="wilayah_kerja" class="form-control form-control-sm" value="{{ old('wilayah_kerja', $item->wilayah_kerja) }}" @disabled(! $canWrite)>
                    </div>
                    <div class="col-md-7">
                        <label for="nomor_skep_ppns" class="form-label small fw-semibold">Nomor S-KEP PPNS</label>
                        <input type="text" id="nomor_skep_ppns" name="nomor_skep_ppns" class="form-control form-control-sm" value="{{ old('nomor_skep_ppns', $item->nomor_skep_ppns) }}" @disabled(! $canWrite)>
                    </div>
                    <div class="col-md-5">
                        <label for="tanggal_sk" class="form-label small fw-semibold">Tanggal SK</label>
                        <input type="date" id="tanggal_sk" name="tanggal_sk" class="form-control form-control-sm" value="{{ old('tanggal_sk', $item->tanggal_sk?->format('Y-m-d')) }}" @disabled(! $canWrite)>
                    </div>
                    <div class="col-md-4">
                        <label for="nomor_kta_ppns" class="form-label small fw-semibold">Nomor KTA PPNS</label>
                        <input type="text" id="nomor_kta_ppns" name="nomor_kta_ppns" class="form-control form-control-sm" value="{{ old('nomor_kta_ppns', $item->nomor_kta_ppns) }}" @disabled(! $canWrite)>
                    </div>
                    <div class="col-md-4">
                        <label for="tanggal_kta" class="form-label small fw-semibold">Tanggal KTA</label>
                        <input type="date" id="tanggal_kta" name="tanggal_kta" class="form-control form-control-sm" value="{{ old('tanggal_kta', $item->tanggal_kta?->format('Y-m-d')) }}" @disabled(! $canWrite)>
                    </div>
                    <div class="col-md-4">
                        <label for="masa_berlaku_kta" class="form-label small fw-semibold">Masa Berlaku</label>
                        <input type="date" id="masa_berlaku_kta" name="masa_berlaku_kta" class="form-control form-control-sm" value="{{ old('masa_berlaku_kta', $item->masa_berlaku_kta?->format('Y-m-d')) }}" @disabled(! $canWrite)>
                    </div>
                </div>
                @if ($canWrite)
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-navy btn-sm">Simpan Perubahan</button>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="surface-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3">Dokumen PPNS (Terproteksi)</h2>
            @if ($canWrite)
                <form action="{{ route('ppns.dokumen.upload', $item) }}" method="POST" enctype="multipart/form-data" class="row g-2 mb-4 border-bottom pb-3">
                    @csrf
                    <div class="col-md-5">
                        <label for="kategori_dokumen" class="form-label small fw-semibold">Kategori Dokumen</label>
                        <select id="kategori_dokumen" name="kategori_dokumen" class="form-select form-select-sm" required>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label for="file_dok" class="form-label small fw-semibold">File (PDF/JPG/PNG, maks 5MB)</label>
                        <input type="file" id="file_dok" name="file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-teal btn-sm w-100">Unggah</button>
                    </div>
                </form>

                @if ($item->dokumen->isEmpty())
                    <x-empty-state title="Belum ada dokumen terunggah" description="Unggah BA Sumpah, Sertifikat, SK KEMENKUMHAM, atau KTA PPNS." />
                @else
                    <ul class="list-group list-group-flush small">
                        @foreach ($item->dokumen as $dok)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="badge bg-navy me-1">{{ $dok->kategori_dokumen }}</span>
                                    <span class="fw-semibold">{{ $dok->nama_file_asli }}</span>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        {{ number_format($dok->ukuran_file / 1024, 1) }} KB &bull; Diunggah {{ $dok->created_at->format('d/m/Y H:i') }}
                                    </div>
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('ppns.dokumen.download', $dok) }}" class="btn btn-sm btn-outline-primary">Unduh</a>
                                    <form action="{{ route('ppns.dokumen.destroy', $dok) }}" method="POST" data-confirm="Hapus dokumen {{ $dok->nama_file_asli }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @else
                <p class="text-muted small mb-0">Dokumen internal PPNS hanya dapat diakses oleh pengguna dengan hak akses administratif.</p>
            @endif
        </div>
    </div>
</div>
@endsection
