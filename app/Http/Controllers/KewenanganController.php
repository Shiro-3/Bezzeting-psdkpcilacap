<?php

namespace App\Http\Controllers;

use App\Models\Kewenangan;
use App\Models\Pegawai;
use App\Models\PegawaiKewenangan;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KewenanganController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $masterKewenangan = Kewenangan::query()
            ->withCount('pegawaiKewenangan')
            ->orderBy('nama_kewenangan')
            ->get();

        $query = PegawaiKewenangan::query()
            ->with(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan', 'kewenangan']);

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->input('q')).'%';
            $query->whereHas('pegawai', function ($sub) use ($q) {
                $sub->where('nip', 'like', $q)->orWhere('nama_pegawai', 'like', $q);
            });
        }

        if ($request->filled('kewenangan_id')) {
            $query->where('kewenangan_id', $request->input('kewenangan_id'));
        }

        $penugasan = $query->latest()->paginate(15)->withQueryString();
        $pegawaiList = Pegawai::query()->orderBy('nama_pegawai')->get(['id', 'nip', 'nama_pegawai']);

        return view('kewenangan.index', compact(
            'masterKewenangan',
            'penugasan',
            'pegawaiList'
        ));
    }

    public function storeMaster(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kewenangan' => ['required', 'string', 'max:150', 'unique:kewenangan,nama_kewenangan'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $record = Kewenangan::query()->create($validated + ['is_active' => true]);
        $this->auditLog->record('create_kewenangan', $record, "Menambahkan kewenangan: {$record->nama_kewenangan}", null, $record->toArray());

        return redirect()->route('kewenangan.index')->with('success', 'Master Kewenangan berhasil ditambahkan.');
    }

    public function updateMaster(Request $request, Kewenangan $kewenangan): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kewenangan' => ['required', 'string', 'max:150', Rule::unique('kewenangan', 'nama_kewenangan')->ignore($kewenangan->id)],
            'deskripsi' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $kewenangan->toArray();
        $kewenangan->update([
            'nama_kewenangan' => $validated['nama_kewenangan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLog->record('update_kewenangan', $kewenangan, "Memperbarui kewenangan: {$kewenangan->nama_kewenangan}", $old, $kewenangan->fresh()->toArray());

        return redirect()->route('kewenangan.index')->with('success', 'Master Kewenangan berhasil diperbarui.');
    }

    public function storeAssignment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id'],
            'kewenangan_id' => ['required', 'exists:kewenangan,id'],
            'nomor_sk' => ['nullable', 'string', 'max:120'],
            'tanggal_sk' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $assignment = PegawaiKewenangan::query()->updateOrCreate(
            [
                'pegawai_id' => $validated['pegawai_id'],
                'kewenangan_id' => $validated['kewenangan_id'],
            ],
            [
                'nomor_sk' => $validated['nomor_sk'] ?? null,
                'tanggal_sk' => $validated['tanggal_sk'] ?? null,
                'keterangan' => $validated['keterangan'] ?? null,
            ]
        );

        $this->auditLog->record('assign_kewenangan', $assignment, 'Menetapkan kewenangan pegawai', null, $assignment->toArray());

        return redirect()->route('kewenangan.index')->with('success', 'Kewenangan pegawai berhasil disimpan.');
    }

    public function destroyAssignment(PegawaiKewenangan $pegawaiKewenangan): RedirectResponse
    {
        $old = $pegawaiKewenangan->toArray();
        $pegawaiKewenangan->delete();

        $this->auditLog->record('remove_kewenangan', null, 'Menghapus kewenangan pegawai', $old, null);

        return redirect()->route('kewenangan.index')->with('success', 'Kewenangan pegawai berhasil dihapus.');
    }
}
