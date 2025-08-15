<?php

namespace App\Exports;

use App\Services\AdvancedReportsService;
use App\Services\ExcelExportService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MaintenanceExport implements FromCollection, WithEvents, ShouldAutoSize
{
    private AdvancedReportsService $reportsService;
    private ExcelExportService $excelService;
    private array $filters;
    private string $companyAccountId;
    private Carbon $startDate;
    private Carbon $endDate;

    public function __construct(AdvancedReportsService $reportsService, string $companyAccountId, Carbon $startDate, Carbon $endDate, array $filters = [])
    {
        $this->reportsService = $reportsService;
        $this->excelService = new ExcelExportService();
        $this->filters = $filters;
        $this->companyAccountId = $companyAccountId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection()
    {
        // We build the entire sheet in AfterSheet; return an empty collection here
        return new Collection();
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Set some basic column widths for better readability
                $sheet->getColumnDimension('A')->setWidth(15);
                $sheet->getColumnDimension('B')->setWidth(20);
                $sheet->getColumnDimension('C')->setWidth(25);
                $sheet->getColumnDimension('D')->setWidth(20);

                $currentRow = 1;

                // Title
                $sheet->setCellValue('A' . $currentRow, 'Rapport de Maintenance');
                $sheet->mergeCells("A{$currentRow}:I{$currentRow}");
                $sheet->getStyle('A' . $currentRow)->applyFromArray([
                    'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '1F4E79']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E7F3FF']],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'C7D2FE']]],
                ]);
                $sheet->getRowDimension($currentRow)->setRowHeight(28);
                $currentRow += 2;

                // Date range + generated at
                $sheet->setCellValue('A' . $currentRow, 'Période: ' . $this->getDateRangeText());
                $sheet->setCellValue('F' . $currentRow, 'Généré le: ' . Carbon::now()->format('d/m/Y à H:i'));
                $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
                $sheet->getStyle('F' . $currentRow)->getFont()->setItalic(true);
                $currentRow += 2;

                // Fetch data - ONLY ONCE
                $data = $this->reportsService->getMaintenanceReport(
                    $this->companyAccountId,
                    $this->startDate,
                    $this->endDate,
                    $this->filters['vehicle_id'] ?? null
                );

                // Section: Résumé des maintenances (summary metrics)
                $sheet->setCellValue('A' . $currentRow, 'Résumé des maintenances');
                $sheet->mergeCells("A{$currentRow}:D{$currentRow}");
                $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                $currentRow += 1;
                
                $summaryMetrics = [
                    ['Coût total de maintenance', $this->excelService->formatCurrency($data['total_cost'])],
                    ['Temps d\'immobilisation total', $data['total_downtime_hours'] . ' heures'],
                    ['Nombre total d\'interventions', $data['total_interventions']],
                    ['Coût moyen par intervention', $this->excelService->formatCurrency($data['average_cost_per_intervention'])],
                ];
                
                $summaryStart = $currentRow;
                foreach ($summaryMetrics as $metric) {
                    $sheet->setCellValue('A' . $currentRow, $metric[0]);
                    $sheet->setCellValue('C' . $currentRow, $metric[1]);
                    $currentRow++;
                }
                $this->applyTableStyle($sheet, "A{$summaryStart}:C" . ($currentRow - 1));
                $currentRow += 1;

                // Section: Top interventions
                if ($data['top_interventions']->isNotEmpty()) {
                    $sheet->setCellValue('A' . $currentRow, 'Top interventions');
                    $sheet->mergeCells("A{$currentRow}:C{$currentRow}");
                    $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                    $currentRow += 1;
                    
                    // Headers
                    $sheet->setCellValue('A' . $currentRow, 'Type d\'intervention');
                    $sheet->setCellValue('B' . $currentRow, 'Nombre');
                    $sheet->getStyle("A{$currentRow}:B{$currentRow}")->applyFromArray($this->tableHeaderStyle());
                    $currentRow += 1;
                    
                    $topStart = $currentRow;
                    foreach ($data['top_interventions'] as $type => $count) {
                        $sheet->setCellValue('A' . $currentRow, $type ?: 'Non spécifié');
                        $sheet->setCellValue('B' . $currentRow, $count);
                        $currentRow++;
                    }
                    if ($currentRow > $topStart) {
                        $this->applyTableStyle($sheet, "A{$topStart}:B" . ($currentRow - 1));
                    }
                    $currentRow += 1;
                }

                // Section: Véhicules nécessitant une attention
                if ($data['vehicles_needing_attention']->isNotEmpty()) {
                    $sheet->setCellValue('A' . $currentRow, 'Véhicules nécessitant une attention');
                    $sheet->mergeCells("A{$currentRow}:B{$currentRow}");
                    $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                    $currentRow += 1;
                    
                    $sheet->setCellValue('A' . $currentRow, 'Véhicule');
                    $sheet->setCellValue('B' . $currentRow, 'Raison');
                    $sheet->getStyle("A{$currentRow}:B{$currentRow}")->applyFromArray($this->tableHeaderStyle());
                    $currentRow += 1;
                    
                    $attentionStart = $currentRow;
                    foreach ($data['vehicles_needing_attention'] as $vehicle) {
                        $sheet->setCellValue('A' . $currentRow, $vehicle->plate_number ?? ($vehicle->brand . ' ' . $vehicle->model));
                        $sheet->setCellValue('B' . $currentRow, 'Maintenance programmée');
                        $currentRow++;
                    }
                    if ($currentRow > $attentionStart) {
                        $this->applyTableStyle($sheet, "A{$attentionStart}:B" . ($currentRow - 1));
                    }
                    $currentRow += 1;
                }

                // Section: Détails des maintenances
                if ($data['maintenance_records']->isNotEmpty()) {
                    $sheet->setCellValue('A' . $currentRow, 'Détails des maintenances');
                    $sheet->mergeCells("A{$currentRow}:N{$currentRow}");
                    $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                    $currentRow += 1;
                    
                    // Headers
                    $detailHeaders = [
                        'Véhicule', 'Responsable', 'Garage', 'Lieu', 'Statut', 'Description',
                        'Date fin probable', 'Coût', 'Durée'
                    ];
                    
                    $sheet->fromArray([$detailHeaders], null, 'A' . $currentRow);
                    $headerRow = $currentRow;
                    $sheet->getStyle("A{$headerRow}:I{$headerRow}")->applyFromArray($this->tableHeaderStyle());
                    $sheet->getRowDimension($headerRow)->setRowHeight(25); // Set header row height
                    
                    // Set explicit column widths for better readability
                    $sheet->getColumnDimension('A')->setWidth(15); // Véhicule
                    $sheet->getColumnDimension('B')->setWidth(20); // Responsable
                    $sheet->getColumnDimension('C')->setWidth(25); // Garage
                    $sheet->getColumnDimension('D')->setWidth(20); // Lieu
                    $sheet->getColumnDimension('E')->setWidth(12); // Statut
                    $sheet->getColumnDimension('F')->setWidth(30); // Description
                    $sheet->getColumnDimension('G')->setWidth(18); // Date fin probable
                    $sheet->getColumnDimension('H')->setWidth(15); // Coût
                    $sheet->getColumnDimension('I')->setWidth(12); // Durée
                    
                    // Enable text wrapping for description column
                    $sheet->getStyle('F:F')->getAlignment()->setWrapText(false);
                    
                    $currentRow += 1;
                    
                    $detailStart = $currentRow;
                    foreach ($data['maintenance_records'] as $maintenance) {
                        $sheet->fromArray([[
                            $maintenance->vehicle->plate_number ?? ($maintenance->vehicle->brand . ' ' . $maintenance->vehicle->model),
                            $maintenance->maintenance_responsable ?? 'Non spécifié',
                            $maintenance->maintenanceGarage->name ?? 'Non spécifié',
                            $maintenance->maintenance_location ?? 'Non spécifié',
                            $this->translateStatus($maintenance->status),
                            $maintenance->description ?? 'Non spécifiée',
                            $maintenance->maintenance_end_date_probable ? Carbon::parse($maintenance->maintenance_end_date_probable)->format('d/m/Y') : 'Non définie',
                            $maintenance->maintenance_cost ? $this->excelService->formatCurrency($maintenance->maintenance_cost) : $this->excelService->formatCurrency(0),
                            $maintenance->duration ? $maintenance->duration . ' heures' : '0 heures',
                        ]], null, 'A' . $currentRow);
                        
                        // Set row height for better readability
                        $sheet->getRowDimension($currentRow)->setRowHeight(20);
                        
                        $currentRow++;
                    }
                    
                    if ($currentRow > $detailStart) {
                        $this->applyTableStyle($sheet, "A{$detailStart}:I" . ($currentRow - 1));
                        // Outline full detail table
                        $sheet->getStyle("A{$headerRow}:I" . ($currentRow - 1))->applyFromArray([
                            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                        ]);
                    }
                } else {
                    $sheet->setCellValue('A' . $currentRow, 'Aucune maintenance trouvée pour la période sélectionnée');
                    $sheet->getStyle('A' . $currentRow)->getFont()->setItalic(true);
                    $currentRow++;
                }
            },
        ];
    }

    private function sectionTitleStyle(): array
    {
        return [
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '1F4E79']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EAF2FB']],
        ];
    }

    private function tableHeaderStyle(): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '4472C4']],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ];
    }

    private function applyTableStyle(Worksheet $sheet, string $range): void
    {
        // Borders for data
        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']],
            ],
        ]);

        // Alternating row colors
        [$start, $end] = explode(':', $range);
        $startRow = (int) preg_replace('/[^0-9]/', '', $start);
        $endRow = (int) preg_replace('/[^0-9]/', '', $end);
        for ($r = $startRow; $r <= $endRow; $r++) {
            if ((($r - $startRow) % 2) === 1) {
                $endCol = preg_replace('/[0-9]/', '', explode(':', $range)[1]);
                $sheet->getStyle("A{$r}:{$endCol}{$r}")
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('F8FAFF');
            }
        }
    }

    private function translateStatus(?string $status): string
    {
        return match($status) {
            'pending' => 'En attente',
            'in_progress' => 'En cours',
            'completed' => 'Terminé',
            'cancelled' => 'Annulé',
            default => $status ?? 'Non défini'
        };
    }

    private function getDateRangeText(): string
    {
        $from = $this->startDate->format('d/m/Y');
        $to = $this->endDate->format('d/m/Y');
        return "Du {$from} au {$to}";
    }
}
