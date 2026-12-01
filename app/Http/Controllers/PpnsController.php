<?php

namespace App\Http\Controllers;

use App\Models\DataPpns;
use App\Models\Pegawai;
use App\Models\PpnsDokumen;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpnsController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function index(Request $request): View
    {
        $query = DataPpns::query()
            ->with(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan'])
            ->withCount('dokumen');

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->input('q')).'%';
            $query->where(function ($sub) use ($q) {
                $sub->where('nomor_skep_ppns', 'like', $q)
                    ->orWhere('nomor_kta_ppns', 'like', $q)
                    ->orWhereHas('pegawai', fn ($p) => $p->where('nip', 'like', $q)->orWhere('nama_pegawai', 'like', $q));
            });
        }

        if ($request->filled('status_kta')) {
            if ($request->input('status_kta') === 'aktif') {
                $query->whereDate('masa_berlaku_kta', '>=', now()->toDateString());
            } elseif ($request->input('status_kta') === 'kedaluwarsa') {
                $query->whereDate('masa_berlaku_kta', '<', now()->toDateString());
            }
        }

        $items = $query->latest()->paginate(15)->withQueryString();

        return view('kompetensi.ppns.index', [
            'items' => $items,
            'pegawaiList' => Pegawai::query()->orderBy('nama_pegawai')->get(['id', 'nip', 'nama_pegawai']),
        ]);
    }

    public function show(DataPpns $ppns): View
    {
        $ppns->load(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan', 'dokumen.uploader']);

        return view('kompetensi.ppns.show', [
            'item' => $ppns,
            'kategoriList' => PpnsDokumen::KATEGORI_LIST,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id', Rule::unique('data_ppns', 'pegawai_id')],
            'instansi' => ['nullable', 'string', 'max:150'],
            'nomor_skep_ppns' => ['nullable', 'string', 'max:120'],
            'tanggal_sk' => ['nullable', 'date'],
            'wilayah_kerja' => ['nullable', 'string', 'max:200'],
            'nomor_kta_ppns' => ['nullable', 'string', 'max:120'],
            'tanggal_kta' => ['nullable', 'date'],
            'masa_berlaku_kta' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $record = DataPpns::query()->create($validated);
        $this->auditLog->record('create_ppns', $record, 'Menambahkan Data PPNS', null, $record->toArray());

        return redirect()->route('ppns.show', $record)->with('success', 'Data PPNS berhasil ditambahkan.');
    }

    public function update(Request $request, DataPpns $ppns): RedirectResponse
    {
        $validated = $request->validate([
            'instansi' => ['nullable', 'string', 'max:150'],
            'nomor_skep_ppns' => ['nullable', 'string', 'max:120'],
            'tanggal_sk' => ['nullable', 'date'],
            'wilayah_kerja' => ['nullable', 'string', 'max:200'],
            'nomor_kta_ppns' => ['nullable', 'string', 'max:120'],
            'tanggal_kta' => ['nullable', 'date'],
            'masa_berlaku_kta' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $ppns->toArray();
        $ppns->update($validated);
        $this->auditLog->record('update_ppns', $ppns, 'Memperbarui Data PPNS', $old, $ppns->fresh()->toArray());

        return redirect()->route('ppns.show', $ppns)->with('success', 'Data PPNS berhasil diperbarui.');
    }

    public function destroy(DataPpns $ppns): RedirectResponse
    {
        foreach ($ppns->dokumen as $dok) {
            if (Storage::disk('local')->exists($dok->path_file)) {
                Storage::disk('local')->delete($dok->path_file);
            }
        }

        $old = $ppns->toArray();
        $ppns->delete();
        $this->auditLog->record('delete_ppns', null, 'Menghapus Data PPNS', $old, null);

        return redirect()->route('ppns.index')->with('success', 'Data PPNS berhasil dihapus.');
    }

    public function uploadDokumen(Request $request, DataPpns $ppns): RedirectResponse
    {
        $validated = $request->validate([
            'kategori_dokumen' => ['required', Rule::in(PpnsDokumen::KATEGORI_LIST)],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $file = $request->file('file');
        $path = $file->store('ppns_dokumen/'.$ppns->id, 'local');

        $dok = $ppns->dokumen()->create([
            'kategori_dokumen' => $validated['kategori_dokumen'],
            'nama_file_asli' => $file->getClientOriginalName(),
            'path_file' => $path,
            'mime_type' => $file->getClientMimeType(),
            'ukuran_file' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        $this->auditLog->record('upload_ppns_dokumen', $dok, "Mengunggah dokumen PPNS ({$dok->kategori_dokumen}): {$dok->nama_file_asli}");

        return redirect()->route('ppns.show', $ppns)->with('success', 'Dokumen PPNS berhasil diunggah.');
    }

    public function downloadDokumen(PpnsDokumen $dokumen): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($dokumen->path_file), 404, 'File dokumen tidak ditemukan.');

        return Storage::disk('local')->download($dokumen->path_file, $dokumen->nama_file_asli);
    }

    public function destroyDokumen(PpnsDokumen $dokumen): RedirectResponse
    {
        $ppnsId = $dokumen->data_ppns_id;
        if (Storage::disk('local')->exists($dokumen->path_file)) {
            Storage::disk('local')->delete($dokumen->path_file);
        }

        $old = $dokumen->toArray();
        $dokumen->delete();
        $this->auditLog->record('delete_ppns_dokumen', null, "Menghapus dokumen PPNS: {$old['nama_file_asli']}", $old, null);

        return redirect()->route('ppns.show', $ppnsId)->with('success', 'Dokumen PPNS berhasil dihapus.');
    }
}
