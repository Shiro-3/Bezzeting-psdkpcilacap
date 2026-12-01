<?php

namespace App\Services;

use App\Models\Pegawai;
use App\Models\PetaJabatan;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BezettingCalculationService
{
    /**
     * Hitung Bezetting per baris Master Peta Jabatan secara dinamis dari database.
     * Seluruh PNS dan PPPK yang tercatat pada unit kerja (penempatan is_current = true)
     * serta memiliki pemetaan unit & pemetaan jabatan eksplisit ikut dihitung.
     */
    public function getBezettingPerPetaJabatan(array $filters = []): Collection
    {
        $countsSubquery = DB::table('pegawai as p')
            ->join('penempatan_pegawai as pp', function ($join) {
                $join->on('pp.pegawai_id', '=', 'p.id')
                    ->where('pp.is_current', '=', true);
            })
            ->join('pemetaan_unit as pu', function ($join) {
                $join->on('pu.unit_kerja_id', '=', 'pp.unit_kerja_id')
                    ->where('pu.is_active', '=', true);
            })
            ->join('peta_jabatan as pj_target', function ($join) {
                $join->on('pj_target.unit_organisasi_id', '=', 'pu.unit_organisasi_id')
                    ->where('pj_target.is_active', '=', true);
            })
            ->join('pemetaan_jabatan as pmj', function ($join) {
                $join->on('pmj.jabatan_id', '=', 'pp.jabatan_id')
                    ->on('pmj.peta_jabatan_id', '=', 'pj_target.id')
                    ->where('pmj.is_active', '=', true);
            })
            ->whereNull('p.deleted_at')
            ->whereIn(DB::raw('UPPER(p.jenis_asn)'), ['PNS', 'PPPK'])
            ->groupBy('pj_target.id')
            ->select([
                'pj_target.id as peta_jabatan_id',
                DB::raw("COUNT(DISTINCT CASE WHEN UPPER(p.jenis_asn) = 'PNS' THEN p.id END) as bezetting_pns"),
                DB::raw("COUNT(DISTINCT CASE WHEN UPPER(p.jenis_asn) = 'PPPK' THEN p.id END) as bezetting_pppk"),
            ]);

        $query = PetaJabatan::query()
            ->from('peta_jabatan as pj')
            ->join('unit_organisasi as uo', 'uo.id', '=', 'pj.unit_organisasi_id')
            ->leftJoinSub($countsSubquery, 'agg', function ($join) {
                $join->on('agg.peta_jabatan_id', '=', 'pj.id');
            })
            ->select([
                'pj.*',
                'uo.kode_organisasi',
                'uo.nama_organisasi',
                DB::raw('COALESCE(agg.bezetting_pns, 0) as bezetting_pns'),
                DB::raw('COALESCE(agg.bezetting_pppk, 0) as bezetting_pppk'),
            ]);

        if (! isset($filters['include_inactive']) || ! $filters['include_inactive']) {
            $query->where('pj.is_active', true);
        }

        if (! empty($filters['unit_organisasi_id'])) {
            $query->where('pj.unit_organisasi_id', $filters['unit_organisasi_id']);
        }

        if (! empty($filters['jenis_jabatan'])) {
            $query->where('pj.jenis_jabatan', $filters['jenis_jabatan']);
        }

        if (! empty($filters['eselon'])) {
            $query->where('pj.eselon', $filters['eselon']);
        }

        if (! empty($filters['jenjang'])) {
            $query->where('pj.jenjang', $filters['jenjang']);
        }

        if (! empty($filters['search'])) {
            $search = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($search) {
                $q->where('pj.nama_jabatan', 'like', $search)
                    ->orWhere('pj.kedudukan_peta', 'like', $search)
                    ->orWhere('uo.nama_organisasi', 'like', $search);
            });
        }

        $rows = $query
            ->orderBy('uo.nama_organisasi')
            ->orderBy('pj.urutan')
            ->orderBy('pj.nama_jabatan')
            ->get()
            ->map(function ($row) {
                $kebutuhan = (int) $row->kebutuhan;
                $pns = (int) $row->bezetting_pns;
                $pppk = (int) $row->bezetting_pppk;
                $total = $pns + $pppk;
                $selisih = $total - $kebutuhan;

                $row->kebutuhan = $kebutuhan;
                $row->bezetting_pns = $pns;
                $row->bezetting_pppk = $pppk;
                $row->total_bezetting = $total;
                $row->selisih = $selisih;
                $row->indikator = $selisih > 0 ? '+'.$selisih : (string) $selisih;
                $row->status_bezetting = match (true) {
                    $selisih > 0 => 'Kelebihan',
                    $selisih < 0 => 'Kekurangan',
                    default => 'Sesuai',
                };
                $row->persentase_pemenuhan = $kebutuhan > 0
                    ? round(($total / $kebutuhan) * 100, 1)
                    : ($total > 0 ? 100.0 : 0.0);

                return $row;
            });

        if (! empty($filters['status_bezetting'])) {
            $rows = $rows->filter(fn ($r) => $r->status_bezetting === $filters['status_bezetting'])->values();
        }

        return $rows;
    }

    /**
     * Ringkasan KPI Dashboard & data visualisasi.
     */
    public function getDashboardSummary(): array
    {
        $asnCounts = Pegawai::query()
            ->selectRaw("
                COUNT(*) as total_asn,
                SUM(CASE WHEN UPPER(jenis_asn) = 'PNS' THEN 1 ELSE 0 END) as total_pns,
                SUM(CASE WHEN UPPER(jenis_asn) = 'PPPK' THEN 1 ELSE 0 END) as total_pppk
            ")
            ->first();

        $petaRows = $this->getBezettingPerPetaJabatan();

        $totalKebutuhan = (int) $petaRows->sum('kebutuhan');
        $totalBezettingPeta = (int) $petaRows->sum('total_bezetting');
        $jumlahKekurangan = (int) $petaRows->filter(fn ($r) => $r->selisih < 0)->sum(fn ($r) => abs($r->selisih));
        $jumlahKelebihan = (int) $petaRows->filter(fn ($r) => $r->selisih > 0)->sum('selisih');

        $jumlahUnitKerja = UnitKerja::query()->where('is_active', true)->count();
        $jumlahUnitOrganisasi = UnitOrganisasi::query()->where('is_active', true)->count();
        $jumlahJabatanPeta = $petaRows->count();

        $unmapped = $this->getUnmappedSummary();

        return [
            'total_pns' => (int) ($asnCounts->total_pns ?? 0),
            'total_pppk' => (int) ($asnCounts->total_pppk ?? 0),
            'total_asn' => (int) ($asnCounts->total_asn ?? 0),
            'jumlah_unit_kerja' => $jumlahUnitKerja,
            'jumlah_unit_organisasi' => $jumlahUnitOrganisasi,
            'jumlah_jabatan_peta' => $jumlahJabatanPeta,
            'total_kebutuhan' => $totalKebutuhan,
            'total_bezetting' => $totalBezettingPeta,
            'jumlah_kekurangan' => $jumlahKekurangan,
            'jumlah_kelebihan' => $jumlahKelebihan,
            'persentase_pemenuhan_total' => $totalKebutuhan > 0
                ? round(($totalBezettingPeta / $totalKebutuhan) * 100, 1)
                : ($totalBezettingPeta > 0 ? 100.0 : 0.0),
            'unmapped_count' => $unmapped['total_pegawai_belum_terpetakan'],
            'unmapped_units_count' => $unmapped['unit_kerja_belum_dipetakan']->count(),
            'rekap_unit_kerja' => $this->getRekapUnitKerja(),
            'rekap_jabatan' => $this->getRekapJabatan(),
            'statistik_unit_organisasi' => $this->getStatistikUnitOrganisasi($petaRows),
        ];
    }

    /**
     * Rekap PNS, PPPK, dan Total ASN per Unit Kerja.
     */
    public function getRekapUnitKerja(?int $unitKerjaId = null, ?string $jenisAsn = null): Collection
    {
        $query = DB::table('unit_kerja as uk')
            ->leftJoin('penempatan_pegawai as pp', function ($join) {
                $join->on('pp.unit_kerja_id', '=', 'uk.id')
                    ->where('pp.is_current', '=', true);
            })
            ->leftJoin('pegawai as p', function ($join) {
                $join->on('p.id', '=', 'pp.pegawai_id')
                    ->whereNull('p.deleted_at');
            })
            ->where('uk.is_active', true);

        if ($unitKerjaId) {
            $query->where('uk.id', $unitKerjaId);
        }

        if ($jenisAsn) {
            $query->whereRaw('UPPER(p.jenis_asn) = ?', [strtoupper($jenisAsn)]);
        }

        return $query
            ->groupBy('uk.id', 'uk.kode_unit', 'uk.nama_unit')
            ->select([
                'uk.id',
                'uk.kode_unit',
                'uk.nama_unit',
                DB::raw("COUNT(DISTINCT CASE WHEN UPPER(p.jenis_asn) = 'PNS' THEN p.id END) as jumlah_pns"),
                DB::raw("COUNT(DISTINCT CASE WHEN UPPER(p.jenis_asn) = 'PPPK' THEN p.id END) as jumlah_pppk"),
                DB::raw('COUNT(DISTINCT p.id) as total_asn'),
            ])
            ->orderBy('uk.nama_unit')
            ->get()
            ->map(function ($row) {
                $row->jumlah_pns = (int) $row->jumlah_pns;
                $row->jumlah_pppk = (int) $row->jumlah_pppk;
                $row->total_asn = (int) $row->total_asn;

                return $row;
            });
    }

    /**
     * Rekap jumlah pegawai per Jabatan ASN.
     */
    public function getRekapJabatan(?int $unitKerjaId = null, ?string $jenisAsn = null): Collection
    {
        $query = DB::table('jabatan as j')
            ->leftJoin('penempatan_pegawai as pp', function ($join) use ($unitKerjaId) {
                $join->on('pp.jabatan_id', '=', 'j.id')
                    ->where('pp.is_current', '=', true);
                if ($unitKerjaId) {
                    $join->where('pp.unit_kerja_id', '=', $unitKerjaId);
                }
            })
            ->leftJoin('pegawai as p', function ($join) use ($jenisAsn) {
                $join->on('p.id', '=', 'pp.pegawai_id')
                    ->whereNull('p.deleted_at');
                if ($jenisAsn) {
                    $join->whereRaw('UPPER(p.jenis_asn) = ?', [strtoupper($jenisAsn)]);
                }
            })
            ->where('j.is_active', true);

        return $query
            ->groupBy('j.id', 'j.kode_jabatan', 'j.nama_jabatan')
            ->select([
                'j.id',
                'j.kode_jabatan',
                'j.nama_jabatan',
                DB::raw("COUNT(DISTINCT CASE WHEN UPPER(p.jenis_asn) = 'PNS' THEN p.id END) as jumlah_pns"),
                DB::raw("COUNT(DISTINCT CASE WHEN UPPER(p.jenis_asn) = 'PPPK' THEN p.id END) as jumlah_pppk"),
                DB::raw('COUNT(DISTINCT p.id) as jumlah_pegawai'),
            ])
            ->orderByDesc('jumlah_pegawai')
            ->orderBy('j.nama_jabatan')
            ->get()
            ->map(function ($row) {
                $row->jumlah_pns = (int) $row->jumlah_pns;
                $row->jumlah_pppk = (int) $row->jumlah_pppk;
                $row->jumlah_pegawai = (int) $row->jumlah_pegawai;

                return $row;
            });
    }

    /**
     * Statistik agregat Bezetting per Unit Organisasi.
     */
    public function getStatistikUnitOrganisasi(?Collection $petaRows = null): Collection
    {
        $rows = $petaRows ?? $this->getBezettingPerPetaJabatan();

        return $rows->groupBy('unit_organisasi_id')->map(function (Collection $group) {
            $first = $group->first();
            $kebutuhan = (int) $group->sum('kebutuhan');
            $pns = (int) $group->sum('bezetting_pns');
            $pppk = (int) $group->sum('bezetting_pppk');
            $total = $pns + $pppk;
            $selisih = $total - $kebutuhan;

            return (object) [
                'unit_organisasi_id' => $first->unit_organisasi_id,
                'kode_organisasi' => $first->kode_organisasi,
                'nama_organisasi' => $first->nama_organisasi,
                'jumlah_jabatan' => $group->count(),
                'kebutuhan' => $kebutuhan,
                'bezetting_pns' => $pns,
                'bezetting_pppk' => $pppk,
                'total_bezetting' => $total,
                'selisih' => $selisih,
                'indikator' => $selisih > 0 ? '+'.$selisih : (string) $selisih,
                'persentase_pemenuhan' => $kebutuhan > 0
                    ? round(($total / $kebutuhan) * 100, 1)
                    : ($total > 0 ? 100.0 : 0.0),
            ];
        })->values();
    }

    /**
     * Identifikasi data Unit Kerja dan Pegawai yang belum terpetakan ke Peta Jabatan.
     */
    public function getUnmappedSummary(): array
    {
        $unitKerjaBelumDipetakan = UnitKerja::query()
            ->where('is_active', true)
            ->whereDoesntHave('pemetaanUnit', fn ($q) => $q->where('is_active', true))
            ->orderBy('nama_unit')
            ->get();

        $pegawaiTanpaPenempatan = Pegawai::query()
            ->whereDoesntHave('penempatanAktif')
            ->orderBy('nama_pegawai')
            ->get(['id', 'nip', 'nama_pegawai', 'jenis_asn']);

        $pegawaiUnitBelumDipetakan = DB::table('pegawai as p')
            ->join('penempatan_pegawai as pp', function ($join) {
                $join->on('pp.pegawai_id', '=', 'p.id')->where('pp.is_current', '=', true);
            })
            ->join('unit_kerja as uk', 'uk.id', '=', 'pp.unit_kerja_id')
            ->join('jabatan as j', 'j.id', '=', 'pp.jabatan_id')
            ->leftJoin('pemetaan_unit as pu', function ($join) {
                $join->on('pu.unit_kerja_id', '=', 'uk.id')->where('pu.is_active', '=', true);
            })
            ->whereNull('p.deleted_at')
            ->whereNull('pu.id')
            ->select([
                'p.id',
                'p.nip',
                'p.nama_pegawai',
                'p.jenis_asn',
                'uk.nama_unit',
                'j.nama_jabatan',
            ])
            ->orderBy('p.nama_pegawai')
            ->get();

        $pegawaiJabatanBelumDipetakan = DB::table('pegawai as p')
            ->join('penempatan_pegawai as pp', function ($join) {
                $join->on('pp.pegawai_id', '=', 'p.id')->where('pp.is_current', '=', true);
            })
            ->join('unit_kerja as uk', 'uk.id', '=', 'pp.unit_kerja_id')
            ->join('jabatan as j', 'j.id', '=', 'pp.jabatan_id')
            ->join('pemetaan_unit as pu', function ($join) {
                $join->on('pu.unit_kerja_id', '=', 'uk.id')->where('pu.is_active', '=', true);
            })
            ->join('unit_organisasi as uo', 'uo.id', '=', 'pu.unit_organisasi_id')
            ->leftJoin('pemetaan_jabatan as pmj', function ($join) {
                $join->on('pmj.jabatan_id', '=', 'j.id')->where('pmj.is_active', '=', true);
            })
            ->leftJoin('peta_jabatan as pj', function ($join) {
                $join->on('pj.id', '=', 'pmj.peta_jabatan_id')
                    ->on('pj.unit_organisasi_id', '=', 'uo.id')
                    ->where('pj.is_active', '=', true);
            })
            ->whereNull('p.deleted_at')
            ->groupBy('p.id', 'p.nip', 'p.nama_pegawai', 'p.jenis_asn', 'uk.nama_unit', 'uo.nama_organisasi', 'j.id', 'j.nama_jabatan')
            ->havingRaw('COUNT(pj.id) = 0')
            ->select([
                'p.id',
                'p.nip',
                'p.nama_pegawai',
                'p.jenis_asn',
                'uk.nama_unit',
                'uo.nama_organisasi',
                'j.id as jabatan_id',
                'j.nama_jabatan',
            ])
            ->orderBy('p.nama_pegawai')
            ->get();

        $unmappedIds = collect()
            ->merge($pegawaiTanpaPenempatan->pluck('id'))
            ->merge($pegawaiUnitBelumDipetakan->pluck('id'))
            ->merge($pegawaiJabatanBelumDipetakan->pluck('id'))
            ->unique();

        return [
            'unit_kerja_belum_dipetakan' => $unitKerjaBelumDipetakan,
            'pegawai_tanpa_penempatan' => $pegawaiTanpaPenempatan,
            'pegawai_unit_belum_dipetakan' => $pegawaiUnitBelumDipetakan,
            'pegawai_jabatan_belum_dipetakan' => $pegawaiJabatanBelumDipetakan,
            'total_pegawai_belum_terpetakan' => $unmappedIds->count(),
        ];
    }
}
