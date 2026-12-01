@extends('layouts.app')

@section('title', 'Detail Pengawas Perikanan — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pengawas-perikanan.index') }}" class="text-decoration-none">Pengawas Perikanan</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $item->pegawai?->nama_pegawai }}</li>
@endsection

@section('content')
<div class="surface-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 fw-bold mb-0" style="color: #0f2c59;">{{ $item->pegawai?->nama_pegawai }}</h1>
        <a href="{{ route('pengawas-perikanan.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">NIP</dt><dd class="col-sm-9 font-monospace">{{ $item->pegawai?->nip }}</dd>
        <dt class="col-sm-3 text-muted">Jenis ASN</dt><dd class="col-sm-9">{{ $item->pegawai?->jenis_asn }}</dd>
        <dt class="col-sm-3 text-muted">Pangkat / Golongan</dt><dd class="col-sm-9">{{ $item->pegawai?->pangkat }} ({{ $item->pegawai?->golongan }})</dd>
        <dt class="col-sm-3 text-muted">Unit Kerja</dt><dd class="col-sm-9">{{ $item->pegawai?->penempatanAktif?->unitKerja?->nama_unit ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Nama Organisasi</dt><dd class="col-sm-9">{{ $item->nama_organisasi ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Kewenangan</dt><dd class="col-sm-9">{{ $item->kewenangan?->nama_kewenangan ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Keterangan</dt><dd class="col-sm-9">{{ $item->keterangan ?? '-' }}</dd>
    </dl>
</div>
@endsection
