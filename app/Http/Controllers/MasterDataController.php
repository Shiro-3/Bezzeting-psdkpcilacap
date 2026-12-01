<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\JenisAsn;
use App\Models\JenjangPendidikan;
use App\Models\PangkatGolongan;
use App\Models\StatusKepegawaian;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    private const TYPES = [
        'unit-kerja' => [
            'title' => 'Unit Kerja (Data ASN)',
            'model' => UnitKerja::class,
            'code_col' => 'kode_unit',
            'name_col' => 'nama_unit',
            'code_label' => 'Kode Unit Kerja',
            'name_label' => 'Nama Unit Kerja',
            'extra_col' => 'keterangan',
        ],
        'unit-organisasi' => [
            'title' => 'Unit Organisasi (Peta Jabatan)',
            'model' => UnitOrganisasi::class,
            'code_col' => 'kode_organisasi',
            'name_col' => 'nama_organisasi',
            'code_label' => 'Kode Organisasi',
            'name_label' => 'Nama Unit Organisasi',
            'extra_col' => 'keterangan',
        ],
        'jabatan' => [
            'title' => 'Referensi Jabatan ASN',
            'model' => Jabatan::class,
            'code_col' => 'kode_jabatan',
            'name_col' => 'nama_jabatan',
            'code_label' => 'Kode Jabatan',
            'name_label' => 'Nama Jabatan',
            'extra_col' => 'keterangan',
        ],
        'jenis-asn' => [
            'title' => 'Referensi Jenis ASN',
            'model' => JenisAsn::class,
            'code_col' => 'kode',
            'name_col' => 'nama',
            'code_label' => 'Kode Jenis ASN',
            'name_label' => 'Nama Jenis ASN',
            'extra_col' => null,
        ],
        'status-kepegawaian' => [
            'title' => 'Status Kepegawaian',
            'model' => StatusKepegawaian::class,
            'code_col' => 'kode',
            'name_col' => 'nama',
            'code_label' => 'Kode Status',
            'name_label' => 'Nama Status',
            'extra_col' => 'keterangan',
        ],
        'pangkat-golongan' => [
            'title' => 'Pangkat dan Golongan',
            'model' => PangkatGolongan::class,
            'code_col' => 'golongan',
            'name_col' => 'pangkat',
            'code_label' => 'Golongan',
            'name_label' => 'Pangkat',
            'extra_col' => 'urutan',
        ],
        'jenjang-pendidikan' => [
            'title' => 'Jenjang Pendidikan',
            'model' => JenjangPendidikan::class,
            'code_col' => 'kode',
            'name_col' => 'nama',
            'code_label' => 'Kode Jenjang',
            'name_label' => 'Nama Jenjang',
            'extra_col' => 'urutan',
        ],
    ];

    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function index(Request $request, string $type = 'unit-kerja'): View
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $meta = self::TYPES[$type];
        $modelClass = $meta['model'];

        $query = $modelClass::query();

        if ($request->filled('q')) {
            $q = '%'.trim((string) $request->input('q')).'%';
            $query->where(function ($sub) use ($meta, $q) {
                $sub->where($meta['code_col'], 'like', $q)
                    ->orWhere($meta['name_col'], 'like', $q);
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        if ($meta['extra_col'] === 'urutan') {
            $query->orderBy('urutan')->orderBy($meta['code_col']);
        } else {
            $query->orderBy($meta['name_col']);
        }

        $items = $query->paginate(15)->withQueryString();

        return view('master.index', [
            'type' => $type,
            'types' => self::TYPES,
            'meta' => $meta,
            'items' => $items,
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $meta = self::TYPES[$type];
        /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
        $modelClass = $meta['model'];
        $table = (new $modelClass())->getTable();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique($table, $meta['code_col'])],
            'name' => ['required', 'string', 'max:180'],
            'extra' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $payload = [
            $meta['code_col'] => trim($validated['code']),
            $meta['name_col'] => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($meta['extra_col'] === 'keterangan') {
            $payload['keterangan'] = $validated['extra'] ?? null;
        } elseif ($meta['extra_col'] === 'urutan') {
            $payload['urutan'] = (int) ($validated['urutan'] ?? 0);
        }

        $record = $modelClass::query()->create($payload);

        $this->auditLog->record('create_master', $record, "Menambahkan {$meta['title']}: {$payload[$meta['name_col']]}", null, $payload);

        return redirect()->route('master.index', ['type' => $type])
            ->with('success', "{$meta['title']} berhasil ditambahkan.");
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $meta = self::TYPES[$type];
        /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
        $modelClass = $meta['model'];
        $record = $modelClass::query()->findOrFail($id);
        $table = $record->getTable();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique($table, $meta['code_col'])->ignore($record->id)],
            'name' => ['required', 'string', 'max:180'],
            'extra' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldValues = $record->toArray();

        $payload = [
            $meta['code_col'] => trim($validated['code']),
            $meta['name_col'] => trim($validated['name']),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($meta['extra_col'] === 'keterangan') {
            $payload['keterangan'] = $validated['extra'] ?? null;
        } elseif ($meta['extra_col'] === 'urutan') {
            $payload['urutan'] = (int) ($validated['urutan'] ?? 0);
        }

        $record->update($payload);

        $this->auditLog->record('update_master', $record, "Memperbarui {$meta['title']}: {$payload[$meta['name_col']]}", $oldValues, $payload);

        return redirect()->route('master.index', ['type' => $type])
            ->with('success', "{$meta['title']} berhasil diperbarui.");
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $meta = self::TYPES[$type];
        /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
        $modelClass = $meta['model'];
        $record = $modelClass::query()->findOrFail($id);

        if ($this->isReferenced($type, $record)) {
            $record->update(['is_active' => false]);
            $this->auditLog->record('deactivate_master', $record, "Menonaktifkan {$meta['title']} (masih direferensikan)");

            return redirect()->route('master.index', ['type' => $type])
                ->with('warning', 'Data masih direferensikan oleh entitas lain sehingga dinonaktifkan agar integritas data terjaga.');
        }

        $old = $record->toArray();
        $record->delete();
        $this->auditLog->record('delete_master', null, "Menghapus {$meta['title']} ID #{$id}", $old, null);

        return redirect()->route('master.index', ['type' => $type])
            ->with('success', "{$meta['title']} berhasil dihapus.");
    }

    private function isReferenced(string $type, mixed $record): bool
    {
        return match ($type) {
            'unit-kerja' => $record->penempatanPegawai()->exists() || $record->pemetaanUnit()->exists(),
            'unit-organisasi' => $record->petaJabatan()->exists() || $record->pemetaanUnit()->exists(),
            'jabatan' => $record->penempatanPegawai()->exists() || $record->pemetaanJabatan()->exists(),
            'jenis-asn', 'status-kepegawaian', 'pangkat-golongan', 'jenjang-pendidikan' => $record->pegawai()->exists(),
            default => false,
        };
    }
}
