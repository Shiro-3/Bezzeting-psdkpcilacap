@extends('layouts.app')

@section('title', $pegawai->nama_pegawai.' — Detail Data ASN')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pegawai.index') }}" class="text-decoration-none">Data ASN</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $pegawai->nama_pegawai }}</li>
@endsection

@section('content')
<div class="surface-card p-4 mb-3">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h4 fw-bold mb-0" style="color: #0f2c59;">{{ $pegawai->nama_pegawai }}</h1>
                <x-status-badge :variant="$pegawai->jenis_asn === 'PNS' ? 'primary' : 'teal'" :text="$pegawai->jenis_asn" />
            </div>
            <div class="text-muted small">
                NIP: <span class="font-monospace fw-semibold">{{ $pegawai->nip }}</span>
                &bull; {{ $pegawai->penempatanAktif?->jabatan?->nama_jabatan ?? 'Belum ada jabatan aktif' }}
                &bull; {{ $pegawai->penempatanAktif?->unitKerja?->nama_unit ?? 'Belum ada unit kerja' }}
            </div>
        </div>
        <div class="d-flex gap-2">
            @if (auth()->user()?->canManageUnitData())
                <a href="{{ route('pegawai.edit', $pegawai) }}" class="btn btn-navy btn-sm">
                    <i class="bi bi-pencil me-1" aria-hidden="true"></i> Edit Data
                </a>
            @endif
            <a href="{{ route('pegawai.index') }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
        </div>
    </div>
</div>

