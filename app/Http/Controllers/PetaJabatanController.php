<?php

namespace App\Http\Controllers;

use App\Http\Requests\PetaJabatanRequest;
use App\Models\PetaJabatan;
use App\Models\UnitOrganisasi;
use App\Services\AuditLogService;
use App\Services\BezettingCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetaJabatanController extends Controller
{
    public function __construct(
        private readonly BezettingCalculationService $bezettingService,
        private readonly AuditLogService $auditLog
    ) {
    }

    public function index(Request $request): View
    {
        $filters = [
            'unit_organisasi_id' => $request->input('unit_organisasi_id'),
            'jenis_jabatan' => $request->input('jenis_jabatan'),
            'eselon' => $request->input('eselon'),
            'jenjang' => $request->input('jenjang'),
            'search' => $request->input('q'),
            'include_inactive' => $request->boolean('include_inactive'),
        ];

        $petaList = $this->bezettingService->getBezettingPerPetaJabatan($filters);

        return view('peta-jabatan.index', [
            'petaList' => $petaList,
            'unitOrganisasiList' => UnitOrganisasi::query()->where('is_active', true)->orderBy('nama_organisasi')->get(),
            'jenisJabatanOptions' => PetaJabatan::query()->whereNotNull('jenis_jabatan')->distinct()->pluck('jenis_jabatan'),
            'eselonOptions' => PetaJabatan::query()->whereNotNull('eselon')->distinct()->pluck('eselon'),
            'jenjangOptions' => PetaJabatan::query()->whereNotNull('jenjang')->distinct()->pluck('jenjang'),
        ]);
    }

    public function create(): View
    {
        return view('peta-jabatan.form', [
            'petaJabatan' => new PetaJabatan(['kebutuhan' => 1, 'is_active' => true]),
            'unitOrganisasiList' => UnitOrganisasi::query()->where('is_active', true)->orderBy('nama_organisasi')->get(),
        ]);
    }

    public function store(PetaJabatanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);

        $peta = PetaJabatan::query()->create($data);

        $this->auditLog->record('create_peta_jabatan', $peta, "Menambahkan Peta Jabatan: {$peta->nama_jabatan}", null, $peta->toArray());

        return redirect()->route('peta-jabatan.index')
            ->with('success', 'Data Master Peta Jabatan berhasil ditambahkan.');
    }

    public function show(PetaJabatan $petaJabatan): View
    {
        $calculated = $this->bezettingService->getBezettingPerPetaJabatan(['include_inactive' => true])
            ->firstWhere('id', $petaJabatan->id);

        $petaJabatan->load(['unitOrganisasi', 'jabatan']);

        return view('peta-jabatan.show', [
            'petaJabatan' => $petaJabatan,
            'calculated' => $calculated,
        ]);
    }

    public function edit(PetaJabatan $petaJabatan): View
    {
        return view('peta-jabatan.form', [
            'petaJabatan' => $petaJabatan,
            'unitOrganisasiList' => UnitOrganisasi::query()->where('is_active', true)->orderBy('nama_organisasi')->get(),
        ]);
    }

    public function update(PetaJabatanRequest $request, PetaJabatan $petaJabatan): RedirectResponse
    {
        $old = $petaJabatan->toArray();
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);

        $petaJabatan->update($data);

        $this->auditLog->record('update_peta_jabatan', $petaJabatan, "Memperbarui Peta Jabatan: {$petaJabatan->nama_jabatan}", $old, $petaJabatan->fresh()->toArray());

        return redirect()->route('peta-jabatan.index')
            ->with('success', 'Master Peta Jabatan berhasil diperbarui.');
    }

    public function destroy(PetaJabatan $petaJabatan): RedirectResponse
    {
        if ($petaJabatan->pemetaanJabatan()->exists()) {
            $petaJabatan->update(['is_active' => false]);
            $this->auditLog->record('deactivate_peta_jabatan', $petaJabatan, "Menonaktifkan Peta Jabatan: {$petaJabatan->nama_jabatan}");

            return redirect()->route('peta-jabatan.index')
                ->with('warning', 'Peta Jabatan masih digunakan dalam pemetaan jabatan sehingga dinonaktifkan.');
        }

        $old = $petaJabatan->toArray();
        $petaJabatan->delete();
        $this->auditLog->record('delete_peta_jabatan', null, "Menghapus Peta Jabatan #{$old['id']}", $old, null);

        return redirect()->route('peta-jabatan.index')
            ->with('success', 'Data Peta Jabatan berhasil dihapus.');
    }
}
