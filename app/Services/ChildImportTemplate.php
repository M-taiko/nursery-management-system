<?php

namespace App\Services;

use App\Support\ChildImportColumns;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Builds the empty children import sheet: Arabic headers, dropdowns and a guide, no data rows. */
final class ChildImportTemplate
{
    private const GUIDE_HEADERS = ['العمود', 'إلزامي', 'القيم المقبولة'];

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(ChildImportColumns::SHEET);
        $sheet->setRightToLeft(true);

        $this->writeHeaders($sheet);
        $this->prepareDataRows($sheet);
        $this->writeGuide($spreadsheet);

        return $spreadsheet;
    }

    private function writeHeaders(Worksheet $sheet): void
    {
        $fields = array_keys(ChildImportColumns::COLUMNS);

        foreach ($fields as $index => $field) {
            $required = in_array($field, ChildImportColumns::REQUIRED, true) ? ' *' : '';

            $sheet->setCellValue([$index + 1, 1], ChildImportColumns::header($field) . $required);
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setWidth($this->width($field));
        }

        $headerRow = 'A1:' . Coordinate::stringFromColumnIndex(count($fields)) . '1';

        $sheet->getStyle($headerRow)->getFont()->setBold(true);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($headerRow);
    }

    /** Dropdowns and date formats reach down to the last row a sheet may hold, so a filled row behaves like its neighbour. */
    private function prepareDataRows(Worksheet $sheet): void
    {
        $lastRow = ChildImportColumns::MAX_ROWS + 1;

        foreach (array_keys(ChildImportColumns::COLUMNS) as $index => $field) {
            $range = Coordinate::stringFromColumnIndex($index + 1) . '2:' . Coordinate::stringFromColumnIndex($index + 1) . $lastRow;

            if (in_array($field, ChildImportColumns::DATE_FIELDS, true)) {
                $sheet->getStyle($range)->getNumberFormat()->setFormatCode('yyyy-mm-dd');
            }

            // Excel hides the arrow when showDropDown is true; the default (false) is the one that shows it.
            if (($options = ChildImportColumns::COLUMNS[$field][2]) !== null) {
                $sheet->setDataValidation($range,
                    (new DataValidation())
                        ->setType(DataValidation::TYPE_LIST)
                        ->setFormula1('"' . implode(',', $options) . '"')
                        ->setAllowBlank(true)
                        ->setErrorStyle(DataValidation::STYLE_STOP)
                        ->setErrorTitle('قيمة غير مقبولة')
                        ->setError('اختر قيمة من القائمة'),
                );
            }
        }
    }

    private function writeGuide(Spreadsheet $spreadsheet): void
    {
        $guide = new Worksheet($spreadsheet, ChildImportColumns::GUIDE_SHEET);
        $spreadsheet->addSheet($guide);
        $guide->setRightToLeft(true);

        $guide->fromArray(self::GUIDE_HEADERS, null, 'A1');

        $fields = array_keys(ChildImportColumns::COLUMNS);

        foreach (array_values(ChildImportColumns::COLUMNS) as $index => [, $accepted]) {
            $field = $fields[$index];
            $row = $index + 2;

            $guide->setCellValue([1, $row], ChildImportColumns::header($field));
            $guide->setCellValue([2, $row], in_array($field, ChildImportColumns::REQUIRED, true) ? 'نعم' : 'لا');
            $guide->setCellValue([3, $row], $accepted);
        }

        $guide->getStyle('A1:C' . (count(ChildImportColumns::COLUMNS) + 1))->getAlignment()->setWrapText(true)->setVertical('top');
        $guide->getStyle('A1:C1')->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setWidth(30);
        $guide->getColumnDimension('B')->setWidth(10);
        $guide->getColumnDimension('C')->setWidth(90);
        $guide->freezePane('A2');
    }

    private function width(string $field): float
    {
        return in_array($field, ['medical_notes', 'allergies', 'parent_password'], true) ? 30 : 22;
    }
}