<div class="surface-card" data-ebz-tabs>
    <div role="tablist" aria-label="Kelompok Informasi Pegawai" class="ebz-tablist">
        <button type="button" role="tab" id="tab-identitas" data-panel="panel-identitas" class="ebz-tab" aria-selected="true" tabindex="0">Identitas &amp; Kepegawaian</button>
        <button type="button" role="tab" id="tab-pangkat" data-panel="panel-pangkat" class="ebz-tab" aria-selected="false" tabindex="-1">Pangkat &amp; Pendidikan</button>
        <button type="button" role="tab" id="tab-penempatan" data-panel="panel-penempatan" class="ebz-tab" aria-selected="false" tabindex="-1">Penempatan</button>
        <button type="button" role="tab" id="tab-kewenangan" data-panel="panel-kewenangan" class="ebz-tab" aria-selected="false" tabindex="-1">Kewenangan</button>
        <button type="button" role="tab" id="tab-kompetensi" data-panel="panel-kompetensi" class="ebz-tab" aria-selected="false" tabindex="-1">Kompetensi Khusus</button>
        <button type="button" role="tab" id="tab-kontak" data-panel="panel-kontak" class="ebz-tab" aria-selected="false" tabindex="-1">Kontak</button>
    </div>

    <div role="tabpanel" id="panel-identitas" aria-labelledby="tab-identitas" tabindex="0">
        <div class="p-4 row g-3">
            <div class="col-md-6">
                <h2 class="h6 fw-bold mb-3 text-primary">Identitas</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted">NIP</dt>
                    <dd class="col-sm-8 font-monospace">{{ $pegawai->nip }}</dd>
                    <dt class="col-sm-4 text-muted">Nama Pegawai</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $pegawai->nama_pegawai }}</dd>
                    <dt class="col-sm-4 text-muted">LHKPN</dt>
                    <dd class="col-sm-8">{{ $pegawai->lhkpn ?? '-' }}</dd>
                </dl>
            </div>
            <div class="col-md-6">
                <h2 class="h6 fw-bold mb-3 text-primary">Kepegawaian</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted">Jenis ASN</dt>
                    <dd class="col-sm-8">{{ $pegawai->jenis_asn }}</dd>
                    <dt class="col-sm-4 text-muted">Status</dt>
                    <dd class="col-sm-8">{{ $pegawai->status ?? '-' }}</dd>
                    <dt class="col-sm-4 text-muted">JFU / JFT</dt>
                    <dd class="col-sm-8">{{ $pegawai->jfu_jft ?? '-' }}</dd>
                    <dt class="col-sm-4 text-muted">Grade</dt>
                    <dd class="col-sm-8">{{ $pegawai->grade ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div role="tabpanel" id="panel-pangkat" aria-labelledby="tab-pangkat" hidden="until-found">
        <div class="p-4 row g-3">
            <div class="col-md-6">
                <h2 class="h6 fw-bold mb-3 text-primary">Pangkat dan Golongan</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-5 text-muted">Golongan</dt>
                    <dd class="col-sm-7">{{ $pegawai->golongan ?? '-' }}</dd>
                    <dt class="col-sm-5 text-muted">Pangkat</dt>
                    <dd class="col-sm-7">{{ $pegawai->pangkat ?? '-' }}</dd>
                    <dt class="col-sm-5 text-muted">TMT Pangkat/Golongan</dt>
                    <dd class="col-sm-7">{{ $pegawai->tmt_pangkat_golongan?->format('d/m/Y') ?? '-' }}</dd>
                </dl>
            </div>
            <div class="col-md-6">
                <h2 class="h6 fw-bold mb-3 text-primary">Pendidikan</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-5 text-muted">Jenjang Pendidikan</dt>
                    <dd class="col-sm-7">{{ $pegawai->pendidikan ?? '-' }}</dd>
                    <dt class="col-sm-5 text-muted">Jurusan Pendidikan</dt>
                    <dd class="col-sm-7">{{ $pegawai->jurusan_pendidikan ?? '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div role="tabpanel" id="panel-penempatan" aria-labelledby="tab-penempatan" hidden="until-found">
        <div class="p-4">
            <h2 class="h6 fw-bold mb-3 text-primary">Riwayat &amp; Penempatan Berlaku</h2>
            @if ($pegawai->penempatan->isEmpty())
                <x-empty-state title="Belum ada riwayat penempatan" description="Edit data pegawai untuk menetapkan Unit Kerja dan Jabatan." />
            @else
                <div tabindex="0" role="region" aria-label="Riwayat Penempatan" class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Unit Kerja</th>
                            <th>Jabatan</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th class="text-center">Status</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($pegawai->penempatan as $pen)
                            <tr>
                                <td>{{ $pen->unitKerja?->nama_unit }}</td>
                                <td>{{ $pen->jabatan?->nama_jabatan }}</td>
                                <td>{{ $pen->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $pen->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="text-center">
                                    @if ($pen->is_current)
                                        <x-status-badge variant="success" text="Berlaku (Dihitung Bezetting)" />
                                    @else
                                        <x-status-badge variant="secondary" text="Histori" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div role="tabpanel" id="panel-kewenangan" aria-labelledby="tab-kewenangan" hidden="until-found">
        <div class="p-4">
            <h2 class="h6 fw-bold mb-3 text-primary">Kewenangan Pegawai</h2>
            @if ($pegawai->pegawaiKewenangan->isEmpty())
                <p class="text-muted small mb-0">Belum ada kewenangan yang ditetapkan.</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($pegawai->pegawaiKewenangan as $pk)
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <div>
                                <div class="fw-semibold">{{ $pk->kewenangan?->nama_kewenangan }}</div>
                                <div class="small text-muted">SK: {{ $pk->nomor_sk ?? '-' }} ({{ $pk->tanggal_sk?->format('d/m/Y') ?? '-' }})</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div role="tabpanel" id="panel-kompetensi" aria-labelledby="tab-kompetensi" hidden="until-found">
        <div class="p-4 row g-3 small">
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <h3 class="h6 fw-bold">Pengawas Perikanan</h3>
                    <div>Diklat ASN: {{ $pegawai->diklat_pengawas_perikanan ?? '-' }}</div>
                    @if ($pegawai->pengawasPerikanan)
                        <div class="mt-2">Organisasi: {{ $pegawai->pengawasPerikanan->nama_organisasi ?? '-' }}</div>
                        <div>Kewenangan: {{ $pegawai->pengawasPerikanan->kewenangan?->nama_kewenangan ?? '-' }}</div>
                    @else
                        <div class="text-muted mt-2">Belum tercatat pada modul Pengawas Perikanan.</div>
                    @endif
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <h3 class="h6 fw-bold">Polsus</h3>
                    <div>Sertifikat ASN: {{ $pegawai->polsus_nomor_sertifikat ?? '-' }}</div>
                    @if ($pegawai->dataPolsus)
                        <div class="mt-2">No. KTA Polsus: <strong>{{ $pegawai->dataPolsus->no_kta }}</strong></div>
                    @else
                        <div class="text-muted mt-2">Belum tercatat pada modul Polsus.</div>
                    @endif
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <h3 class="h6 fw-bold">PPNS</h3>
                    @if ($pegawai->dataPpns)
                        <div>No. S-KEP: {{ $pegawai->dataPpns->nomor_skep_ppns ?? '-' }}</div>
                        <div>No. KTA PPNS: {{ $pegawai->dataPpns->nomor_kta_ppns ?? '-' }}</div>
                        <div>Masa Berlaku: {{ $pegawai->dataPpns->masa_berlaku_kta?->format('d/m/Y') ?? '-' }}</div>
                        <a href="{{ route('ppns.show', $pegawai->dataPpns) }}" class="btn btn-sm btn-outline-primary mt-2">Lihat Dokumen PPNS</a>
                    @else
                        <div class="text-muted">Belum tercatat pada modul PPNS.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div role="tabpanel" id="panel-kontak" aria-labelledby="tab-kontak" hidden="until-found">
        <div class="p-4 small">
            <h2 class="h6 fw-bold mb-3 text-primary">Kontak Pegawai</h2>
            <dl class="row mb-0">
                <dt class="col-sm-3 text-muted">No. HP</dt>
                <dd class="col-sm-9">{{ $pegawai->no_hp ?? '-' }}</dd>
                <dt class="col-sm-3 text-muted">Email Aktif</dt>
                <dd class="col-sm-9">{{ $pegawai->email_aktif ?? '-' }}</dd>
                <dt class="col-sm-3 text-muted">Email KKP</dt>
                <dd class="col-sm-9">{{ $pegawai->email_kkp ?? '-' }}</dd>
            </dl>
        </div>
    </div>
</div>
@endsection
