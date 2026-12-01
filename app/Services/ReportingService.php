<?php

namespace App\Services;

use App\Models\DataPolsus;
use App\Models\DataPpns;
use App\Models\Pegawai;
use App\Models\PengawasPerikanan;
use App\Models\SystemSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportingService
{
    public const REPORTS = [
        'asn' => 'Data ASN Keseluruhan',
        'rekap_jenis_asn' => 'Rekap PNS dan PPPK',
        'rekap_unit_kerja' => 'Rekap per Unit Kerja',
        'rekap_jabatan' => 'Rekap per Jabatan',
        'pengawas_perikanan' => 'Data Pengawas Perikanan',
        'polsus' => 'Data Polsus',
        'ppns' => 'Data PPNS',
        'peta_jabatan' => 'Master Peta Jabatan',
        'bezetting' => 'Rekapitulasi Bezetting',
        'gap_bezetting' => 'Kekurangan dan Kelebihan Pegawai',
    ];

    public function __construct(
        private readonly BezettingCalculationService $bezettingService,
        private readonly ExcelExportService $excelExport
    ) {
    }

    public function buildReportDataset(string $type): array
    {
        abort_unless(isset(self::REPORTS[$type]), 404);
        $title = self::REPORTS[$type];

        return match ($type) {
            'asn' => $this->buildAsnDataset($title),
            'rekap_jenis_asn' => $this->buildRekapJenisAsnDataset($title),
            'rekap_unit_kerja' => $this->buildRekapUnitKerjaDataset($title),
            'rekap_jabatan' => $this->buildRekapJabatanDataset($title),
            'pengawas_perikanan' => $this->buildPengawasDataset($title),
            'polsus' => $this->buildPolsusDataset($title),
            'ppns' => $this->buildPpnsDataset($title),
            'peta_jabatan' => $this->buildBezettingDataset($title, false),
            'bezetting' => $this->buildBezettingDataset($title, false),
            'gap_bezetting' => $this->buildBezettingDataset($title, true),
        };
    }

    public function exportExcel(string $type): StreamedResponse
    {
        $dataset = $this->buildReportDataset($type);
        $filename = 'laporan_'.$type.'_'.now()->format('Ymd_His').'.xlsx';

        return $this->excelExport->exportArray(
            $filename,
            $dataset['sheet'],
            $dataset['title'],
            $dataset['headers'],
            $dataset['rows']
        );
    }

    public function exportPdf(string $type): Response
    {
        $dataset = $this->buildReportDataset($type);
        $paper = SystemSetting::getValue('laporan_ukuran_kertas', 'A4') ?: 'A4';
        $orientation = SystemSetting::getValue('laporan_orientasi', 'landscape') ?: 'landscape';

        $settings = [
            'upt_nama' => SystemSetting::getValue('upt_nama', 'Pangkalan PSDKP Cilacap'),
            'upt_kementerian' => SystemSetting::getValue('upt_kementerian', 'Kementerian Kelautan dan Perikanan'),
            'upt_alamat' => SystemSetting::getValue('upt_alamat', ''),
            'upt_kepala' => SystemSetting::getValue('upt_kepala', 'Kepala Pangkalan PSDKP Cilacap'),
        ];

        $pdf = Pdf::loadView('reports.pdf-table', [
            'dataset' => $dataset,
            'settings' => $settings,
            'printedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper($paper, $orientation);

        return $pdf->download('laporan_'.$type.'_'.now()->format('Ymd_His').'.pdf');
    }

    private function buildAsnDataset(string $title): array
    {
        $items = Pegawai::query()
            ->with(['penempatanAktif.unitKerja', 'penempatanAktif.jabatan'])
            ->orderBy('nama_pegawai')
            ->get();

        $rows = $items->values()->map(fn ($p, $i) => [
            $i + 1,
            $p->nip,
            $p->nama_pegawai,
            $p->jenis_asn,
            $p->status ?? '-',
            trim(($p->pangkat ?? '').' / '.($p->golongan ?? ''), ' /'),
            $p->penempatanAktif?->unitKerja?->nama_unit ?? 'Belum Ditempatkan',
            $p->penempatanAktif?->jabatan?->nama_jabatan ?? '-',
            $p->pendidikan ?? '-',
        ])->all();

        return [
            'type' => 'asn',
            'title' => $title,
            'sheet' => 'Data ASN',
            'headers' => ['No', 'NIP', 'Nama Pegawai', 'Jenis ASN', 'Status', 'Pangkat / Gol', 'Unit Kerja', 'Jabatan', 'Pendidikan'],
            'rows' => $rows,
        ];
    }

    private function buildRekapJenisAsnDataset(string $title): array
    {
        $summary = $this->bezettingService->getDashboardSummary();
        $rows = [
            [1, 'PNS', 'Pegawai Negeri Sipil', $summary['total_pns']],
            [2, 'PPPK', 'Pegawai Pemerintah dengan Perjanjian Kerja', $summary['total_pppk']],
            ['', 'TOTAL', 'Total Keseluruhan ASN', $summary['total_asn']],
        ];

        return [
            'type' => 'rekap_jenis_asn',
            'title' => $title,
            'sheet' => 'Rekap PNS PPPK',
            'headers' => ['No', 'Jenis ASN', 'Keterangan', 'Jumlah Pegawai'],
            'rows' => $rows,
        ];
    }

    private function buildRekapUnitKerjaDataset(string $title): array
    {
        $items = $this->bezettingService->getRekapUnitKerja();
        $rows = $items->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->kode_unit,
            $r->nama_unit,
            $r->jumlah_pns,
            $r->jumlah_pppk,
            $r->total_asn,
        ])->all();

        $rows[] = ['', '', 'TOTAL KESELURUHAN', $items->sum('jumlah_pns'), $items->sum('jumlah_pppk'), $items->sum('total_asn')];

        return [
            'type' => 'rekap_unit_kerja',
            'title' => $title,
            'sheet' => 'Rekap Unit Kerja',
            'headers' => ['No', 'Kode Unit', 'Unit Kerja', 'Jumlah PNS', 'Jumlah PPPK', 'Total ASN'],
            'rows' => $rows,
        ];
    }

    private function buildRekapJabatanDataset(string $title): array
    {
        $items = $this->bezettingService->getRekapJabatan();
        $rows = $items->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->kode_jabatan,
            $r->nama_jabatan,
            $r->jumlah_pns,
            $r->jumlah_pppk,
            $r->jumlah_pegawai,
        ])->all();

        $rows[] = ['', '', 'TOTAL KESELURUHAN', $items->sum('jumlah_pns'), $items->sum('jumlah_pppk'), $items->sum('jumlah_pegawai')];

        return [
            'type' => 'rekap_jabatan',
            'title' => $title,
            'sheet' => 'Rekap Jabatan',
            'headers' => ['No', 'Kode Jabatan', 'Nama Jabatan', 'PNS', 'PPPK', 'Jumlah Pegawai'],
            'rows' => $rows,
        ];
    }

    private function buildPengawasDataset(string $title): array
    {
        $items = PengawasPerikanan::query()
            ->with(['pegawai.penempatanAktif.unitKerja', 'kewenangan'])
            ->get();

        $rows = $items->values()->map(fn ($item, $i) => [
            $i + 1,
            $item->pegawai?->penempatanAktif?->unitKerja?->nama_unit ?? '-',
            $item->nama_organisasi ?? '-',
            $item->pegawai?->nama_pegawai ?? '-',
            $item->pegawai?->nip ?? '-',
            $item->pegawai?->golongan ?? '-',
            $item->pegawai?->pangkat ?? '-',
            $item->pegawai?->jenis_asn ?? '-',
            $item->kewenangan?->nama_kewenangan ?? '-',
        ])->all();

        return [
            'type' => 'pengawas_perikanan',
            'title' => $title,
            'sheet' => 'Pengawas Perikanan',
            'headers' => ['No', 'Unit Kerja', 'Nama Organisasi', 'Nama Pegawai', 'NIP', 'Golongan', 'Pangkat', 'Jenis ASN', 'Kewenangan'],
            'rows' => $rows,
        ];
    }

    private function buildPolsusDataset(string $title): array
    {
        $items = DataPolsus::query()
            ->with(['pegawai.penempatanAktif.unitKerja', 'pegawai.penempatanAktif.jabatan'])
            ->get();

        $rows = $items->values()->map(fn ($item, $i) => [
            $i + 1,
            $item->pegawai?->nama_pegawai ?? '-',
            $item->pegawai?->nip ?? '-',
            $item->pegawai?->penempatanAktif?->jabatan?->nama_jabatan ?? '-',
            $item->pegawai?->penempatanAktif?->unitKerja?->nama_unit ?? '-',
            $item->no_kta,
        ])->all();

        return [
            'type' => 'polsus',
            'title' => $title,
            'sheet' => 'Data Polsus',
            'headers' => ['No', 'Nama', 'NIP', 'Jabatan', 'Penempatan', 'No. KTA'],
            'rows' => $rows,
        ];
    }

    private function buildPpnsDataset(string $title): array
    {
        $items = DataPpns::query()
            ->with(['pegawai.penempatanAktif.jabatan'])
            ->get();

        $rows = $items->values()->map(fn ($item, $i) => [
            $i + 1,
            $item->pegawai?->nama_pegawai ?? '-',
            $item->pegawai?->nip ?? '-',
            trim(($item->pegawai?->pangkat ?? '').' / '.($item->pegawai?->golongan ?? ''), ' /'),
            $item->pegawai?->penempatanAktif?->jabatan?->nama_jabatan ?? '-',
            $item->instansi ?? '-',
            $item->nomor_skep_ppns ?? '-',
            $item->tanggal_sk?->format('d/m/Y') ?? '-',
            $item->wilayah_kerja ?? '-',
            $item->nomor_kta_ppns ?? '-',
            $item->masa_berlaku_kta?->format('d/m/Y') ?? '-',
        ])->all();

        return [
            'type' => 'ppns',
            'title' => $title,
            'sheet' => 'Data PPNS',
            'headers' => ['No', 'Nama', 'NIP', 'Pangkat/Gol', 'Jabatan', 'Instansi', 'No. S-KEP PPNS', 'Tgl SK', 'Wilayah Kerja', 'No. KTA PPNS', 'Masa Berlaku KTA'],
            'rows' => $rows,
        ];
    }

    private function buildBezettingDataset(string $title, bool $onlyGap): array
    {
        $items = $this->bezettingService->getBezettingPerPetaJabatan();
        if ($onlyGap) {
            $items = $items->filter(fn ($r) => $r->selisih !== 0)->values();
        }

        $rows = $items->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->nama_organisasi,
            $r->kedudukan_peta ?? '-',
            $r->nama_jabatan,
            $r->kebutuhan,
            $r->bezetting_pns,
            $r->bezetting_pppk,
            $r->total_bezetting,
            $r->indikator,
            $r->jenis_jabatan ?? '-',
            $r->eselon ?? '-',
            $r->jenjang ?? '-',
        ])->all();

        $totalKeb = $items->sum('kebutuhan');
        $totalPns = $items->sum('bezetting_pns');
        $totalPppk = $items->sum('bezetting_pppk');
        $totalBez = $items->sum('total_bezetting');
        $totalSel = $totalBez - $totalKeb;

        $rows[] = [
            '', '', '', 'TOTAL KESELURUHAN',
            $totalKeb, $totalPns, $totalPppk, $totalBez,
            $totalSel > 0 ? '+'.$totalSel : (string) $totalSel,
            '', '', '',
        ];

        return [
            'type' => $onlyGap ? 'gap_bezetting' : 'bezetting',
            'title' => $title,
            'sheet' => $onlyGap ? 'Selisih Bezetting' : 'Bezetting',
            'headers' => ['No', 'Unit Organisasi', 'Kedudukan Peta', 'Nama Jabatan', 'Kebutuhan', 'Bezetting PNS', 'Bezetting PPPK', 'Total Bezetting', '+/-', 'Jenis Jabatan', 'Eselon', 'Jenjang'],
            'rows' => $rows,
        ];
    }
}
