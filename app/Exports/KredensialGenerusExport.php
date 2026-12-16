<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class KredensialGenerusExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings
{
    private array $credentials;

    public function __construct(array $credentials)
    {
        $this->credentials = array_values($credentials);
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->credentials as $index => $credential) {
            $rows[] = [
                $index + 1,
                (string) ($credential['nama_generus'] ?? ''),
                (string) ($credential['username'] ?? ''),
                (string) ($credential['password'] ?? ''),
            ];
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['No', 'Nama Generus', 'Username', 'Password'];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
