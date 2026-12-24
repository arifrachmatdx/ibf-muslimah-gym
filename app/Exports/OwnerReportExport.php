<?php

namespace App\Exports;

use Closure;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class OwnerReportExport implements FromArray, ShouldAutoSize, WithEvents, WithStyles, WithTitle
{
    protected Closure $mapper;

    public function __construct(
        protected Collection $rows,
        protected array $headings,
        callable $mapper,
        protected string $reportTitle = 'Laporan IBF',
        protected string $reportSubtitle = '',
    ) {
        $this->mapper = Closure::fromCallable($mapper);
    }

    public function array(): array
    {
        $data = [
            [$this->reportTitle],
            [$this->reportSubtitle !== '' ? $this->reportSubtitle : 'IBF Muslimah · Export '.now()->translatedFormat('d M Y H:i')],
            [],
            $this->headings,
        ];

        foreach ($this->rows as $row) {
            $mapped = ($this->mapper)($row);
            $data[] = array_values(is_array($mapped) ? $mapped : (array) $mapped);
        }

        return $data;
    }

    public function title(): string
    {
        return mb_substr($this->reportTitle, 0, 31);
    }

    public function styles(Worksheet $sheet): array
    {
        $columnCount = max(count($this->headings), 1);
        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnCount);
        $headerRow = 4;
        $lastDataRow = 4 + $this->rows->count();

        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '1A1A1A']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ],
            2 => [
                'font' => ['size' => 10, 'color' => ['rgb' => '6B7280'], 'italic' => true],
            ],
            $headerRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => '1A1A1A']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F7EFD2'],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $columnCount = max(count($this->headings), 1);
                $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnCount);
                $lastDataRow = 4 + max($this->rows->count(), 0);
                $range = "A4:{$lastColumn}{$lastDataRow}";

                $event->sheet->getDelegate()->getRowDimension(1)->setRowHeight(24);
                $event->sheet->getDelegate()->getRowDimension(4)->setRowHeight(22);

                $event->sheet->getDelegate()->getStyle($range)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'E8E0C8'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);

                // Soft zebra rows
                for ($row = 5; $row <= $lastDataRow; $row++) {
                    if ($row % 2 === 1) {
                        $event->sheet->getDelegate()->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'FFFDF8'],
                            ],
                        ]);
                    }
                }
            },
        ];
    }
}
