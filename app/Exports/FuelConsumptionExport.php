<?php

namespace App\Exports;

use App\Services\AdvancedReportsService;
use App\Services\ExcelExportService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class FuelConsumptionExport implements FromCollection, WithEvents, ShouldAutoSize
{
    private AdvancedReportsService $reportsService;
    private ExcelExportService $excelService;
    private array $filters;
    private string $companyAccountId;
    private Carbon $startDate;
    private Carbon $endDate;
    private array $reportData;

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
        // Return empty collection since we'll build everything in AfterSheet event
        return collect([]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $this->buildFuelConsumptionReport($event->sheet->getDelegate());
            },
        ];
    }

    private function buildFuelConsumptionReport(Worksheet $sheet)
    {
        // Get data from service - single call
        $vehicleId = $this->filters['vehicle_id'] ?? null;
        $this->reportData = $this->reportsService->getFuelConsumptionReport(
            $this->companyAccountId, 
            $this->startDate, 
            $this->endDate, 
            $vehicleId
        );

        $currentRow = 1;

        // 1. Report Header
        $currentRow = $this->addReportHeader($sheet, $currentRow);

        // 2. Summary Statistics
        $currentRow = $this->addSummarySection($sheet, $currentRow);

        // 3. Consumption by Period
        $currentRow = $this->addConsumptionByPeriodSection($sheet, $currentRow);

        // 4. Detailed Vehicle Consumption
        $currentRow = $this->addVehicleConsumptionSection($sheet, $currentRow);

        // 5. Fuel Alerts
        if (!empty($this->reportData['fuel_alerts'])) {
            $currentRow = $this->addFuelAlertsSection($sheet, $currentRow);
        }

        // 6. Optimization Recommendations
        $currentRow = $this->addOptimizationSection($sheet, $currentRow);

        // Apply professional styling
        $this->applyGlobalStyling($sheet, $currentRow - 1);
    }

    private function addReportHeader(Worksheet $sheet, int $currentRow): int
    {
        // Main title
        $sheet->setCellValue("A{$currentRow}", 'RAPPORT DE CONSOMMATION DE CARBURANT');
        $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
        $sheet->getRowDimension($currentRow)->setRowHeight(30);
        $currentRow += 2;

        // Date range and generation info
        $dateRange = $this->startDate->format('d/m/Y') . ' au ' . $this->endDate->format('d/m/Y');
        $sheet->setCellValue("A{$currentRow}", "Période: {$dateRange}");
        $currentRow++;
        
        $sheet->setCellValue("A{$currentRow}", 'Généré le: ' . Carbon::now()->format('d/m/Y à H:i'));
        $currentRow += 3;

        return $currentRow;
    }

    private function addSummarySection(Worksheet $sheet, int $currentRow): int
    {
        // Section title
        $sheet->setCellValue("A{$currentRow}", '📊 RÉSUMÉ GÉNÉRAL');
        $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
        $sheet->getStyle("A{$currentRow}")->applyFromArray($this->sectionTitleStyle());
        $currentRow += 1;

        // Summary data in table format
        $sheet->fromArray([
            ['Métrique', 'Valeur'],
        ], null, "A{$currentRow}");
        $sheet->getStyle("A{$currentRow}:B{$currentRow}")->applyFromArray($this->tableHeaderStyle());
        $summaryHeaderRow = $currentRow;
        $currentRow += 1;
        
        $summaryStart = $currentRow;
        $summaryData = [
            ['Consommation totale (L)', $this->excelService->formatNumber($this->reportData['total_consumption'], 2)],
            ['Coût total carburant', $this->excelService->formatCurrency($this->reportData['total_fuel_cost'])],
            ['Distance totale (km)', $this->excelService->formatNumber($this->reportData['total_distance'], 2)],
            ['Consommation moyenne (L/100km)', $this->excelService->formatNumber($this->reportData['average_consumption'], 2)],
            ['Nombre de véhicules', count($this->reportData['vehicles'])],
            ['Économies potentielles', $this->excelService->formatCurrency($this->reportData['potential_savings'] ?? 0)]
        ];

        foreach ($summaryData as $item) {
            $sheet->fromArray([$item], null, "A{$currentRow}");
            $currentRow++;
        }
        
        // Apply table styling
        $this->applyTableStyle($sheet, "A{$summaryStart}:B" . ($currentRow - 1));
        $sheet->getStyle("A{$summaryHeaderRow}:B" . ($currentRow - 1))->applyFromArray([
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
        ]);
        
        $currentRow += 2;
        return $currentRow;
    }

    private function addConsumptionByPeriodSection(Worksheet $sheet, int $currentRow): int
    {
        if (empty($this->reportData['consumption_by_period'])) {
            return $currentRow;
        }

        // Section title
        $sheet->setCellValue("A{$currentRow}", '📈 ÉVOLUTION PAR PÉRIODE');
        $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
        $sheet->getStyle("A{$currentRow}")->applyFromArray($this->sectionTitleStyle());
        $currentRow += 1;

        // Headers
        $sheet->fromArray([
            ['Période', 'Consommation (L)', 'Coût (FCFA)', 'Distance (km)', 'Moy. L/100km', 'Évolution (%)']
        ], null, "A{$currentRow}");
        $sheet->getStyle("A{$currentRow}:F{$currentRow}")->applyFromArray($this->tableHeaderStyle());
        $periodHeaderRow = $currentRow;
        $currentRow += 1;
        
        $periodStart = $currentRow;
        // Data
        foreach ($this->reportData['consumption_by_period'] as $period) {
            $sheet->fromArray([[
                $period['period'] ?? 'N/A',
                $this->excelService->formatNumber($period['consumption'] ?? 0, 1),
                $this->excelService->formatCurrency($period['cost'] ?? 0),
                $this->excelService->formatNumber($period['distance'] ?? 0, 0),
                $this->excelService->formatNumber($period['avg_consumption'] ?? 0, 1),
                $this->excelService->formatNumber($period['evolution'] ?? 0, 1)
            ]], null, "A{$currentRow}");
            $currentRow++;
        }

        // Apply table styling
        if ($currentRow > $periodStart) {
            $this->applyTableStyle($sheet, "A{$periodStart}:F" . ($currentRow - 1));
            $sheet->getStyle("A{$periodHeaderRow}:F" . ($currentRow - 1))->applyFromArray([
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
            ]);
        }

        $currentRow += 2;
        return $currentRow;
    }

    private function addVehicleConsumptionSection(Worksheet $sheet, int $currentRow): int
    {
        // Section title
        $sheet->setCellValue("A{$currentRow}", '🚗 CONSOMMATION PAR VÉHICULE');
        $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
        $sheet->getStyle("A{$currentRow}")->applyFromArray($this->sectionTitleStyle());
        $currentRow += 1;

        // Headers
        $sheet->fromArray([
            ['Véhicule', 'Marque/Modèle', 'Distance (km)', 'Carburant (L)', 'Coût (FCFA)', 'L/100km', 'Performance']
        ], null, "A{$currentRow}");
        $sheet->getStyle("A{$currentRow}:G{$currentRow}")->applyFromArray($this->tableHeaderStyle());
        $vehicleHeaderRow = $currentRow;
        $currentRow += 1;
        
        $vehicleStart = $currentRow;
        // Data
        foreach ($this->reportData['vehicles'] as $vehicleData) {
            $vehicle = $vehicleData['vehicle'];
            $plate = $vehicle->plate_number ?? $vehicle->temporary_plate_number ?? 'N/A';
            $brand = ($vehicle->brand ?? 'N/A') . ' ' . ($vehicle->model ?? '');
            
            // Performance rating
            $consumption = $vehicleData['consumption_per_100km'];
            if ($consumption <= 8) {
                $performance = 'Excellente';
            } elseif ($consumption <= 10) {
                $performance = 'Correcte';
            } else {
                $performance = 'À améliorer';
            }

            $sheet->fromArray([[
                $plate,
                trim($brand),
                $this->excelService->formatNumber($vehicleData['distance'], 0),
                $this->excelService->formatNumber($vehicleData['fuel_liters'], 1),
                $this->excelService->formatCurrency($vehicleData['fuel_cost']),
                $this->excelService->formatNumber($consumption, 1),
                $performance
            ]], null, "A{$currentRow}");
            $currentRow++;
        }

        // Apply table styling
        if ($currentRow > $vehicleStart) {
            $this->applyTableStyle($sheet, "A{$vehicleStart}:G" . ($currentRow - 1));
            $sheet->getStyle("A{$vehicleHeaderRow}:G" . ($currentRow - 1))->applyFromArray([
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
            ]);
        }

        $currentRow += 2;
        return $currentRow;
    }

    private function addFuelAlertsSection(Worksheet $sheet, int $currentRow): int
    {
        // Section title
        $sheet->setCellValue("A{$currentRow}", '⚠️ ALERTES CONSOMMATION');
        $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
        $sheet->getStyle("A{$currentRow}")->applyFromArray($this->sectionTitleStyle());
        $currentRow += 1;

        // Headers
        $sheet->fromArray([
            ['Type', 'Véhicule', 'Message', 'Niveau']
        ], null, "A{$currentRow}");
        $sheet->getStyle("A{$currentRow}:D{$currentRow}")->applyFromArray($this->tableHeaderStyle());
        $alertHeaderRow = $currentRow;
        $currentRow += 1;
        
        $alertStart = $currentRow;
        // Data
        foreach ($this->reportData['fuel_alerts'] as $alert) {
            $vehiclePlate = 'N/A';
            if (isset($alert['vehicle'])) {
                $vehiclePlate = $alert['vehicle']->plate_number ?? 
                               $alert['vehicle']->temporary_plate_number ?? 'N/A';
            }

            $alertType = match($alert['type'] ?? 'info') {
                'high_consumption' => 'Consommation élevée',
                'cost_spike' => 'Pic de coût',
                default => 'Information'
            };

            $level = match($alert['type'] ?? 'info') {
                'high_consumption' => 'Critique',
                'cost_spike' => 'Important',
                default => 'Info'
            };

            $sheet->fromArray([[
                $alertType,
                $vehiclePlate,
                $alert['message'] ?? 'N/A',
                $level
            ]], null, "A{$currentRow}");
            $currentRow++;
        }

        // Apply table styling
        if ($currentRow > $alertStart) {
            $this->applyTableStyle($sheet, "A{$alertStart}:D" . ($currentRow - 1));
            $sheet->getStyle("A{$alertHeaderRow}:D" . ($currentRow - 1))->applyFromArray([
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
            ]);
        }

        $currentRow += 2;
        return $currentRow;
    }

    private function addOptimizationSection(Worksheet $sheet, int $currentRow): int
    {
        // Section title
        $sheet->setCellValue("A{$currentRow}", '💡 RECOMMANDATIONS D\'OPTIMISATION');
        $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
        $sheet->getStyle("A{$currentRow}")->applyFromArray($this->sectionTitleStyle());
        $currentRow += 1;

        $recommendations = [];
        
        if ($this->reportData['average_consumption'] > 10) {
            $recommendations[] = [
                'Priorité' => 'Élevée',
                'Recommandation' => 'La consommation moyenne de la flotte dépasse les 10L/100km',
                'Action' => 'Formation des conducteurs à l\'éco-conduite recommandée'
            ];
        }

        $recommendations[] = [
            'Priorité' => 'Moyenne',
            'Recommandation' => 'Planifier l\'entretien préventif des véhicules',
            'Action' => 'Vérifier filtres à air, pression des pneus, huile moteur'
        ];

        if ($this->reportData['potential_savings'] > 100000) {
            $savingsFormatted = $this->excelService->formatCurrency($this->reportData['potential_savings']);
            $recommendations[] = [
                'Priorité' => 'Élevée',
                'Recommandation' => "Potentiel d'économies identifié: {$savingsFormatted}",
                'Action' => 'Analyser et optimiser les routes les plus consommatrices'
            ];
        }

        if (!empty($recommendations)) {
            // Headers
            $sheet->fromArray([
                ['Priorité', 'Recommandation', 'Action suggérée']
            ], null, "A{$currentRow}");
            $sheet->getStyle("A{$currentRow}:C{$currentRow}")->applyFromArray($this->tableHeaderStyle());
            $recHeaderRow = $currentRow;
            $currentRow += 1;
            
            $recStart = $currentRow;
            // Data
            foreach ($recommendations as $rec) {
                $sheet->fromArray([[
                    $rec['Priorité'],
                    $rec['Recommandation'],
                    $rec['Action']
                ]], null, "A{$currentRow}");
                $currentRow++;
            }

            // Apply table styling
            if ($currentRow > $recStart) {
                $this->applyTableStyle($sheet, "A{$recStart}:C" . ($currentRow - 1));
                $sheet->getStyle("A{$recHeaderRow}:C" . ($currentRow - 1))->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                ]);
            }
        }

        $currentRow += 2;
        return $currentRow;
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
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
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
            ],
        ]);

        // Alternating row colors
        [$start, $end] = explode(':', $range);
        $startRow = (int) preg_replace('/[^0-9]/', '', $start);
        $endRow = (int) preg_replace('/[^0-9]/', '', $end);
        for ($r = $startRow; $r <= $endRow; $r++) {
            if ((($r - $startRow) % 2) === 1) {
                $sheet->getStyle("A{$r}:" . preg_replace('/[0-9]/', '', $end) . $r)
                    ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('F8FAFF');
            }
        }
    }

    private function applyGlobalStyling(Worksheet $sheet, int $lastRow): void
    {
        // Auto-size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Apply title styling
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 16,
                'color' => ['rgb' => '1F4E79']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'E8F4FD']
            ]
        ]);
        
        // Set row height for title
        $sheet->getRowDimension(1)->setRowHeight(30);
    }
}
