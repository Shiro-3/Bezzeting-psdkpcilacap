<?php

namespace Tests\Feature;

use App\Models\DataPpns;
use App\Models\Pegawai;
use App\Models\PpnsDokumen;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportExportAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_ppns_document_upload_validation_and_role_protected_download(): void
    {
        Storage::fake('local');

        $hrAdmin = User::where('email', 'kepegawaian@psdkp-cilacap.go.id')->firstOrFail();
        $viewer = User::where('email', 'pimpinan@psdkp-cilacap.go.id')->firstOrFail();

        $pegawai = Pegawai::create(['nip' => '198505052010011005', 'nama_pegawai' => 'PPNS Tester', 'jenis_asn' => 'PNS']);
        $ppns = DataPpns::create([
            'pegawai_id' => $pegawai->id,
            'instansi' => 'KKP',
            'nomor_skep_ppns' => 'SKEP-001',
            'nomor_kta_ppns' => 'KTA-001',
        ]);

        // Reject invalid file extension (e.g., php/exe)
        $badFile = UploadedFile::fake()->create('exploit.php', 50, 'application/x-php');
        $this->actingAs($hrAdmin)
            ->post(route('ppns.dokumen.upload', $ppns), [
                'kategori_dokumen' => 'SK KEMENKUMHAM',
                'file' => $badFile,
            ])
            ->assertSessionHasErrors('file');

        // Accept valid PDF
        $pdf = UploadedFile::fake()->create('skep_ppns.pdf', 120, 'application/pdf');
        $this->actingAs($hrAdmin)
            ->post(route('ppns.dokumen.upload', $ppns), [
                'kategori_dokumen' => 'SK KEMENKUMHAM',
                'file' => $pdf,
            ])
            ->assertRedirect(route('ppns.show', $ppns));

        $dok = PpnsDokumen::firstOrFail();
        Storage::disk('local')->assertExists($dok->path_file);

        // Viewer must be blocked from downloading internal PPNS documents
        $this->actingAs($viewer)
            ->get(route('ppns.dokumen.download', $dok))
            ->assertForbidden();

        // HR Admin can download
        $this->actingAs($hrAdmin)
            ->get(route('ppns.dokumen.download', $dok))
            ->assertOk();
    }

    public function test_excel_import_preview_duplicate_detection_and_commit_and_reports(): void
    {
        $hrAdmin = User::where('email', 'kepegawaian@psdkp-cilacap.go.id')->firstOrFail();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['nip', 'nama_pegawai', 'jenis_asn', 'status', 'golongan', 'unit_kerja', 'jabatan'],
            ['199101012018011001', 'Ahmad Fauzi', 'PNS', 'Aktif', 'III/b', 'Pangkalan PSDKP Cilacap', 'Pengawas Perikanan'],
            ['199101012018011001', 'Ahmad Duplikat', 'PNS', 'Aktif', 'III/b', 'Pangkalan PSDKP Cilacap', 'Pengawas Perikanan'],
            ['199402022023212002', 'Rina Kartika', 'PPPK', 'Aktif', 'IX', 'Satwas Cilacap', 'Analis SDM'],
        ]);

        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_import_asn.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        $uploaded = new UploadedFile($tmpPath, 'test_import_asn.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($hrAdmin)
            ->post(route('import.preview'), [
                'entity' => 'pegawai',
                'file' => $uploaded,
            ])
            ->assertRedirect(route('import.index'));

        $preview = session('import_preview');
        $this->assertNotNull($preview);
        $this->assertEquals(2, $preview['valid_count']);
        $this->assertEquals(1, $preview['error_count']);
        $this->assertEquals(1, $preview['duplicate_count']);

        $this->actingAs($hrAdmin)
            ->post(route('import.commit'))
            ->assertRedirect(route('import.index'));

        $this->assertDatabaseHas('pegawai', ['nip' => '199101012018011001', 'nama_pegawai' => 'Ahmad Fauzi']);
        $this->assertDatabaseHas('pegawai', ['nip' => '199402022023212002', 'nama_pegawai' => 'Rina Kartika']);

        // Verify Excel and PDF exports work dynamically
        $this->actingAs($hrAdmin)->get(route('reports.excel', ['type' => 'asn']))->assertOk();
        $this->actingAs($hrAdmin)->get(route('reports.pdf', ['type' => 'bezetting']))->assertOk();

        @unlink($tmpPath);
    }
}
