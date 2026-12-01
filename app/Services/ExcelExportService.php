<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    public function exportArray(
        string $filename,
        string $sheetTitle,
        string $reportTitle,
        array $headers,
        array $rows
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

        $colCount = max(1, count($headers));
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', $reportTitle);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue('A2', 'Dicetak pada: '.now()->format('d/m/Y H:i').' WIB — E-Bezetting PSDKP Cilacap');
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9);

        $headerRow = 4;
        foreach ($headers as $idx => $header) {
            $cell = Coordinate::stringFromColumnIndex($idx + 1).$headerRow;
            $sheet->setCellValue($cell, $header);
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F2C59']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $rowNum = $headerRow + 1;
        foreach ($rows as $row) {
            foreach (array_values($row) as $idx => $value) {
                $cell = Coordinate::stringFromColumnIndex($idx + 1).$rowNum;
                if (is_string($value) && preg_match('/^0\d+$/', $value)) {
                    $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
                } elseif (is_string($value) && strlen($value) >= 12 && ctype_digit($value)) {
                    $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($cell, $value);
                }
            }
            $rowNum++;
        }

        for ($col = 1; $col <= $colCount; $col++) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
