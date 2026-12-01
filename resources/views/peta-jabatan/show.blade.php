@extends('layouts.app')

@section('title', $petaJabatan->nama_jabatan.' — Detail Peta Jabatan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('peta-jabatan.index') }}" class="text-decoration-none">Master Peta Jabatan</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $petaJabatan->nama_jabatan }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">{{ $petaJabatan->nama_jabatan }}</h1>
        <p class="text-muted small mb-0">{{ $petaJabatan->unitOrganisasi?->nama_organisasi }} &mdash; {{ $petaJabatan->kedudukan_peta ?? 'Kedudukan Peta' }}</p>
    </div>
    <div class="d-flex gap-2">
        @if (auth()->user()?->canManageKepegawaian())
            <a href="{{ route('peta-jabatan.edit', $petaJabatan) }}" class="btn btn-navy btn-sm">Edit</a>
        @endif
        <a href="{{ route('peta-jabatan.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><x-stat-card label="Kebutuhan" :value="$calculated?->kebutuhan ?? $petaJabatan->kebutuhan" icon="bi-clipboard-check" tone="primary" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Bezetting PNS" :value="$calculated?->bezetting_pns ?? 0" icon="bi-person-badge" tone="info" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Bezetting PPPK" :value="$calculated?->bezetting_pppk ?? 0" icon="bi-person-vcard" tone="teal" /></div>
    <div class="col-6 col-md-3"><x-stat-card label="Indikator +/-" :value="$calculated?->indikator ?? '0'" icon="bi-calculator" :tone="($calculated?->selisih ?? 0) < 0 ? 'danger' : (($calculated?->selisih ?? 0) > 0 ? 'warning' : 'success')" /></div>
</div>

<div class="surface-card p-4">
    <h2 class="h6 fw-bold mb-3">Informasi Jabatan &amp; Pemetaan Nomenklatur</h2>
    <dl class="row small mb-4">
        <dt class="col-sm-3 text-muted">Jenis Jabatan</dt>
        <dd class="col-sm-9">{{ $petaJabatan->jenis_jabatan ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Eselon</dt>
        <dd class="col-sm-9">{{ $petaJabatan->eselon ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Jabatan Fungsional</dt>
        <dd class="col-sm-9">{{ $petaJabatan->jabatan_fungsional ?? '-' }}</dd>
        <dt class="col-sm-3 text-muted">Jenjang</dt>
        <dd class="col-sm-9">{{ $petaJabatan->jenjang ?? '-' }}</dd>
    </dl>

    <h3 class="h6 fw-bold mb-2">Jabatan ASN yang Dipetakan ke Baris Ini</h3>
    @if ($petaJabatan->jabatan->isEmpty())
        <p class="text-muted small mb-0">Belum ada jabatan ASN yang dipetakan ke posisi peta jabatan ini.</p>
    @else
        <ul class="list-group list-group-flush small">
            @foreach ($petaJabatan->jabatan as $jab)
                <li class="list-group-item px-0">{{ $jab->kode_jabatan }} &mdash; {{ $jab->nama_jabatan }}</li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
