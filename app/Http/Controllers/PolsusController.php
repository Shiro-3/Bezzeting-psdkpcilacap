<?php

namespace App\Http\Controllers;

use App\Models\DataPolsus;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PolsusController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $query = DataPolsus::query()
            ->with(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan']);

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->input('q')).'%';
            $query->where(function ($sub) use ($q) {
                $sub->where('no_kta', 'like', $q)
                    ->orWhereHas('pegawai', fn ($p) => $p->where('nip', 'like', $q)->orWhere('nama_pegawai', 'like', $q));
            });
        }

        if ($request->filled('unit_kerja_id')) {
            $unitId = (int) $request->input('unit_kerja_id');
            $query->whereHas('pegawai.penempatanAktif', fn ($q) => $q->where('unit_kerja_id', $unitId));
        }

        $items = $query->latest()->paginate(15)->withQueryString();

        return view('kompetensi.polsus.index', [
            'items' => $items,
            'unitKerjaList' => UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get(),
            'pegawaiList' => Pegawai::query()->orderBy('nama_pegawai')->get(['id', 'nip', 'nama_pegawai']),
        ]);
    }

    public function show(DataPolsus $polsus): View
    {
        $polsus->load(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan']);

        return view('kompetensi.polsus.show', ['item' => $polsus]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id', Rule::unique('data_polsus', 'pegawai_id')],
            'no_kta' => ['required', 'string', 'max:100', Rule::unique('data_polsus', 'no_kta')],
            'tanggal_terbit' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $record = DataPolsus::query()->create($validated);
        $this->auditLog->record('create_polsus', $record, "Menambahkan Data Polsus KTA {$record->no_kta}", null, $record->toArray());

        return redirect()->route('polsus.index')->with('success', 'Data Polsus berhasil ditambahkan.');
    }

    public function update(Request $request, DataPolsus $polsus): RedirectResponse
    {
        $validated = $request->validate([
            'no_kta' => ['required', 'string', 'max:100', Rule::unique('data_polsus', 'no_kta')->ignore($polsus->id)],
            'tanggal_terbit' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $polsus->toArray();
        $polsus->update($validated);
        $this->auditLog->record('update_polsus', $polsus, "Memperbarui Data Polsus KTA {$polsus->no_kta}", $old, $polsus->fresh()->toArray());

        return redirect()->route('polsus.index')->with('success', 'Data Polsus berhasil diperbarui.');
    }

    public function destroy(DataPolsus $polsus): RedirectResponse
    {
        $old = $polsus->toArray();
        $polsus->delete();
        $this->auditLog->record('delete_polsus', null, 'Menghapus Data Polsus', $old, null);

        return redirect()->route('polsus.index')->with('success', 'Data Polsus berhasil dihapus.');
    }
}
