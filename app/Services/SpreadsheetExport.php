<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpreadsheetExport
{
    public function download(string $name, string $title, array $columns, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($title, $columns, $rows) {
            $workbook = new Spreadsheet;
            $sheet = $workbook->getActiveSheet();
            $sheet->setCellValue('A1', 'Al Namariq Group | Namariq SupplyDesk');
            $sheet->setCellValue('A4', $title);
            $drawing = new Drawing;
            $drawing->setPath(public_path('branding/logo.png'))->setHeight(32)->setCoordinates('F1')->setWorksheet($sheet);
            $sheet->fromArray($columns, null, 'A5');
            $sheet->getStyle('A5:'.$sheet->getHighestColumn().'5')->getFont()->setBold(true);
            $sheet->freezePane('A6');
            foreach ($rows as $index => $row) {
                foreach ($row as $column => $value) {
                    $sheet->setCellValueExplicit([$column + 1, $index + 6], $value, is_numeric($value) && ! is_string($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }
            (new Xlsx($workbook))->save('php://output');
        }, "$name.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
