@extends('layouts.app')

@section('title', 'Detail Data Polsus — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('polsus.index') }}" class="text-decoration-none">Data Polsus</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $item->pegawai?->nama_pegawai }}</li>
@endsection

@section('content')
<div class="surface-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 fw-bold mb-0" style="color: #0f2c59;">{{ $item->pegawai?->nama_pegawai }}</h1>
        <a href="{{ route('polsus.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
    <dl class="row small mb-0">
        <dt class="col-sm-3 text-muted">NIP</dt><dd class="col-sm-9 font-monospace">{{ $item->pegawai?->nip }}</dd>
        <dt class="col-sm-3 text-muted">Jabatan</dt><dd class="col-sm-9">{{ $item->pegawai?->penempatanAktif?->jabatan?->nama_jabatan ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Penempatan</dt><dd class="col-sm-9">{{ $item->pegawai?->penempatanAktif?->unitKerja?->nama_unit ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">No. KTA Polsus</dt><dd class="col-sm-9 fw-bold">{{ $item->no_kta }}</dd>
        <dt class="col-sm-3 text-muted">Tanggal Terbit</dt><dd class="col-sm-9">{{ $item->tanggal_terbit?->format('d/m/Y') ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Keterangan</dt><dd class="col-sm-9">{{ $item->keterangan ?? '-' }}</dd>
    </dl>
</div>
@endsection
