<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PemetaanJabatan;
use App\Models\PemetaanUnit;
use App\Models\PenempatanPegawai;
use App\Models\PetaJabatan;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Models\User;
use App\Services\BezettingCalculationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EBezettingCoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_authentication_and_inactive_user_protection(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'superadmin@psdkp-cilacap.go.id',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => 'superadmin@psdkp-cilacap.go.id',
            'password' => 'PsdkpCilacap#2026',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk()->assertSee('Dashboard Kondisi Kepegawaian');

        $this->post('/logout')->assertRedirect('/login');

        $user = User::where('email', 'superadmin@psdkp-cilacap.go.id')->firstOrFail();
        $user->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'superadmin@psdkp-cilacap.go.id',
            'password' => 'PsdkpCilacap#2026',
        ])->assertSessionHasErrors('email');
    }

    public function test_role_based_access_control(): void
    {
        $viewer = User::where('email', 'pimpinan@psdkp-cilacap.go.id')->firstOrFail();
        $hrAdmin = User::where('email', 'kepegawaian@psdkp-cilacap.go.id')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@psdkp-cilacap.go.id')->firstOrFail();

        // Viewer can read dashboard, bezetting, rekap, reports
        $this->actingAs($viewer)->get('/dashboard')->assertOk();
        $this->actingAs($viewer)->get('/bezetting')->assertOk();
        $this->actingAs($viewer)->get('/rekapitulasi/unit-kerja')->assertOk();
        $this->actingAs($viewer)->get('/rekapitulasi/jabatan')->assertOk();
        $this->actingAs($viewer)->get('/laporan')->assertOk();

        // Viewer cannot access write endpoints or administrative modules
        $this->actingAs($viewer)->get('/pegawai/create')->assertForbidden();
        $this->actingAs($viewer)->post('/pegawai', [])->assertForbidden();
        $this->actingAs($viewer)->get('/master/unit-kerja')->assertForbidden();
        $this->actingAs($viewer)->get('/pemetaan')->assertForbidden();
        $this->actingAs($viewer)->get('/impor')->assertForbidden();
        $this->actingAs($viewer)->get('/pengaturan')->assertForbidden();

        // Admin Kepegawaian can manage master, pemetaan, pegawai, peta jabatan, import, NOT settings
        $this->actingAs($hrAdmin)->get('/master/unit-kerja')->assertOk();
        $this->actingAs($hrAdmin)->get('/pemetaan')->assertOk();
        $this->actingAs($hrAdmin)->get('/pegawai/create')->assertOk();
        $this->actingAs($hrAdmin)->get('/peta-jabatan/create')->assertOk();
        $this->actingAs($hrAdmin)->get('/impor')->assertOk();
        $this->actingAs($hrAdmin)->get('/pengaturan')->assertForbidden();

        // Super Admin can access settings
        $this->actingAs($superAdmin)->get('/pengaturan')->assertOk();
    }

    public function test_bezetting_calculation_engine_accuracy_and_no_double_counting(): void
    {
        $uk = UnitKerja::create(['kode_unit' => 'UK-CLP', 'nama_unit' => 'Pangkalan PSDKP Cilacap', 'is_active' => true]);
        $ukUnmapped = UnitKerja::create(['kode_unit' => 'UK-UNMAP', 'nama_unit' => 'Pos Belum Dipetakan', 'is_active' => true]);
        $uo = UnitOrganisasi::create(['kode_organisasi' => 'UO-CLP', 'nama_organisasi' => 'Subbagian Umum PSDKP Cilacap', 'is_active' => true]);

        $jabAsn = Jabatan::create(['kode_jabatan' => 'J-PP-1', 'nama_jabatan' => 'Pengawas Perikanan Pertama', 'is_active' => true]);
        $jabLain = Jabatan::create(['kode_jabatan' => 'J-LAIN', 'nama_jabatan' => 'Jabatan Belum Terpetakan', 'is_active' => true]);

        // Peta Jabatan: kebutuhan = 3 (kekurangan test), and kebutuhan = 1 (kelebihan test), and kebutuhan = 0 (zero-division test)
        $pj1 = PetaJabatan::create([
            'unit_organisasi_id' => $uo->id,
            'kedudukan_peta' => 'Kelompok Fungsional',
            'nama_jabatan' => 'Pengawas Perikanan Ahli Pertama',
            'kebutuhan' => 3,
            'jenis_jabatan' => 'Fungsional',
            'jenjang' => 'Ahli Pertama',
            'is_active' => true,
        ]);

        $pjZero = PetaJabatan::create([
            'unit_organisasi_id' => $uo->id,
            'kedudukan_peta' => 'Kelompok Pelaksana',
            'nama_jabatan' => 'Analis Data',
            'kebutuhan' => 0,
            'jenis_jabatan' => 'Pelaksana',
            'is_active' => true,
        ]);

        // Explicit mappings
        PemetaanUnit::create(['unit_kerja_id' => $uk->id, 'unit_organisasi_id' => $uo->id, 'is_active' => true]);
        PemetaanJabatan::create(['jabatan_id' => $jabAsn->id, 'peta_jabatan_id' => $pj1->id, 'is_active' => true]);

        // Pegawai 1: PNS Aktif with historical placement + current placement (must be counted ONCE)
        $p1 = Pegawai::create(['nip' => '199001012015031001', 'nama_pegawai' => 'Budi Santoso', 'jenis_asn' => 'PNS', 'status' => 'Aktif']);
        PenempatanPegawai::create(['pegawai_id' => $p1->id, 'unit_kerja_id' => $ukUnmapped->id, 'jabatan_id' => $jabLain->id, 'is_current' => false]);
        PenempatanPegawai::create(['pegawai_id' => $p1->id, 'unit_kerja_id' => $uk->id, 'jabatan_id' => $jabAsn->id, 'is_current' => true]);

        // Pegawai 2: PNS with status Tugas Belajar (confirmed rule: STILL counted in Bezetting!)
        $p2 = Pegawai::create(['nip' => '199202022018032002', 'nama_pegawai' => 'Siti Aminah', 'jenis_asn' => 'PNS', 'status' => 'Tugas Belajar']);
        PenempatanPegawai::create(['pegawai_id' => $p2->id, 'unit_kerja_id' => $uk->id, 'jabatan_id' => $jabAsn->id, 'is_current' => true]);

        // Pegawai 3: PPPK Aktif
        $p3 = Pegawai::create(['nip' => '199503032023211003', 'nama_pegawai' => 'Andi Wijaya', 'jenis_asn' => 'PPPK', 'status' => 'Aktif']);
        PenempatanPegawai::create(['pegawai_id' => $p3->id, 'unit_kerja_id' => $uk->id, 'jabatan_id' => $jabAsn->id, 'is_current' => true]);

        // Pegawai 4: PPPK in unmapped unit (must appear in unmapped report, NOT counted in pj1)
        $p4 = Pegawai::create(['nip' => '199604042023212004', 'nama_pegawai' => 'Dewi Lestari', 'jenis_asn' => 'PPPK', 'status' => 'Aktif']);
        PenempatanPegawai::create(['pegawai_id' => $p4->id, 'unit_kerja_id' => $ukUnmapped->id, 'jabatan_id' => $jabAsn->id, 'is_current' => true]);

        $service = app(BezettingCalculationService::class);
        $rows = $service->getBezettingPerPetaJabatan();
        $row1 = $rows->firstWhere('id', $pj1->id);
        $rowZero = $rows->firstWhere('id', $pjZero->id);

        $this->assertEquals(2, $row1->bezetting_pns);
        $this->assertEquals(1, $row1->bezetting_pppk);
        $this->assertEquals(3, $row1->total_bezetting);
        $this->assertEquals(0, $row1->selisih);
        $this->assertEquals('0', $row1->indikator);
        $this->assertEquals(100.0, $row1->persentase_pemenuhan);

        // Division by zero guard when kebutuhan = 0
        $this->assertEquals(0.0, $rowZero->persentase_pemenuhan);

        // Increase total > kebutuhan to verify '+' indicator
        $p5 = Pegawai::create(['nip' => '199705052023211005', 'nama_pegawai' => 'Rudi Hartono', 'jenis_asn' => 'PNS', 'status' => 'Aktif']);
        PenempatanPegawai::create(['pegawai_id' => $p5->id, 'unit_kerja_id' => $uk->id, 'jabatan_id' => $jabAsn->id, 'is_current' => true]);

        $summary = $service->getDashboardSummary();
        $this->assertEquals(3, $summary['total_pns']);
        $this->assertEquals(2, $summary['total_pppk']);
        $this->assertEquals(5, $summary['total_asn']);
        $this->assertEquals(4, $summary['total_bezetting']);
        $this->assertEquals(1, $summary['jumlah_kelebihan']);
        $this->assertEquals(0, $summary['jumlah_kekurangan']);
        $this->assertEquals(1, $summary['unmapped_count']);
        $this->assertEquals(1, $summary['unmapped_units_count']);
    }

    public function test_referential_integrity_prevents_hard_delete_of_referenced_unit_kerja(): void
    {
        $hrAdmin = User::where('email', 'kepegawaian@psdkp-cilacap.go.id')->firstOrFail();
        $uk = UnitKerja::create(['kode_unit' => 'UK-REF', 'nama_unit' => 'Unit Direferensikan', 'is_active' => true]);
        $jab = Jabatan::create(['kode_jabatan' => 'J-REF', 'nama_jabatan' => 'Jabatan Ref', 'is_active' => true]);
        $p = Pegawai::create(['nip' => '198801012014021001', 'nama_pegawai' => 'Ref Pegawai', 'jenis_asn' => 'PNS']);
        PenempatanPegawai::create(['pegawai_id' => $p->id, 'unit_kerja_id' => $uk->id, 'jabatan_id' => $jab->id, 'is_current' => true]);

        $this->actingAs($hrAdmin)
            ->delete(route('master.destroy', ['type' => 'unit-kerja', 'id' => $uk->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('unit_kerja', ['id' => $uk->id, 'is_active' => false]);
    }
}
