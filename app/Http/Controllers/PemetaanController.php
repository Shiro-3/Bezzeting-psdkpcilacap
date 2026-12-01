<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\PemetaanJabatan;
use App\Models\PemetaanUnit;
use App\Models\PetaJabatan;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Services\AuditLogService;
use App\Services\BezettingCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PemetaanController extends Controller
{
    public function __construct(
        private readonly BezettingCalculationService $bezettingService,
        private readonly AuditLogService $auditLog
    ) {
    }

    public function index(): View
    {
        $pemetaanUnit = PemetaanUnit::query()
            ->with(['unitKerja', 'unitOrganisasi'])
            ->orderByDesc('is_active')
            ->get();

        $pemetaanJabatan = PemetaanJabatan::query()
            ->with(['jabatan', 'petaJabatan.unitOrganisasi'])
            ->orderByDesc('is_active')
            ->get();

        $unitKerjaList = UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get();
        $unitOrganisasiList = UnitOrganisasi::query()->where('is_active', true)->orderBy('nama_organisasi')->get();
        $jabatanList = Jabatan::query()->where('is_active', true)->orderBy('nama_jabatan')->get();
        $petaJabatanList = PetaJabatan::query()->with('unitOrganisasi')->where('is_active', true)->orderBy('nama_jabatan')->get();

        $unmapped = $this->bezettingService->getUnmappedSummary();

        return view('pemetaan.index', compact(
            'pemetaanUnit',
            'pemetaanJabatan',
            'unitKerjaList',
            'unitOrganisasiList',
            'jabatanList',
            'petaJabatanList',
            'unmapped'
        ));
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_kerja_id' => ['required', 'exists:unit_kerja,id'],
            'unit_organisasi_id' => ['required', 'exists:unit_organisasi,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $mapping = PemetaanUnit::query()->updateOrCreate(
            [
                'unit_kerja_id' => $validated['unit_kerja_id'],
                'unit_organisasi_id' => $validated['unit_organisasi_id'],
            ],
            [
                'is_active' => true,
                'keterangan' => $validated['keterangan'] ?? null,
            ]
        );

        $this->auditLog->record('map_unit', $mapping, 'Menambahkan/memperbarui pemetaan Unit Kerja ke Unit Organisasi', null, $mapping->toArray());

        return redirect()->route('pemetaan.index')
            ->with('success', 'Pemetaan Unit Kerja dan Unit Organisasi berhasil disimpan.');
    }

    public function destroyUnit(PemetaanUnit $pemetaanUnit): RedirectResponse
    {
        $old = $pemetaanUnit->toArray();
        $pemetaanUnit->delete();

        $this->auditLog->record('unmap_unit', null, 'Menghapus pemetaan unit', $old, null);

        return redirect()->route('pemetaan.index')
            ->with('success', 'Pemetaan unit berhasil dihapus.');
    }

    public function storeJabatan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jabatan_id' => ['required', 'exists:jabatan,id'],
            'peta_jabatan_id' => ['required', 'exists:peta_jabatan,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $petaTarget = PetaJabatan::query()->findOrFail($validated['peta_jabatan_id']);

        $conflict = PemetaanJabatan::query()
            ->where('jabatan_id', $validated['jabatan_id'])
            ->where('is_active', true)
            ->whereHas('petaJabatan', fn ($q) => $q->where('unit_organisasi_id', $petaTarget->unit_organisasi_id))
            ->where('peta_jabatan_id', '!=', $petaTarget->id)
            ->exists();

        if ($conflict) {
            return redirect()->route('pemetaan.index')
                ->withErrors(['jabatan_id' => 'Jabatan ASN ini sudah dipetakan ke jabatan peta lain pada Unit Organisasi yang sama. Hapus pemetaan lama terlebih dahulu untuk mencegah hitung ganda.']);
        }

        $mapping = PemetaanJabatan::query()->updateOrCreate(
            [
                'jabatan_id' => $validated['jabatan_id'],
                'peta_jabatan_id' => $validated['peta_jabatan_id'],
            ],
            [
                'is_active' => true,
                'keterangan' => $validated['keterangan'] ?? null,
            ]
        );

        $this->auditLog->record('map_jabatan', $mapping, 'Menambahkan/memperbarui pemetaan Jabatan ASN ke Peta Jabatan', null, $mapping->toArray());

        return redirect()->route('pemetaan.index')
            ->with('success', 'Pemetaan Jabatan berhasil disimpan.');
    }

    public function destroyJabatan(PemetaanJabatan $pemetaanJabatan): RedirectResponse
    {
        $old = $pemetaanJabatan->toArray();
        $pemetaanJabatan->delete();

        $this->auditLog->record('unmap_jabatan', null, 'Menghapus pemetaan jabatan', $old, null);

        return redirect()->route('pemetaan.index')
            ->with('success', 'Pemetaan jabatan berhasil dihapus.');
    }
}
