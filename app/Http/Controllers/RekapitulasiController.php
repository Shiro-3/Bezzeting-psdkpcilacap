<?php

namespace App\Http\Controllers;

use App\Models\UnitKerja;
use App\Services\BezettingCalculationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RekapitulasiController extends Controller
{
    public function __construct(private readonly BezettingCalculationService $bezettingService)
    {
    }

    public function unitKerja(Request $request): View
    {
        $unitKerjaId = $request->filled('unit_kerja_id') ? (int) $request->input('unit_kerja_id') : null;
        $jenisAsn = $request->filled('jenis_asn') ? (string) $request->input('jenis_asn') : null;

        $rekap = $this->bezettingService->getRekapUnitKerja($unitKerjaId, $jenisAsn);
        $unitKerjaList = UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get();

        return view('rekapitulasi.unit-kerja', compact('rekap', 'unitKerjaList'));
    }

    public function jabatan(Request $request): View
    {
        $unitKerjaId = $request->filled('unit_kerja_id') ? (int) $request->input('unit_kerja_id') : null;
        $jenisAsn = $request->filled('jenis_asn') ? (string) $request->input('jenis_asn') : null;

        $rekap = $this->bezettingService->getRekapJabatan($unitKerjaId, $jenisAsn);
        $unitKerjaList = UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get();

        return view('rekapitulasi.jabatan', compact('rekap', 'unitKerjaList'));
    }
}
