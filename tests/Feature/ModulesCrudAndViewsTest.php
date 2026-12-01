<?php

namespace Tests\Feature;

use App\Models\DataPolsus;
use App\Models\DataPpns;
use App\Models\Jabatan;
use App\Models\Kewenangan;
use App\Models\Pegawai;
use App\Models\PengawasPerikanan;
use App\Models\PetaJabatan;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulesCrudAndViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_pegawai_crud_filters_and_placement_history(): void
    {
        $hrAdmin = User::where('email', 'kepegawaian@psdkp-cilacap.go.id')->firstOrFail();
        $uk1 = UnitKerja::create(['kode_unit' => 'UK-1', 'nama_unit' => 'Pangkalan Cilacap']);
        $uk2 = UnitKerja::create(['kode_unit' => 'UK-2', 'nama_unit' => 'Satwas Banyuwangi']);
        $jab1 = Jabatan::create(['kode_jabatan' => 'JAB-1', 'nama_jabatan' => 'Pengawas Perikanan']);
        $jab2 = Jabatan::create(['kode_jabatan' => 'JAB-2', 'nama_jabatan' => 'Analis Kepegawaian']);

        $this->actingAs($hrAdmin)->post(route('pegawai.store'), [
            'nip' => '199301012019031001',
            'nama_pegawai' => 'Dewi Sartika',
            'jenis_asn' => 'PNS',
            'status' => 'Aktif',
            'golongan' => 'III/b',
            'pendidikan' => 'S1',
            'jurusan_pendidikan' => 'Perikanan',
            'unit_kerja_id' => $uk1->id,
            'jabatan_id' => $jab1->id,
            'email_aktif' => 'dewi@example.com',
        ])->assertRedirect();

        $pegawai = Pegawai::where('nip', '199301012019031001')->firstOrFail();

        $this->actingAs($hrAdmin)->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee('Dewi Sartika')
            ->assertSee('Pangkalan Cilacap');

        // Move employee to uk2 / jab2 -> old placement must become is_current = false
        $this->actingAs($hrAdmin)->put(route('pegawai.update', $pegawai), [
            'nip' => '199301012019031001',
            'nama_pegawai' => 'Dewi Sartika',
            'jenis_asn' => 'PNS',
            'status' => 'Aktif',
            'golongan' => 'III/c',
            'pendidikan' => 'S1',
            'unit_kerja_id' => $uk2->id,
            'jabatan_id' => $jab2->id,
        ])->assertRedirect(route('pegawai.show', $pegawai));

        $this->assertEquals(2, $pegawai->penempatan()->count());
        $this->assertEquals(1, $pegawai->penempatan()->where('is_current', true)->count());
        $this->assertEquals($uk2->id, $pegawai->fresh()->penempatanAktif->unit_kerja_id);

        // Filters work
        $this->actingAs($hrAdmin)->get(route('pegawai.index', [
            'q' => 'Dewi',
            'unit_kerja_id' => $uk2->id,
            'jenis_asn' => 'PNS',
            'golongan' => 'III/c',
        ]))->assertOk()->assertSee('Dewi Sartika');

        // Soft delete
        $this->actingAs($hrAdmin)->delete(route('pegawai.destroy', $pegawai))
            ->assertRedirect(route('pegawai.index'));
        $this->assertSoftDeleted('pegawai', ['id' => $pegawai->id]);
    }

    public function test_kewenangan_pengawas_polsus_ppns_peta_jabatan_and_pemetaan_flows(): void
    {
        $hrAdmin = User::where('email', 'kepegawaian@psdkp-cilacap.go.id')->firstOrFail();

        $uk = UnitKerja::create(['kode_unit' => 'UK-A', 'nama_unit' => 'Unit A']);
        $uo = UnitOrganisasi::create(['kode_organisasi' => 'UO-A', 'nama_organisasi' => 'Org A']);
        $jab = Jabatan::create(['kode_jabatan' => 'J-A', 'nama_jabatan' => 'Jabatan A']);
        $pegawai = Pegawai::create(['nip' => '199005052015031009', 'nama_pegawai' => 'Hendra Gunawan', 'jenis_asn' => 'PNS']);
        $pegawai->penempatan()->create(['unit_kerja_id' => $uk->id, 'jabatan_id' => $jab->id, 'is_current' => true]);

        // Peta Jabatan CRUD
        $this->actingAs($hrAdmin)->post(route('peta-jabatan.store'), [
            'unit_organisasi_id' => $uo->id,
            'kedudukan_peta' => 'Seksi Pengawasan',
            'nama_jabatan' => 'Pengawas Perikanan Ahli Muda',
            'kebutuhan' => 2,
            'jenis_jabatan' => 'Fungsional',
            'jenjang' => 'Ahli Muda',
        ])->assertRedirect(route('peta-jabatan.index'));

        $pj = PetaJabatan::firstOrFail();
        $this->actingAs($hrAdmin)->get(route('peta-jabatan.show', $pj))->assertOk()->assertSee('Pengawas Perikanan Ahli Muda');

        // Pemetaan
        $this->actingAs($hrAdmin)->post(route('pemetaan.unit.store'), [
            'unit_kerja_id' => $uk->id,
            'unit_organisasi_id' => $uo->id,
        ])->assertRedirect(route('pemetaan.index'));

        $this->actingAs($hrAdmin)->post(route('pemetaan.jabatan.store'), [
            'jabatan_id' => $jab->id,
            'peta_jabatan_id' => $pj->id,
        ])->assertRedirect(route('pemetaan.index'));

        // Prevent mapping same ASN jabatan to a second Peta Jabatan in same Unit Organisasi
        $pj2 = PetaJabatan::create([
            'unit_organisasi_id' => $uo->id,
            'nama_jabatan' => 'Jabatan Lain',
            'kebutuhan' => 1,
        ]);
        $this->actingAs($hrAdmin)->post(route('pemetaan.jabatan.store'), [
            'jabatan_id' => $jab->id,
            'peta_jabatan_id' => $pj2->id,
        ])->assertSessionHasErrors('jabatan_id');

        // Kewenangan + Pengawas + Polsus + PPNS
        $this->actingAs($hrAdmin)->post(route('kewenangan.master.store'), [
            'nama_kewenangan' => 'Pengawasan Laut',
        ])->assertRedirect(route('kewenangan.index'));
        $kw = Kewenangan::firstOrFail();

        $this->actingAs($hrAdmin)->post(route('kewenangan.assignment.store'), [
            'pegawai_id' => $pegawai->id,
            'kewenangan_id' => $kw->id,
            'nomor_sk' => 'SK-123',
        ])->assertRedirect(route('kewenangan.index'));

        $this->actingAs($hrAdmin)->post(route('pengawas-perikanan.store'), [
            'pegawai_id' => $pegawai->id,
            'nama_organisasi' => 'PSDKP Cilacap',
            'kewenangan_id' => $kw->id,
        ])->assertRedirect(route('pengawas-perikanan.index'));
        $pp = PengawasPerikanan::firstOrFail();
        $this->actingAs($hrAdmin)->get(route('pengawas-perikanan.show', $pp))->assertOk()->assertSee('Hendra Gunawan');

        $this->actingAs($hrAdmin)->post(route('polsus.store'), [
            'pegawai_id' => $pegawai->id,
            'no_kta' => 'KTA-POLSUS-99',
        ])->assertRedirect(route('polsus.index'));
        $pol = DataPolsus::firstOrFail();
        $this->actingAs($hrAdmin)->get(route('polsus.show', $pol))->assertOk()->assertSee('KTA-POLSUS-99');

        $this->actingAs($hrAdmin)->post(route('ppns.store'), [
            'pegawai_id' => $pegawai->id,
            'nomor_skep_ppns' => 'SKEP-999',
            'nomor_kta_ppns' => 'KTA-PPNS-999',
        ])->assertRedirect();
        $ppns = DataPpns::firstOrFail();
        $this->actingAs($hrAdmin)->get(route('ppns.show', $ppns))->assertOk()->assertSee('SKEP-999');

        // Rekapitulasi, Bezetting, Reports views render cleanly
        $this->actingAs($hrAdmin)->get(route('rekap.unit-kerja'))->assertOk()->assertSee('Unit A');
        $this->actingAs($hrAdmin)->get(route('rekap.jabatan'))->assertOk()->assertSee('Jabatan A');
        $this->actingAs($hrAdmin)->get(route('bezetting.index'))->assertOk()->assertSee('Pengawas Perikanan Ahli Muda');
        $this->actingAs($hrAdmin)->get(route('reports.index'))->assertOk();
    }

    public function test_super_admin_settings_and_user_management(): void
    {
        $superAdmin = User::where('email', 'superadmin@psdkp-cilacap.go.id')->firstOrFail();
        $viewerRole = Role::where('slug', Role::PIMPINAN_VIEWER)->firstOrFail();

        $this->actingAs($superAdmin)->put(route('settings.update'), [
            'settings' => [
                'upt_nama' => 'Pangkalan PSDKP Cilacap (Terverifikasi)',
            ],
        ])->assertRedirect(route('settings.index'));

        $this->assertDatabaseHas('system_settings', [
            'key' => 'upt_nama',
            'value' => 'Pangkalan PSDKP Cilacap (Terverifikasi)',
        ]);

        $this->actingAs($superAdmin)->post(route('settings.users.store'), [
            'name' => 'Operator Unit',
            'email' => 'operator@psdkp-cilacap.go.id',
            'password' => 'Operator#2026',
            'role_id' => $viewerRole->id,
            'is_active' => 1,
        ])->assertRedirect(route('settings.index', ['tab' => 'users']));

        $this->assertDatabaseHas('users', ['email' => 'operator@psdkp-cilacap.go.id']);
    }
}
