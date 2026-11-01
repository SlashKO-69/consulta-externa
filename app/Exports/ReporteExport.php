<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ReporteExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithEvents
{
    public function __construct(
        private array $columnas,
        private array $filas,
        private string $titulo
    ) {
    }

    public function array(): array
    {
        return $this->filas;
    }

    public function headings(): array
    {
        return $this->columnas;
    }

    public function title(): string
    {
        // Excel limita el nombre de la hoja a 31 caracteres
        return mb_substr($this->titulo, 0, 31);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja       = $event->sheet->getDelegate();
                $ultimaCol  = $hoja->getHighestColumn();
                $ultimaFila = $hoja->getHighestRow();

                // Filas alternadas (se pinta antes de los bordes y del total)
                for ($r = 3; $r <= $ultimaFila; $r += 2) {
                    $hoja->getStyle("A{$r}:{$ultimaCol}{$r}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F2F2F2');
                }

                // Fila TOTAL (si el reporte la tiene): primera columna = "TOTAL"
                foreach ($this->filas as $i => $fila) {
                    if (($fila[0] ?? '') === 'TOTAL') {
                        $r = $i + 2; // la fila 1 es el encabezado
                        $hoja->getStyle("A{$r}:{$ultimaCol}{$r}")->applyFromArray([
                            'font' => ['bold' => true],
                            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DDEBF7']],
                        ]);
                    }
                }

                // Bordes finos en todas las celdas, contenido centrado en vertical
                $hoja->getStyle("A1:{$ultimaCol}{$ultimaFila}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => 'BFBFBF'],
                        ],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Encabezado: letra blanca en negrita sobre fondo azul
                $hoja->getStyle("A1:{$ultimaCol}1")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                ]);
                $hoja->getRowDimension(1)->setRowHeight(24);

                // Primera fila fija al bajar y filtros en el encabezado
                $hoja->freezePane('A2');
                $hoja->setAutoFilter("A1:{$ultimaCol}1");
            },
        ];
    }
}