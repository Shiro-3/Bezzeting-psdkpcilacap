<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePegawaiRequest;
use App\Http\Requests\UpdatePegawaiRequest;
use App\Models\Jabatan;
use App\Models\JenisAsn;
use App\Models\JenjangPendidikan;
use App\Models\PangkatGolongan;
use App\Models\Pegawai;
use App\Models\PenempatanPegawai;
use App\Models\StatusKepegawaian;
use App\Models\UnitKerja;
use App\Services\AuditLogService;
use App\Services\ReportingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly ReportingService $reportingService
    ) {
    }

    public function index(Request $request): View
    {
        $query = Pegawai::query()
            ->with(['penempatanAktif.unitKerja', 'penempatanAktif.jabatan']);

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->input('q')).'%';
            $query->where(function ($sub) use ($q) {
                $sub->where('nip', 'like', $q)
                    ->orWhere('nama_pegawai', 'like', $q);
            });
        }

        if ($request->filled('unit_kerja_id')) {
            $unitKerjaId = (int) $request->input('unit_kerja_id');
            $query->whereHas('penempatanAktif', fn ($q) => $q->where('unit_kerja_id', $unitKerjaId));
        }

        if ($request->filled('jabatan_id')) {
            $jabatanId = (int) $request->input('jabatan_id');
            $query->whereHas('penempatanAktif', fn ($q) => $q->where('jabatan_id', $jabatanId));
        }

        if ($request->filled('jenis_asn')) {
            $query->where('jenis_asn', $request->input('jenis_asn'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('golongan')) {
            $query->where('golongan', $request->input('golongan'));
        }

        if ($request->filled('pendidikan')) {
            $query->where('pendidikan', $request->input('pendidikan'));
        }

        $pegawai = $query->orderBy('nama_pegawai')->paginate(15)->withQueryString();

        return view('pegawai.index', [
            'pegawai' => $pegawai,
            'unitKerjaList' => UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get(),
            'jabatanList' => Jabatan::query()->where('is_active', true)->orderBy('nama_jabatan')->get(),
            'jenisAsnList' => JenisAsn::query()->where('is_active', true)->orderBy('kode')->get(),
            'statusList' => StatusKepegawaian::query()->where('is_active', true)->orderBy('nama')->get(),
            'golonganList' => PangkatGolongan::query()->where('is_active', true)->orderBy('urutan')->get(),
            'pendidikanList' => JenjangPendidikan::query()->where('is_active', true)->orderBy('urutan')->get(),
        ]);
    }

    public function create(): View
    {
        return view('pegawai.form', [
            'pegawai' => new Pegawai(),
            'unitKerjaList' => UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get(),
            'jabatanList' => Jabatan::query()->where('is_active', true)->orderBy('nama_jabatan')->get(),
            'jenisAsnList' => JenisAsn::query()->where('is_active', true)->orderBy('kode')->get(),
            'statusList' => StatusKepegawaian::query()->where('is_active', true)->orderBy('nama')->get(),
            'golonganList' => PangkatGolongan::query()->where('is_active', true)->orderBy('urutan')->get(),
            'pendidikanList' => JenjangPendidikan::query()->where('is_active', true)->orderBy('urutan')->get(),
        ]);
    }

    public function store(StorePegawaiRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $pegawai = DB::transaction(function () use ($data) {
            $refs = $this->resolveReferenceIds($data);

            $pegawai = Pegawai::query()->create(array_merge(
                collect($data)->except(['unit_kerja_id', 'jabatan_id', 'tanggal_mulai', 'keterangan_penempatan'])->all(),
                $refs
            ));

            if (! empty($data['unit_kerja_id']) && ! empty($data['jabatan_id'])) {
                PenempatanPegawai::query()->create([
                    'pegawai_id' => $pegawai->id,
                    'unit_kerja_id' => $data['unit_kerja_id'],
                    'jabatan_id' => $data['jabatan_id'],
                    'tanggal_mulai' => $data['tanggal_mulai'] ?? now()->toDateString(),
                    'is_current' => true,
                    'keterangan' => $data['keterangan_penempatan'] ?? null,
                ]);
            }

            return $pegawai;
        });

        $this->auditLog->record('create_pegawai', $pegawai, "Menambahkan ASN {$pegawai->nama_pegawai} ({$pegawai->nip})", null, $pegawai->toArray());

        return redirect()->route('pegawai.show', $pegawai)
            ->with('success', 'Data ASN berhasil ditambahkan.');
    }

    public function show(Pegawai $pegawai): View
    {
        $pegawai->load([
            'penempatan.unitKerja',
            'penempatan.jabatan',
            'pegawaiKewenangan.kewenangan',
            'pengawasPerikanan.kewenangan',
            'dataPolsus',
            'dataPpns.dokumen',
        ]);

        return view('pegawai.show', compact('pegawai'));
    }

    public function edit(Pegawai $pegawai): View
    {
        $pegawai->load('penempatanAktif');

        return view('pegawai.form', [
            'pegawai' => $pegawai,
            'unitKerjaList' => UnitKerja::query()->where('is_active', true)->orderBy('nama_unit')->get(),
            'jabatanList' => Jabatan::query()->where('is_active', true)->orderBy('nama_jabatan')->get(),
            'jenisAsnList' => JenisAsn::query()->where('is_active', true)->orderBy('kode')->get(),
            'statusList' => StatusKepegawaian::query()->where('is_active', true)->orderBy('nama')->get(),
            'golonganList' => PangkatGolongan::query()->where('is_active', true)->orderBy('urutan')->get(),
            'pendidikanList' => JenjangPendidikan::query()->where('is_active', true)->orderBy('urutan')->get(),
        ]);
    }

    public function update(UpdatePegawaiRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $data = $request->validated();
        $oldValues = $pegawai->toArray();

        DB::transaction(function () use ($pegawai, $data) {
            $refs = $this->resolveReferenceIds($data);

            $pegawai->update(array_merge(
                collect($data)->except(['unit_kerja_id', 'jabatan_id', 'tanggal_mulai', 'keterangan_penempatan'])->all(),
                $refs
            ));

            if (! empty($data['unit_kerja_id']) && ! empty($data['jabatan_id'])) {
                $current = $pegawai->penempatanAktif;
                if (! $current || $current->unit_kerja_id != $data['unit_kerja_id'] || $current->jabatan_id != $data['jabatan_id']) {
                    PenempatanPegawai::query()
                        ->where('pegawai_id', $pegawai->id)
                        ->where('is_current', true)
                        ->update([
                            'is_current' => false,
                            'tanggal_selesai' => now()->toDateString(),
                        ]);

                    PenempatanPegawai::query()->create([
                        'pegawai_id' => $pegawai->id,
                        'unit_kerja_id' => $data['unit_kerja_id'],
                        'jabatan_id' => $data['jabatan_id'],
                        'tanggal_mulai' => $data['tanggal_mulai'] ?? now()->toDateString(),
                        'is_current' => true,
                        'keterangan' => $data['keterangan_penempatan'] ?? null,
                    ]);
                } elseif (! empty($data['tanggal_mulai']) || isset($data['keterangan_penempatan'])) {
                    $current->update([
                        'tanggal_mulai' => $data['tanggal_mulai'] ?? $current->tanggal_mulai,
                        'keterangan' => $data['keterangan_penempatan'] ?? $current->keterangan,
                    ]);
                }
            }
        });

        $this->auditLog->record('update_pegawai', $pegawai, "Memperbarui data ASN {$pegawai->nama_pegawai} ({$pegawai->nip})", $oldValues, $pegawai->fresh()->toArray());

        return redirect()->route('pegawai.show', $pegawai)
            ->with('success', 'Data ASN berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        $old = $pegawai->toArray();
        $pegawai->update(['is_active' => false]);
        $pegawai->delete();

        $this->auditLog->record('soft_delete_pegawai', $pegawai, "Menonaktifkan/menghapus lunak ASN {$pegawai->nama_pegawai} ({$pegawai->nip})", $old, null);

        return redirect()->route('pegawai.index')
            ->with('success', 'Data ASN berhasil dinonaktifkan (soft delete).');
    }

    public function exportExcel(): StreamedResponse
    {
        return $this->reportingService->exportExcel('asn');
    }

    private function resolveReferenceIds(array $data): array
    {
        $jenisAsn = JenisAsn::query()->where('kode', $data['jenis_asn'])->first();
        $status = ! empty($data['status'])
            ? StatusKepegawaian::query()->where('nama', $data['status'])->orWhere('kode', strtoupper($data['status']))->first()
            : null;
        $pangkatGol = ! empty($data['golongan'])
            ? PangkatGolongan::query()->where('golongan', $data['golongan'])->first()
            : null;
        $pendidikan = ! empty($data['pendidikan'])
            ? JenjangPendidikan::query()->where('kode', $data['pendidikan'])->orWhere('nama', $data['pendidikan'])->first()
            : null;

        return [
            'jenis_asn_id' => $jenisAsn?->id,
            'status_kepegawaian_id' => $status?->id,
            'pangkat_golongan_id' => $pangkatGol?->id,
            'jenjang_pendidikan_id' => $pendidikan?->id,
            'pangkat' => ($data['pangkat'] ?? null) ?: ($pangkatGol?->pangkat),
        ];
    }
}
