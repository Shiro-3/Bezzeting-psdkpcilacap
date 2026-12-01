@extends('layouts.app')

@section('title', 'Rekapitulasi PNS/PPPK per Unit Kerja — E-Bezetting')

@section('breadcrumb')
    <li class="breadcrumb-item">Rekapitulasi</li>
    <li class="breadcrumb-item active" aria-current="page">Per Unit Kerja</li>
@endsection

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: #0f2c59;">Rekapitulasi PNS &amp; PPPK per Unit Kerja</h1>
        <p class="text-muted small mb-0">Dihitung langsung secara dinamis dari penempatan aktif pegawai pada database.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.excel', ['type' => 'rekap_unit_kerja']) }}" class="btn btn-outline-success btn-sm">Ekspor Excel</a>
        <a href="{{ route('reports.pdf', ['type' => 'rekap_unit_kerja']) }}" class="btn btn-outline-danger btn-sm">Ekspor PDF</a>
    </div>
</div>

<div class="surface-card p-3 mb-3">
    <search>
        <form action="{{ route('rekap.unit-kerja') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="ruk-uk" class="form-label small fw-semibold">Unit Kerja</label>
                <select id="ruk-uk" name="unit_kerja_id" class="form-select form-select-sm">
                    <option value="">Semua Unit Kerja</option>
                    @foreach ($unitKerjaList as $uk)
                        <option value="{{ $uk->id }}" @selected((string) request('unit_kerja_id') === (string) $uk->id)>{{ $uk->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="ruk-jenis" class="form-label small fw-semibold">Jenis ASN</label>
                <select id="ruk-jenis" name="jenis_asn" class="form-select form-select-sm">
                    <option value="">Semua (PNS &amp; PPPK)</option>
                    <option value="PNS" @selected(request('jenis_asn') === 'PNS')>PNS</option>
                    <option value="PPPK" @selected(request('jenis_asn') === 'PPPK')>PPPK</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-navy btn-sm">Filter</button>
                <a href="{{ route('rekap.unit-kerja') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </search>
</div>

<div class="surface-card p-3">
    @if ($rekap->isEmpty())
        <x-empty-state title="Belum ada data rekap Unit Kerja" description="Tambahkan Master Unit Kerja dan penempatan Data ASN." />
    @else
        <div tabindex="0" role="region" aria-label="Tabel Rekapitulasi PNS dan PPPK per Unit Kerja" class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Unit</th>
                    <th>Unit Kerja</th>
                    <th class="text-end">Jumlah PNS</th>
                    <th class="text-end">Jumlah PPPK</th>
                    <th class="text-end">Total ASN</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($rekap as $idx => $row)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="font-monospace">{{ $row->kode_unit }}</td>
                        <th scope="row" class="fw-semibold">{{ $row->nama_unit }}</th>
                        <td class="text-end">{{ $row->jumlah_pns }}</td>
                        <td class="text-end">{{ $row->jumlah_pppk }}</td>
                        <td class="text-end fw-bold">{{ $row->total_asn }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr>
                    <th colspan="3">TOTAL KESELURUHAN</th>
                    <td class="text-end">{{ $rekap->sum('jumlah_pns') }}</td>
                    <td class="text-end">{{ $rekap->sum('jumlah_pppk') }}</td>
                    <td class="text-end">{{ $rekap->sum('total_asn') }}</td>
                </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>
@endsection
