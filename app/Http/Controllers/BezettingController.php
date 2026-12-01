<?php

namespace App\Http\Controllers;

use App\Models\PetaJabatan;
use App\Models\UnitOrganisasi;
use App\Services\BezettingCalculationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BezettingController extends Controller
{
    public function __construct(private readonly BezettingCalculationService $bezettingService)
    {
    }

    public function index(Request $request): View
    {
        $filters = [
            'unit_organisasi_id' => $request->input('unit_organisasi_id'),
            'jenis_jabatan' => $request->input('jenis_jabatan'),
            'eselon' => $request->input('eselon'),
            'jenjang' => $request->input('jenjang'),
            'status_bezetting' => $request->input('status_bezetting'),
            'search' => $request->input('q'),
        ];

        $rows = $this->bezettingService->getBezettingPerPetaJabatan($filters);
        $orgStats = $this->bezettingService->getStatistikUnitOrganisasi($rows);
        $unmapped = $this->bezettingService->getUnmappedSummary();

        return view('bezetting.index', [
            'rows' => $rows,
            'orgStats' => $orgStats,
            'unmapped' => $unmapped,
            'unitOrganisasiList' => UnitOrganisasi::query()->where('is_active', true)->orderBy('nama_organisasi')->get(),
            'jenisJabatanOptions' => PetaJabatan::query()->whereNotNull('jenis_jabatan')->distinct()->pluck('jenis_jabatan'),
            'eselonOptions' => PetaJabatan::query()->whereNotNull('eselon')->distinct()->pluck('eselon'),
            'jenjangOptions' => PetaJabatan::query()->whereNotNull('jenjang')->distinct()->pluck('jenjang'),
        ]);
    }
}
