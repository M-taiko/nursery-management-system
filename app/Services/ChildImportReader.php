<?php

namespace App\Services;

use App\Exceptions\ChildImportException;
use App\Support\ChildImportColumns;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Turns an uploaded workbook into plain rows keyed by field name, in the sheet's own
 * row numbers so an error can name the row the user sees in Excel.
 */
final class ChildImportReader
{
    /**
     * @return array<int, array<string, string|null>> sheet row number => field => value
     */
    public function read(string $path): array
    {
        $spreadsheet = $this->load($path);

        try {
            $sheet = $spreadsheet->getSheet(0);
            $fieldsByColumn = $this->mapHeaders($sheet);
            $rows = $this->readRows($sheet, $fieldsByColumn);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        if ($rows === []) {
            throw ChildImportException::empty();
        }

        if (count($rows) > ChildImportColumns::MAX_ROWS) {
            throw ChildImportException::tooLong(ChildImportColumns::MAX_ROWS);
        }

        return $rows;
    }

    private function load(string $path): Spreadsheet
    {
        try {
            // Styles stay in: a cell is recognised as a date by its number format, not by its value.
            return IOFactory::load($path);
        } catch (ChildImportException $exception) {
            throw $exception;
        } catch (\Throwable) {
            throw ChildImportException::unreadable();
        }
    }

    /** @return array<int, string> column index => field */
    private function mapHeaders(Worksheet $sheet): array
    {
        $fieldsByHeader = [];
        $missing = [];

        foreach (ChildImportColumns::COLUMNS as $field => $column) {
            $fieldsByHeader[$this->normaliseHeader($column[0])] = $field;
        }

        $fieldsByColumn = [];

        for ($index = 1; $index <= Coordinate::columnIndexFromString($sheet->getHighestColumn()); $index++) {
            $header = $this->text($sheet->getCell([$index, 1]));

            if ($header === null) {
                continue;
            }

            $field = $fieldsByHeader[$this->normaliseHeader($header)] ?? null;

            if ($field !== null) {
                $fieldsByColumn[$index] = $field;
            }
        }

        foreach (ChildImportColumns::REQUIRED as $field) {
            if (! in_array($field, $fieldsByColumn, true)) {
                $missing[] = ChildImportColumns::header($field);
            }
        }

        if ($missing !== []) {
            throw ChildImportException::missingHeaders($missing);
        }

        return $fieldsByColumn;
    }

    /**
     * @param  array<int, string>  $fieldsByColumn
     * @return array<int, array<string, string|null>>
     */
    private function readRows(Worksheet $sheet, array $fieldsByColumn): array
    {
        $rows = [];

        for ($rowNumber = 2; $rowNumber <= $sheet->getHighestDataRow(); $rowNumber++) {
            $row = [];

            foreach ($fieldsByColumn as $index => $field) {
                $row[$field] = $this->value($sheet->getCell([$index, $rowNumber]));
            }

            // Formatting alone (a colour, a border) can extend the used range far past the data.
            if (array_filter($row, fn ($value) => $value !== null) !== []) {
                $rows[$rowNumber] = $row;
            }
        }

        return $rows;
    }

    /** A date cell becomes Y-m-d; a number typed without decimals (a phone, an ID) loses its ".0". */
    private function value(Cell $cell): ?string
    {
        $raw = $cell->getValue();

        if ($raw instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            $raw = $raw->getPlainText();
        }

        if (is_string($raw) && str_starts_with($raw, '=')) {
            $raw = $cell->getCalculatedValue();
        }

        if ($raw === null || $raw === '' || $raw === false) {
            return null;
        }

        if (Date::isDateTime($cell) && is_numeric($raw)) {
            return Date::excelToDateTimeObject((float) $raw)->format('Y-m-d');
        }

        if (is_float($raw) && floor($raw) === $raw && abs($raw) < PHP_INT_MAX) {
            return (string) (int) $raw;
        }

        return trim((string) $raw);
    }

    private function text(Cell $cell): ?string
    {
        $value = $this->value($cell);

        return $value === null || $value === '' ? null : $value;
    }

    /** The required columns are marked " *" in the header; matching must ignore that mark and extra spaces. */
    private function normaliseHeader(string $header): string
    {
        return trim(preg_replace('/\s*\*+\s*$/u', '', $header) ?? $header);
    }
}
