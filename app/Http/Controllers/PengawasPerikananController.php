<?php

namespace App\Http\Controllers;

use App\Models\Kewenangan;
use App\Models\Pegawai;
use App\Models\PengawasPerikanan;
use App\Models\UnitKerja;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengawasPerikananController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $query = PengawasPerikanan::query()
            ->with(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan', 'kewenangan']);

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->input('q')).'%';
            $query->whereHas('pegawai', function ($sub) use ($q) {
                $sub->where('nip', 'like', $q)->orWhere('nama_pegawai', 'like', $q);
            })->orWhere('nama_organisasi', 'like', $q);
        }

        if ($request->filled('kewenangan_id')) {
            $query->where('kewenangan_id', $request->input('kewenangan_id'));
        }

        if ($request->filled('unit_kerja_id')) {
            $unitId = (int) $request->input('unit_kerja_id');
            $query->whereHas('pegawai.penempatanAktif', fn ($q) => $q->where('unit_kerja_id', $unitId));
        }

        $items = $query->latest()->paginate(15)->withQueryString();

        return view('kompetensi.pengawas.index', [
            'items' => $items,
            'kewenanganList' => Kewenangan::query()->where('is_active', true)->orderBy('nama_kewenangan')->get(),
            'unitKerjaList' => UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get(),
            'pegawaiList' => Pegawai::query()->orderBy('nama_pegawai')->get(['id', 'nip', 'nama_pegawai']),
        ]);
    }

    public function show(PengawasPerikanan $pengawasPerikanan): View
    {
        $pengawasPerikanan->load(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan', 'kewenangan']);

        return view('kompetensi.pengawas.show', ['item' => $pengawasPerikanan]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id', Rule::unique('pengawas_perikanan', 'pegawai_id')],
            'nama_organisasi' => ['nullable', 'string', 'max:200'],
            'kewenangan_id' => ['nullable', 'exists:kewenangan,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $record = PengawasPerikanan::query()->create($validated);
        $this->auditLog->record('create_pengawas', $record, 'Menambahkan Data Pengawas Perikanan', null, $record->toArray());

        return redirect()->route('pengawas-perikanan.index')->with('success', 'Data Pengawas Perikanan berhasil ditambahkan.');
    }

    public function update(Request $request, PengawasPerikanan $pengawasPerikanan): RedirectResponse
    {
        $validated = $request->validate([
            'nama_organisasi' => ['nullable', 'string', 'max:200'],
            'kewenangan_id' => ['nullable', 'exists:kewenangan,id'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $pengawasPerikanan->toArray();
        $pengawasPerikanan->update($validated);
        $this->auditLog->record('update_pengawas', $pengawasPerikanan, 'Memperbarui Data Pengawas Perikanan', $old, $pengawasPerikanan->fresh()->toArray());

        return redirect()->route('pengawas-perikanan.index')->with('success', 'Data Pengawas Perikanan berhasil diperbarui.');
    }

    public function destroy(PengawasPerikanan $pengawasPerikanan): RedirectResponse
    {
        $old = $pengawasPerikanan->toArray();
        $pengawasPerikanan->delete();
        $this->auditLog->record('delete_pengawas', null, 'Menghapus Data Pengawas Perikanan', $old, null);

        return redirect()->route('pengawas-perikanan.index')->with('success', 'Data Pengawas Perikanan berhasil dihapus.');
    }
}
