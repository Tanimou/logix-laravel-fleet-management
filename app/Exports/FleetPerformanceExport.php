<?php

namespace App\Exports;

use App\Services\AdvancedReportsService;
use App\Services\ExcelExportService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class FleetPerformanceExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, ShouldAutoSize
{
    private AdvancedReportsService $reportsService;
    private ExcelExportService $excelService;
    private array $filters;
    private int $headerRow;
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
        $this->headerRow = 8; // Will be adjusted based on summary content
    }

    public function collection()
    {
        // We'll return an empty collection since we're handling the data manually in styles()
        return collect([]);
    }

    public function headings(): array
    {
        // We'll handle headings manually in styles()
        return [];
    }

    public function startCell(): string
    {
        return 'A1';
    }

    public function styles(Worksheet $sheet)
    {
        // Get all vehicle details for Excel export (no pagination)
        $vehicleDetails = $this->reportsService->getAllVehiclePerformanceDetails(
            $this->companyAccountId, 
            $this->startDate, 
            $this->endDate
        );
        
        // Also get the main report data for summary
        $data = $this->reportsService->getFleetPerformanceReport(
            $this->companyAccountId, 
            $this->startDate, 
            $this->endDate, 
            ['page' => 1, 'per_page' => 10] // Just for summary data
        );
        
        $currentRow = 1;

        // Main title
        $sheet->setCellValue('A' . $currentRow, 'Rapport de Performance de la Flotte');
        $sheet->mergeCells('A' . $currentRow . ':F' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 18,
                'color' => ['rgb' => '1f2937']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'f8fafc']
            ]
        ]);
        $sheet->getRowDimension($currentRow)->setRowHeight(35);
        $currentRow += 2;

        // Date range and generation info
        $dateRange = $this->getDateRangeText();
        $sheet->setCellValue('A' . $currentRow, 'Période: ' . $dateRange);
        $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true)->setSize(12);
        $currentRow++;
        
        $sheet->setCellValue('A' . $currentRow, 'Généré le: ' . Carbon::now()->format('d/m/Y à H:i'));
        $sheet->getStyle('A' . $currentRow)->getFont()->setItalic(true)->setSize(10);
        $currentRow += 3;

        // Performance détaillée par véhicule table title
        $sheet->setCellValue('A' . $currentRow, 'Performance détaillée par véhicule');
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '374151']
            ]
        ]);
        $currentRow += 2;

        // Table headers - exact match to web interface
        $headers = ['Véhicule', 'Distance (km)', 'Trajets', 'Revenu (FCFA)', 'Temps d\'arrêt (h)', 'Statut'];
        $headerRow = $currentRow;
        
        foreach ($headers as $col => $header) {
            $cellRef = chr(65 + $col) . $headerRow;
            $sheet->setCellValue($cellRef, $header);
        }
        
        // Style headers to match web interface
        $headerRange = 'A' . $headerRow . ':F' . $headerRow;
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '374151']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'f9fafb']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'e5e7eb']
                ]
            ]
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);
        $currentRow++;        // Add vehicle data rows
        $dataStartRow = $currentRow;
        
        foreach ($vehicleDetails as $vehicle) {
            $sheet->setCellValue('A' . $currentRow, $vehicle['vehicle_identifier'] ?? 'N/A');
            $sheet->setCellValue('B' . $currentRow, number_format($vehicle['distance'] ?? 0, 2, ',', ' '));
            $sheet->setCellValue('C' . $currentRow, number_format($vehicle['trips'] ?? 0, 0, ',', ' '));
            $sheet->setCellValue('D' . $currentRow, number_format($vehicle['revenue'] ?? 0, 0, ',', ' '));
            $sheet->setCellValue('E' . $currentRow, number_format($vehicle['downtime'] ?? 0, 2, ',', ' '));
            $sheet->setCellValue('F' . $currentRow, $vehicle['status'] ?? 'Inactif');
            
            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        // Style data rows
        if ($dataEndRow >= $dataStartRow) {
            $dataRange = 'A' . $dataStartRow . ':F' . $dataEndRow;
            $sheet->getStyle($dataRange)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'e5e7eb']
                    ]
                ]
            ]);
            // Outline full table area
            $sheet->getStyle('A' . $headerRow . ':F' . $dataEndRow)->applyFromArray([
                'borders' => [
                    'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'CBD5E1']]
                ]
            ]);

            // Alternate row colors like web interface
            for ($row = $dataStartRow; $row <= $dataEndRow; $row++) {
                if (($row - $dataStartRow) % 2 == 1) {
                    $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray([
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'color' => ['rgb' => 'fafafa']
                        ]
                    ]);
                }
                $sheet->getRowDimension($row)->setRowHeight(25);
            }
        }

    // Add summary totals row (like web interface)
        $currentRow += 1;
        $totalRow = $currentRow;
        $sheet->setCellValue('A' . $totalRow, 'Total (' . count($vehicleDetails) . ' véhicules)');
        
        // Calculate totals
        $totalDistance = array_sum(array_column($vehicleDetails, 'distance'));
        $totalTrips = array_sum(array_column($vehicleDetails, 'trips'));
        $totalRevenue = array_sum(array_column($vehicleDetails, 'revenue'));
        $avgDowntime = count($vehicleDetails) > 0 ? array_sum(array_column($vehicleDetails, 'downtime')) / count($vehicleDetails) : 0;
        $activeCount = count(array_filter($vehicleDetails, fn($v) => $v['is_active'] ?? false));
        
        $sheet->setCellValue('B' . $totalRow, number_format($totalDistance, 0, ',', ' ') . ' km');
        $sheet->setCellValue('C' . $totalRow, number_format($totalTrips, 0, ',', ' '));
        $sheet->setCellValue('D' . $totalRow, number_format($totalRevenue, 0, ',', ' ') . ' FCFA');
        $sheet->setCellValue('E' . $totalRow, number_format($avgDowntime, 2, ',', ' ') . 'h moy.');
        $sheet->setCellValue('F' . $totalRow, $activeCount . ' actifs');
        
        // Style totals row and outline
        $sheet->getStyle('A' . $totalRow . ':F' . $totalRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '1f2937']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'f3f4f6']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => '374151']
                ]
            ]
        ]);
        $sheet->getStyle('A' . ($totalRow - 1) . ':F' . $totalRow)->applyFromArray([
            'borders' => [
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]
            ]
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(30);
        $currentRow += 3;

        // Add summary section
        $this->addSummarySection($sheet, $data, $vehicleDetails, $currentRow);

        // Auto-size columns
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }

    private function addSummarySection($sheet, $data, $vehicleDetails, &$currentRow)
    {
        // Summary title (boxed section)
        $sheet->setCellValue('A' . $currentRow, 'Résumé Général');
        $sheet->mergeCells('A' . $currentRow . ':F' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '374151']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'EEF2FF']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'C7D2FE']]],
        ]);
        $currentRow += 1;

        // Calculate accurate totals from all vehicle details
        $totalVehicles = count($vehicleDetails);
        $activeVehicles = count(array_filter($vehicleDetails, fn($v) => $v['is_active'] ?? false));
        $totalDistance = array_sum(array_column($vehicleDetails, 'distance'));
        $totalTrips = array_sum(array_column($vehicleDetails, 'trips'));
        $totalRevenue = array_sum(array_column($vehicleDetails, 'revenue'));
        $avgDowntime = $totalVehicles > 0 ? array_sum(array_column($vehicleDetails, 'downtime')) / $totalVehicles : 0;
        $avgPerformance = $totalVehicles > 0 ? ($activeVehicles / $totalVehicles) * 100 : 0;
        
        // Count vehicles needing attention (high downtime or low activity)
        $vehiclesNeedingAttention = count(array_filter($vehicleDetails, function($v) {
            return ($v['downtime'] ?? 0) > 10 || (($v['trips'] ?? 0) == 0 && ($v['revenue'] ?? 0) == 0);
        }));
        
        // Key metrics grid
        $metrics = [
            ['Nombre total de véhicules', number_format($totalVehicles, 0, ',', ' ')],
            ['Véhicules actifs', number_format($activeVehicles, 0, ',', ' ')],
            ['Distance totale parcourue', number_format($totalDistance, 0, ',', ' ') . ' km'],
            ['Nombre total de trajets', number_format($totalTrips, 0, ',', ' ')],
            ['Revenu total généré', number_format($totalRevenue, 0, ',', ' ') . ' FCFA'],
            ['Temps d\'arrêt moyen', number_format($avgDowntime, 2, ',', ' ') . ' heures'],
            ['Taux d\'activité', number_format($avgPerformance, 1, ',', ' ') . '%'],
            ['Véhicules nécessitant attention', number_format($vehiclesNeedingAttention, 0, ',', ' ')]
        ];

    $metricsStart = $currentRow;
    foreach ($metrics as $metric) {
            $sheet->setCellValue('A' . $currentRow, $metric[0]);
            $sheet->setCellValue('C' . $currentRow, $metric[1]);
            
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]
            ]);
            
            $sheet->getStyle('C' . $currentRow)->applyFromArray([
                'font' => ['size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT]
            ]);
            
            $currentRow++;
        }
        $metricsEnd = $currentRow - 1;
        $sheet->getStyle('A' . $metricsStart . ':C' . $metricsEnd)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']],
            ],
        ]);

        $currentRow += 2;

        // Performance insights
        $sheet->setCellValue('A' . $currentRow, 'Analyses et Recommandations');
        $sheet->mergeCells('A' . $currentRow . ':F' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '374151']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'ECFEFF']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'A5F3FC']]],
        ]);
        $currentRow += 1;

        $insights = $this->generateInsights([
            'total_vehicles' => $totalVehicles,
            'active_vehicles' => $activeVehicles,
            'average_performance' => $avgPerformance,
            'vehicles_needing_attention' => $vehiclesNeedingAttention
        ]);
        $insightsStart = $currentRow;
        foreach ($insights as $insight) {
            $sheet->setCellValue('A' . $currentRow, '• ' . $insight);
            $sheet->mergeCells('A' . $currentRow . ':F' . $currentRow);
            $sheet->getStyle('A' . $currentRow)->applyFromArray([
                'font' => ['size' => 10],
                'alignment' => ['wrapText' => true]
            ]);
            $sheet->getRowDimension($currentRow)->setRowHeight(-1);
            $currentRow++;
        }
        $insightsEnd = $currentRow - 1;
        if ($insightsEnd >= $insightsStart) {
            $sheet->getStyle('A' . $insightsStart . ':F' . $insightsEnd)->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BAE6FD']],
                    'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '7DD3FC']],
                ],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F0FDFA']],
            ]);
        }

        // Footer
        $currentRow += 2;
        $sheet->setCellValue('A' . $currentRow, 'Rapport généré par LogixLaravel - ' . Carbon::now()->format('d/m/Y à H:i:s'));
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'size' => 9,
                'italic' => true,
                'color' => ['rgb' => '6b7280']
            ]
        ]);
    }

    private function generateInsights($summary)
    {
        $insights = [];
        
        $totalVehicles = $summary['total_vehicles'] ?? 0;
        $activeVehicles = $summary['active_vehicles'] ?? 0;
        $avgPerformance = $summary['average_performance'] ?? 0;
        $vehiclesNeedingAttention = $summary['vehicles_needing_attention'] ?? 0;
        
        if ($totalVehicles > 0) {
            $activeRate = ($activeVehicles / $totalVehicles) * 100;
            
            if ($activeRate < 70) {
                $insights[] = "Taux d'activité faible ({$activeRate}%) - Considérer l'optimisation de l'utilisation de la flotte";
            } elseif ($activeRate > 90) {
                $insights[] = "Excellent taux d'activité ({$activeRate}%) - Flotte bien optimisée";
            }
        }
        
        if ($avgPerformance < 60) {
            $insights[] = "Performance globale à améliorer - Focus sur la maintenance et la formation des conducteurs";
        } elseif ($avgPerformance > 80) {
            $insights[] = "Excellente performance globale - Maintenir les bonnes pratiques";
        }
        
        if ($vehiclesNeedingAttention > 0) {
            $insights[] = "{$vehiclesNeedingAttention} véhicule(s) nécessitent une attention particulière";
        }
        
        if (empty($insights)) {
            $insights[] = "Performance générale satisfaisante - Continuer le suivi régulier";
        }
        
        return $insights;
    }

    private function getDateRangeText(): ?string
    {
        $from = $this->startDate->format('d/m/Y');
        $to = $this->endDate->format('d/m/Y');
        return "Du {$from} au {$to}";
    }
}
