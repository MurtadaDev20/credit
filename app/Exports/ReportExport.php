<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class ReportExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithHeadings, WithTitle
{
    public function __construct(
        protected Collection $rows,
        protected array $headings,
        protected string $title
    ) {}

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return $this->title;
    }

    /** Text stays text: phone numbers keep their zero and a name starting with "=" never runs as a formula. */
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate()->setRightToLeft(true);

                // Shown as 50,000 but still a number that Excel can add up. Text columns are left out: a phone would lose its zero.
                foreach (array_values($this->rows->first() ?? []) as $index => $value) {
                    if (is_int($value)) {
                        $column = Coordinate::stringFromColumnIndex($index + 1);
                        $sheet->getStyle("{$column}2:{$column}{$sheet->getHighestRow()}")->getNumberFormat()->setFormatCode('#,##0');
                    }
                }
            },
        ];
    }
}
