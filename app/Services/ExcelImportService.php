<?php

namespace App\Services;

use App\Models\DataPolsus;
use App\Models\DataPpns;
use App\Models\Jabatan;
use App\Models\JenisAsn;
use App\Models\JenjangPendidikan;
use App\Models\Kewenangan;
use App\Models\PangkatGolongan;
use App\Models\Pegawai;
use App\Models\PegawaiKewenangan;
use App\Models\PenempatanPegawai;
use App\Models\PengawasPerikanan;
use App\Models\PetaJabatan;
use App\Models\StatusKepegawaian;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelImportService
{
    public const ENTITIES = [
        'pegawai' => [
            'label' => 'Data ASN (Pegawai)',
            'required_columns' => ['nip', 'nama_pegawai', 'jenis_asn'],
            'columns' => [
                'nip', 'nama_pegawai', 'jenis_asn', 'status', 'golongan', 'pangkat',
                'tmt_pangkat_golongan', 'jfu_jft', 'grade', 'pendidikan', 'jurusan_pendidikan',
                'diklat_pengawas_perikanan', 'lhkpn', 'polsus_nomor_sertifikat',
                'no_hp', 'email_aktif', 'email_kkp', 'unit_kerja', 'jabatan', 'tanggal_mulai',
            ],
        ],
        'unit_kerja' => [
            'label' => 'Master Unit Kerja',
            'required_columns' => ['kode_unit', 'nama_unit'],
            'columns' => ['kode_unit', 'nama_unit', 'keterangan', 'is_active'],
        ],
        'unit_organisasi' => [
            'label' => 'Master Unit Organisasi',
            'required_columns' => ['kode_organisasi', 'nama_organisasi'],
            'columns' => ['kode_organisasi', 'nama_organisasi', 'keterangan', 'is_active'],
        ],
        'peta_jabatan' => [
            'label' => 'Master Peta Jabatan',
            'required_columns' => ['unit_organisasi', 'nama_jabatan', 'kebutuhan'],
            'columns' => [
                'unit_organisasi', 'kedudukan_peta', 'nama_jabatan', 'kebutuhan',
                'jenis_jabatan', 'eselon', 'jabatan_fungsional', 'jenjang', 'urutan',
            ],
        ],
        'kewenangan' => [
            'label' => 'Data Kewenangan Pegawai',
            'required_columns' => ['nip', 'nama_kewenangan'],
            'columns' => ['nip', 'nama_kewenangan', 'deskripsi', 'nomor_sk', 'tanggal_sk', 'keterangan'],
        ],
        'pengawas_perikanan' => [
            'label' => 'Data Pengawas Perikanan',
            'required_columns' => ['nip'],
            'columns' => ['nip', 'nama_organisasi', 'nama_kewenangan', 'keterangan'],
        ],
        'polsus' => [
            'label' => 'Data Polsus',
            'required_columns' => ['nip', 'no_kta'],
            'columns' => ['nip', 'no_kta', 'tanggal_terbit', 'keterangan'],
        ],
        'ppns' => [
            'label' => 'Data PPNS',
            'required_columns' => ['nip'],
            'columns' => [
                'nip', 'instansi', 'nomor_skep_ppns', 'tanggal_sk', 'wilayah_kerja',
                'nomor_kta_ppns', 'tanggal_kta', 'masa_berlaku_kta', 'keterangan',
            ],
        ],
    ];

    public function __construct(private readonly AuditLogService $auditLog)
    {
    }

    public function downloadTemplate(string $entity): StreamedResponse
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);
        $meta = self::ENTITIES[$entity];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(Str::limit($entity, 28, ''));

        foreach ($meta['columns'] as $colIndex => $header) {
            $cellCoordinate = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + 1).'1';
            $sheet->setCellValue($cellCoordinate, $header);
            $sheet->getStyle($cellCoordinate)->getFont()->setBold(true);
            $sheet->getColumnDimensionByColumn($colIndex + 1)->setAutoSize(true);
        }

        $filename = 'template_impor_'.$entity.'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function preview(string $entity, UploadedFile $file): array
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);
        $meta = self::ENTITIES[$entity];

        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, false);

        if (count($rawRows) < 2) {
            return [
                'entity' => $entity,
                'label' => $meta['label'],
                'header_errors' => ['File Excel kosong atau tidak memiliki baris data di bawah header.'],
                'headers' => [],
                'rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
                'duplicate_count' => 0,
            ];
        }

        $rawHeaders = array_map(fn ($h) => Str::snake(Str::lower(trim((string) $h))), $rawRows[0]);
        $headerErrors = [];

        foreach ($meta['required_columns'] as $requiredCol) {
            if (! in_array($requiredCol, $rawHeaders, true)) {
                $headerErrors[] = "Kolom wajib `{$requiredCol}` tidak ditemukan pada header Excel.";
            }
        }

        if ($headerErrors !== []) {
            return [
                'entity' => $entity,
                'label' => $meta['label'],
                'header_errors' => $headerErrors,
                'headers' => $rawHeaders,
                'rows' => [],
                'valid_count' => 0,
                'error_count' => 0,
                'duplicate_count' => 0,
            ];
        }

        $seenKeys = [];
        $parsedRows = [];
        $validCount = 0;
        $errorCount = 0;
        $duplicateCount = 0;

        for ($i = 1; $i < count($rawRows); $i++) {
            $rowValues = $rawRows[$i];
            $hasAnyValue = collect($rowValues)->contains(fn ($v) => trim((string) $v) !== '');
            if (! $hasAnyValue) {
                continue;
            }

            $assoc = [];
            foreach ($rawHeaders as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = $rowValues[$idx] ?? null;
                $assoc[$key] = is_string($val) ? trim($val) : $val;
            }

            $validation = $this->validateRow($entity, $assoc, $seenKeys);

            if ($validation['is_duplicate_in_file']) {
                $duplicateCount++;
            }

            if ($validation['errors'] === []) {
                $validCount++;
            } else {
                $errorCount++;
            }

            $parsedRows[] = [
                'row_number' => $i + 1,
                'data' => $validation['normalized'],
                'action' => $validation['action'],
                'errors' => $validation['errors'],
                'is_valid' => $validation['errors'] === [],
            ];
        }

        return [
            'entity' => $entity,
            'label' => $meta['label'],
            'header_errors' => [],
            'headers' => $rawHeaders,
            'rows' => $parsedRows,
            'valid_count' => $validCount,
            'error_count' => $errorCount,
            'duplicate_count' => $duplicateCount,
        ];
    }

    public function commit(string $entity, array $rows): array
    {
        abort_unless(isset(self::ENTITIES[$entity]), 404);

        $success = 0;
        $failed = [];

        DB::transaction(function () use ($entity, $rows, &$success, &$failed) {
            foreach ($rows as $row) {
                if (! ($row['is_valid'] ?? false)) {
                    $failed[] = [
                        'row_number' => $row['row_number'] ?? '-',
                        'reason' => implode('; ', $row['errors'] ?? ['Baris tidak valid']),
                    ];
                    continue;
                }

                try {
                    $this->persistRow($entity, $row['data']);
                    $success++;
                } catch (\Throwable $e) {
                    $failed[] = [
                        'row_number' => $row['row_number'] ?? '-',
                        'reason' => $e->getMessage(),
                    ];
                }
            }
        });

        $this->auditLog->record(
            'import_excel',
            null,
            "Impor Excel {$entity}: {$success} berhasil, ".count($failed).' gagal.',
            null,
            ['entity' => $entity, 'success' => $success, 'failed_count' => count($failed)]
        );

        return [
            'success_count' => $success,
            'failed_count' => count($failed),
            'failed_rows' => $failed,
        ];
    }

    private function validateRow(string $entity, array $row, array &$seenKeys): array
    {
        $errors = [];
        $normalized = $row;
        $action = 'insert';
        $isDuplicateInFile = false;

        switch ($entity) {
            case 'pegawai':
                $nip = preg_replace('/\s+/', '', (string) ($row['nip'] ?? ''));
                $nama = trim((string) ($row['nama_pegawai'] ?? ''));
                $jenisAsn = strtoupper(trim((string) ($row['jenis_asn'] ?? '')));

                if ($nip === '' || ! preg_match('/^[0-9A-Za-z\-\.]{8,30}$/', $nip)) {
                    $errors[] = 'NIP wajib diisi (8-30 karakter alfanumerik).';
                }
                if ($nama === '') {
                    $errors[] = 'Nama pegawai wajib diisi.';
                }
                if (! in_array($jenisAsn, ['PNS', 'PPPK'], true)) {
                    $errors[] = 'Jenis ASN harus PNS atau PPPK.';
                }

                if ($nip !== '') {
                    if (isset($seenKeys[$nip])) {
                        $errors[] = "NIP {$nip} duplikat di dalam file.";
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$nip] = true;
                    if (Pegawai::withTrashed()->where('nip', $nip)->exists()) {
                        $action = 'update';
                    }
                }

                $normalized['nip'] = $nip;
                $normalized['nama_pegawai'] = $nama;
                $normalized['jenis_asn'] = $jenisAsn;
                $normalized['tmt_pangkat_golongan'] = $this->parseDate($row['tmt_pangkat_golongan'] ?? null, 'TMT Pangkat/Golongan', $errors);
                $normalized['tanggal_mulai'] = $this->parseDate($row['tanggal_mulai'] ?? null, 'Tanggal Mulai', $errors);

                if (! empty($row['email_aktif']) && ! filter_var($row['email_aktif'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Format email_aktif tidak valid.';
                }
                if (! empty($row['email_kkp']) && ! filter_var($row['email_kkp'], FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Format email_kkp tidak valid.';
                }
                break;

            case 'unit_kerja':
                $kode = strtoupper(trim((string) ($row['kode_unit'] ?? '')));
                $nama = trim((string) ($row['nama_unit'] ?? ''));
                if ($kode === '') {
                    $errors[] = 'kode_unit wajib diisi.';
                }
                if ($nama === '') {
                    $errors[] = 'nama_unit wajib diisi.';
                }
                if ($kode !== '') {
                    if (isset($seenKeys[$kode])) {
                        $errors[] = "kode_unit {$kode} duplikat di dalam file.";
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$kode] = true;
                    if (UnitKerja::query()->where('kode_unit', $kode)->exists()) {
                        $action = 'update';
                    }
                }
                $normalized['kode_unit'] = $kode;
                $normalized['nama_unit'] = $nama;
                $normalized['is_active'] = $this->parseBoolean($row['is_active'] ?? true);
                break;

            case 'unit_organisasi':
                $kode = strtoupper(trim((string) ($row['kode_organisasi'] ?? '')));
                $nama = trim((string) ($row['nama_organisasi'] ?? ''));
                if ($kode === '') {
                    $errors[] = 'kode_organisasi wajib diisi.';
                }
                if ($nama === '') {
                    $errors[] = 'nama_organisasi wajib diisi.';
                }
                if ($kode !== '') {
                    if (isset($seenKeys[$kode])) {
                        $errors[] = "kode_organisasi {$kode} duplikat di dalam file.";
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$kode] = true;
                    if (UnitOrganisasi::query()->where('kode_organisasi', $kode)->exists()) {
                        $action = 'update';
                    }
                }
                $normalized['kode_organisasi'] = $kode;
                $normalized['nama_organisasi'] = $nama;
                $normalized['is_active'] = $this->parseBoolean($row['is_active'] ?? true);
                break;

            case 'peta_jabatan':
                $unitOrg = trim((string) ($row['unit_organisasi'] ?? ''));
                $namaJabatan = trim((string) ($row['nama_jabatan'] ?? ''));
                $kebutuhanRaw = $row['kebutuhan'] ?? '';

                if ($unitOrg === '') {
                    $errors[] = 'unit_organisasi wajib diisi.';
                } else {
                    $uo = UnitOrganisasi::query()
                        ->where('kode_organisasi', $unitOrg)
                        ->orWhere('nama_organisasi', $unitOrg)
                        ->first();
                    if (! $uo) {
                        $errors[] = "Unit Organisasi '{$unitOrg}' belum terdaftar.";
                    } else {
                        $normalized['unit_organisasi_id'] = $uo->id;
                    }
                }

                if ($namaJabatan === '') {
                    $errors[] = 'nama_jabatan wajib diisi.';
                }
                if ($kebutuhanRaw === '' || ! is_numeric($kebutuhanRaw) || (int) $kebutuhanRaw < 0) {
                    $errors[] = 'kebutuhan harus berupa bilangan bulat >= 0.';
                } else {
                    $normalized['kebutuhan'] = (int) $kebutuhanRaw;
                }

                $key = ($normalized['unit_organisasi_id'] ?? $unitOrg).'|'.Str::lower($namaJabatan).'|'.Str::lower(trim((string) ($row['kedudukan_peta'] ?? '')));
                if ($unitOrg !== '' && $namaJabatan !== '') {
                    if (isset($seenKeys[$key])) {
                        $errors[] = 'Kombinasi unit_organisasi dan nama_jabatan duplikat di dalam file.';
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$key] = true;
                    if (! empty($normalized['unit_organisasi_id'])) {
                        $exists = PetaJabatan::query()
                            ->where('unit_organisasi_id', $normalized['unit_organisasi_id'])
                            ->where('nama_jabatan', $namaJabatan)
                            ->where('kedudukan_peta', $row['kedudukan_peta'] ?? null)
                            ->exists();
                        if ($exists) {
                            $action = 'update';
                        }
                    }
                }
                break;

            case 'kewenangan':
                $nip = preg_replace('/\s+/', '', (string) ($row['nip'] ?? ''));
                $namaKewenangan = trim((string) ($row['nama_kewenangan'] ?? ''));
                $pegawai = $nip !== '' ? Pegawai::query()->where('nip', $nip)->first() : null;
                if (! $pegawai) {
                    $errors[] = "Pegawai dengan NIP '{$nip}' tidak ditemukan di Data ASN.";
                } else {
                    $normalized['pegawai_id'] = $pegawai->id;
                }
                if ($namaKewenangan === '') {
                    $errors[] = 'nama_kewenangan wajib diisi.';
                }
                $key = $nip.'|'.Str::lower($namaKewenangan);
                if ($nip !== '' && $namaKewenangan !== '') {
                    if (isset($seenKeys[$key])) {
                        $errors[] = 'Duplikat NIP & kewenangan dalam file.';
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$key] = true;
                    if ($pegawai && Kewenangan::query()->where('nama_kewenangan', $namaKewenangan)->whereHas('pegawaiKewenangan', fn ($q) => $q->where('pegawai_id', $pegawai->id))->exists()) {
                        $action = 'update';
                    }
                }
                $normalized['nip'] = $nip;
                $normalized['nama_kewenangan'] = $namaKewenangan;
                $normalized['tanggal_sk'] = $this->parseDate($row['tanggal_sk'] ?? null, 'Tanggal SK', $errors);
                break;

            case 'pengawas_perikanan':
                $nip = preg_replace('/\s+/', '', (string) ($row['nip'] ?? ''));
                $pegawai = $nip !== '' ? Pegawai::query()->where('nip', $nip)->first() : null;
                if (! $pegawai) {
                    $errors[] = "Pegawai dengan NIP '{$nip}' tidak ditemukan di Data ASN.";
                } else {
                    $normalized['pegawai_id'] = $pegawai->id;
                    if (PengawasPerikanan::query()->where('pegawai_id', $pegawai->id)->exists()) {
                        $action = 'update';
                    }
                }
                if ($nip !== '') {
                    if (isset($seenKeys[$nip])) {
                        $errors[] = "NIP {$nip} duplikat di dalam file.";
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$nip] = true;
                }
                $normalized['nip'] = $nip;
                break;

            case 'polsus':
                $nip = preg_replace('/\s+/', '', (string) ($row['nip'] ?? ''));
                $noKta = trim((string) ($row['no_kta'] ?? ''));
                $pegawai = $nip !== '' ? Pegawai::query()->where('nip', $nip)->first() : null;
                if (! $pegawai) {
                    $errors[] = "Pegawai dengan NIP '{$nip}' tidak ditemukan di Data ASN.";
                } else {
                    $normalized['pegawai_id'] = $pegawai->id;
                    if (DataPolsus::query()->where('pegawai_id', $pegawai->id)->exists()) {
                        $action = 'update';
                    }
                }
                if ($noKta === '') {
                    $errors[] = 'no_kta wajib diisi.';
                } else {
                    $ktaConflict = DataPolsus::query()
                        ->where('no_kta', $noKta)
                        ->when($pegawai, fn ($q) => $q->where('pegawai_id', '!=', $pegawai->id))
                        ->exists();
                    if ($ktaConflict) {
                        $errors[] = "No. KTA '{$noKta}' sudah digunakan pegawai lain.";
                    }
                }
                if ($nip !== '') {
                    if (isset($seenKeys[$nip])) {
                        $errors[] = "NIP {$nip} duplikat di dalam file.";
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$nip] = true;
                }
                $normalized['nip'] = $nip;
                $normalized['no_kta'] = $noKta;
                $normalized['tanggal_terbit'] = $this->parseDate($row['tanggal_terbit'] ?? null, 'Tanggal Terbit', $errors);
                break;

            case 'ppns':
                $nip = preg_replace('/\s+/', '', (string) ($row['nip'] ?? ''));
                $pegawai = $nip !== '' ? Pegawai::query()->where('nip', $nip)->first() : null;
                if (! $pegawai) {
                    $errors[] = "Pegawai dengan NIP '{$nip}' tidak ditemukan di Data ASN.";
                } else {
                    $normalized['pegawai_id'] = $pegawai->id;
                    if (DataPpns::query()->where('pegawai_id', $pegawai->id)->exists()) {
                        $action = 'update';
                    }
                }
                if ($nip !== '') {
                    if (isset($seenKeys[$nip])) {
                        $errors[] = "NIP {$nip} duplikat di dalam file.";
                        $isDuplicateInFile = true;
                    }
                    $seenKeys[$nip] = true;
                }
                $normalized['nip'] = $nip;
                $normalized['tanggal_sk'] = $this->parseDate($row['tanggal_sk'] ?? null, 'Tanggal SK', $errors);
                $normalized['tanggal_kta'] = $this->parseDate($row['tanggal_kta'] ?? null, 'Tanggal KTA', $errors);
                $normalized['masa_berlaku_kta'] = $this->parseDate($row['masa_berlaku_kta'] ?? null, 'Masa Berlaku KTA', $errors);
                break;
        }

        return [
            'normalized' => $normalized,
            'action' => $action,
            'errors' => $errors,
            'is_duplicate_in_file' => $isDuplicateInFile,
        ];
    }

    private function persistRow(string $entity, array $data): void
    {
        switch ($entity) {
            case 'pegawai':
                $jenisAsnRef = JenisAsn::query()->where('kode', $data['jenis_asn'])->first();
                $pangkatRef = ! empty($data['golongan'])
                    ? PangkatGolongan::query()->where('golongan', $data['golongan'])->first()
                    : null;
                $statusRef = ! empty($data['status'])
                    ? StatusKepegawaian::query()->where('nama', $data['status'])->orWhere('kode', strtoupper($data['status']))->first()
                    : null;
                $pendRef = ! empty($data['pendidikan'])
                    ? JenjangPendidikan::query()->where('kode', $data['pendidikan'])->orWhere('nama', $data['pendidikan'])->first()
                    : null;

                $pegawai = Pegawai::withTrashed()->updateOrCreate(
                    ['nip' => $data['nip']],
                    [
                        'nama_pegawai' => $data['nama_pegawai'],
                        'jenis_asn' => $data['jenis_asn'],
                        'status' => $data['status'] ?? null,
                        'golongan' => $data['golongan'] ?? null,
                        'pangkat' => $data['pangkat'] ?? ($pangkatRef?->pangkat),
                        'tmt_pangkat_golongan' => $data['tmt_pangkat_golongan'] ?? null,
                        'jfu_jft' => $data['jfu_jft'] ?? null,
                        'grade' => $data['grade'] ?? null,
                        'pendidikan' => $data['pendidikan'] ?? null,
                        'jurusan_pendidikan' => $data['jurusan_pendidikan'] ?? null,
                        'diklat_pengawas_perikanan' => $data['diklat_pengawas_perikanan'] ?? null,
                        'lhkpn' => $data['lhkpn'] ?? null,
                        'polsus_nomor_sertifikat' => $data['polsus_nomor_sertifikat'] ?? null,
                        'no_hp' => $data['no_hp'] ?? null,
                        'email_aktif' => $data['email_aktif'] ?? null,
                        'email_kkp' => $data['email_kkp'] ?? null,
                        'jenis_asn_id' => $jenisAsnRef?->id,
                        'status_kepegawaian_id' => $statusRef?->id,
                        'pangkat_golongan_id' => $pangkatRef?->id,
                        'jenjang_pendidikan_id' => $pendRef?->id,
                        'is_active' => true,
                        'deleted_at' => null,
                    ]
                );

                if (! empty($data['unit_kerja']) && ! empty($data['jabatan'])) {
                    $unitKerja = UnitKerja::query()
                        ->where('kode_unit', $data['unit_kerja'])
                        ->orWhere('nama_unit', $data['unit_kerja'])
                        ->first();
                    if (! $unitKerja) {
                        $unitKerja = UnitKerja::query()->create([
                            'kode_unit' => Str::upper(Str::slug($data['unit_kerja'], '_')),
                            'nama_unit' => $data['unit_kerja'],
                            'is_active' => true,
                        ]);
                    }

                    $jabatan = Jabatan::query()
                        ->where('kode_jabatan', $data['jabatan'])
                        ->orWhere('nama_jabatan', $data['jabatan'])
                        ->first();
                    if (! $jabatan) {
                        $jabatan = Jabatan::query()->create([
                            'kode_jabatan' => Str::upper(Str::slug($data['jabatan'], '_')),
                            'nama_jabatan' => $data['jabatan'],
                            'is_active' => true,
                        ]);
                    }

                    $current = $pegawai->penempatanAktif;
                    if (! $current || $current->unit_kerja_id !== $unitKerja->id || $current->jabatan_id !== $jabatan->id) {
                        PenempatanPegawai::query()
                            ->where('pegawai_id', $pegawai->id)
                            ->where('is_current', true)
                            ->update(['is_current' => false, 'tanggal_selesai' => now()->toDateString()]);

                        PenempatanPegawai::query()->create([
                            'pegawai_id' => $pegawai->id,
                            'unit_kerja_id' => $unitKerja->id,
                            'jabatan_id' => $jabatan->id,
                            'tanggal_mulai' => $data['tanggal_mulai'] ?? now()->toDateString(),
                            'is_current' => true,
                        ]);
                    }
                }
                break;

            case 'unit_kerja':
                UnitKerja::query()->updateOrCreate(
                    ['kode_unit' => $data['kode_unit']],
                    [
                        'nama_unit' => $data['nama_unit'],
                        'keterangan' => $data['keterangan'] ?? null,
                        'is_active' => $data['is_active'] ?? true,
                    ]
                );
                break;

            case 'unit_organisasi':
                UnitOrganisasi::query()->updateOrCreate(
                    ['kode_organisasi' => $data['kode_organisasi']],
                    [
                        'nama_organisasi' => $data['nama_organisasi'],
                        'keterangan' => $data['keterangan'] ?? null,
                        'is_active' => $data['is_active'] ?? true,
                    ]
                );
                break;

            case 'peta_jabatan':
                PetaJabatan::query()->updateOrCreate(
                    [
                        'unit_organisasi_id' => $data['unit_organisasi_id'],
                        'nama_jabatan' => $data['nama_jabatan'],
                        'kedudukan_peta' => $data['kedudukan_peta'] ?? null,
                    ],
                    [
                        'kebutuhan' => (int) $data['kebutuhan'],
                        'jenis_jabatan' => $data['jenis_jabatan'] ?? null,
                        'eselon' => $data['eselon'] ?? null,
                        'jabatan_fungsional' => $data['jabatan_fungsional'] ?? null,
                        'jenjang' => $data['jenjang'] ?? null,
                        'urutan' => (int) ($data['urutan'] ?? 0),
                        'is_active' => true,
                    ]
                );
                break;

            case 'kewenangan':
                $kewenangan = Kewenangan::query()->firstOrCreate(
                    ['nama_kewenangan' => $data['nama_kewenangan']],
                    ['deskripsi' => $data['deskripsi'] ?? null, 'is_active' => true]
                );
                PegawaiKewenangan::query()->updateOrCreate(
                    ['pegawai_id' => $data['pegawai_id'], 'kewenangan_id' => $kewenangan->id],
                    [
                        'nomor_sk' => $data['nomor_sk'] ?? null,
                        'tanggal_sk' => $data['tanggal_sk'] ?? null,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
                break;

            case 'pengawas_perikanan':
                $kewenanganId = null;
                if (! empty($data['nama_kewenangan'])) {
                    $kewenangan = Kewenangan::query()->firstOrCreate(
                        ['nama_kewenangan' => trim((string) $data['nama_kewenangan'])],
                        ['is_active' => true]
                    );
                    $kewenanganId = $kewenangan->id;
                }
                PengawasPerikanan::query()->updateOrCreate(
                    ['pegawai_id' => $data['pegawai_id']],
                    [
                        'nama_organisasi' => $data['nama_organisasi'] ?? null,
                        'kewenangan_id' => $kewenanganId,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
                break;

            case 'polsus':
                DataPolsus::query()->updateOrCreate(
                    ['pegawai_id' => $data['pegawai_id']],
                    [
                        'no_kta' => $data['no_kta'],
                        'tanggal_terbit' => $data['tanggal_terbit'] ?? null,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
                break;

            case 'ppns':
                DataPpns::query()->updateOrCreate(
                    ['pegawai_id' => $data['pegawai_id']],
                    [
                        'instansi' => $data['instansi'] ?? null,
                        'nomor_skep_ppns' => $data['nomor_skep_ppns'] ?? null,
                        'tanggal_sk' => $data['tanggal_sk'] ?? null,
                        'wilayah_kerja' => $data['wilayah_kerja'] ?? null,
                        'nomor_kta_ppns' => $data['nomor_kta_ppns'] ?? null,
                        'tanggal_kta' => $data['tanggal_kta'] ?? null,
                        'masa_berlaku_kta' => $data['masa_berlaku_kta'] ?? null,
                        'keterangan' => $data['keterangan'] ?? null,
                    ]
                );
                break;
        }
    }

    private function parseDate(mixed $value, string $fieldLabel, array &$errors): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                $errors[] = "Format tanggal {$fieldLabel} tidak valid.";

                return null;
            }
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            $errors[] = "Format tanggal {$fieldLabel} ('{$value}') tidak valid (gunakan YYYY-MM-DD).";

            return null;
        }
    }

    private function parseBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $str = Str::lower(trim((string) $value));

        return ! in_array($str, ['0', 'false', 'nonaktif', 'tidak', 'no'], true);
    }
}
