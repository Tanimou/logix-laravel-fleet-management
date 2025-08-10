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

class DriverPerformanceExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, ShouldAutoSize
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
        // Get driver performance data
        $driverId = $this->filters['driver_id'] ?? null;
        $data = $this->reportsService->getDriverPerformanceReport(
            $this->companyAccountId, 
            $this->startDate, 
            $this->endDate, 
            $driverId
        );
        
        $currentRow = 1;

        // Main title
        $sheet->setCellValue('A' . $currentRow, 'Rapport de Performance des Conducteurs');
        $sheet->mergeCells('A' . $currentRow . ':H' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 18,
                'color' => ['rgb' => '2F4F4F']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'E6F3FF']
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

        // Add alerts section if there are any alerts
        $hasAlerts = $this->addAlertsSection($sheet, $currentRow);

        // Performance détaillée par conducteur table title
        $sheet->setCellValue('A' . $currentRow, 'Performance détaillée par conducteur');
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '1F2937']
            ]
        ]);
        $currentRow += 2;

    // Table headers - exact match to web interface
        $headers = ['Conducteur', 'Score Global', 'Sécurité', 'Productivité', 'Rendement énergétique', 'Trajets', 'Incidents', 'Revenu (FCFA)'];
        $headerRow = $currentRow;
        
        foreach ($headers as $col => $header) {
            $columnLetter = chr(65 + $col); // A, B, C, etc.
            $sheet->setCellValue($columnLetter . $headerRow, $header);
        }
        
        // Style headers to match web interface
        $headerRange = 'A' . $headerRow . ':H' . $headerRow;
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
                'color' => ['rgb' => 'F9FAFB']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB']
                ]
            ]
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);
        $currentRow++;

        // Add driver data rows
        $dataStartRow = $currentRow;
        
        foreach ($data['drivers'] as $driverData) {
            $sheet->setCellValue('A' . $currentRow, $driverData['driver']->full_name ?? 'N/A');
            $sheet->setCellValue('B' . $currentRow, number_format($driverData['performance_score'], 1) . '/100');
            $sheet->setCellValue('C' . $currentRow, number_format($driverData['safety_score'], 1) . '/100');
            $sheet->setCellValue('D' . $currentRow, number_format($driverData['productivity'], 1) . '/100');
            $sheet->setCellValue('E' . $currentRow, number_format($driverData['rendement_energetique'], 1) . '%');
            $sheet->setCellValue('F' . $currentRow, number_format($driverData['total_trips'], 0, ',', ' '));
            $sheet->setCellValue('G' . $currentRow, number_format($driverData['incidents_count'], 0, ',', ' '));
            $sheet->setCellValue('H' . $currentRow, number_format($driverData['total_revenue'], 0, ',', ' ') . ' FCFA');
            
            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        // Style data rows
        if ($dataEndRow >= $dataStartRow) {
            $dataRange = 'A' . $dataStartRow . ':H' . $dataEndRow;
            $sheet->getStyle($dataRange)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB']
                    ]
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            // Outline around the full table
            $sheet->getStyle('A' . $headerRow . ':H' . $dataEndRow)->applyFromArray([
                'borders' => [
                    'outline' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                        'color' => ['rgb' => 'CBD5E1']
                    ]
                ]
            ]);
            
            // Style individual columns
            $sheet->getStyle('A' . $dataStartRow . ':A' . $dataEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('B' . $dataStartRow . ':H' . $dataEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            
            // Add alternating row colors
            for ($row = $dataStartRow; $row <= $dataEndRow; $row++) {
                if (($row - $dataStartRow) % 2 == 1) {
                    $sheet->getStyle('A' . $row . ':H' . $row)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F8FAFC');
                }
                $sheet->getRowDimension($row)->setRowHeight(25);
            }
        }

        $currentRow += 2;

    // Add summary section
    $this->addSummarySection($sheet, $data, $currentRow);

        // Auto-size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return [];
    }

    private function getIncidentAlertsData(): array
    {
        // Build query for incident alerts with proper company filtering
        $query = \App\Models\IncidentAlert::with(['driver', 'vehicle'])
            ->where('company_account_id', $this->companyAccountId)
            ->whereBetween('alert_date', [$this->startDate, $this->endDate])
            ->whereHas('driver', function ($q) {
                $q->where('company_account_id', $this->companyAccountId);
            });

        $driverId = $this->filters['driver_id'] ?? null;
        if ($driverId) {
            $query->where('driver_id', $driverId);
        }

        $alerts = $query->orderBy('alert_date', 'desc')
                       ->orderBy('driver_id')
                       ->get();

        // Group alerts by driver
        $alertsByDriver = [];
        $alertCategories = \App\Models\IncidentAlert::getAlertCategories();

        foreach ($alerts as $alert) {
            $driverName = $alert->driver->full_name ?? 'Conducteur inconnu';
            
            // Double-check that the driver belongs to the current company
            if ($alert->driver && $alert->driver->company_account_id !== $this->companyAccountId) {
                continue; // Skip drivers from other companies
            }
            
            if (!isset($alertsByDriver[$driverName])) {
                $alertsByDriver[$driverName] = [];
                foreach ($alertCategories as $category => $label) {
                    $alertsByDriver[$driverName][$category] = 0;
                }
            }
            
            $alertsByDriver[$driverName][$alert->alert_category] += $alert->alert_count;
        }

        return $alertsByDriver;
    }

    private function addAlertsSection($sheet, &$currentRow): bool
    {
        $alertsData = $this->getIncidentAlertsData();
        
        if (empty($alertsData)) {
            return false; // No alerts to display
        }

        // Alerts section title
        $sheet->setCellValue('A' . $currentRow, 'Résumé des alertes (' . count($alertsData) . ' conducteurs avec alertes)');
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '1F2937']
            ]
        ]);
        $currentRow += 2;

    // Table headers for alerts
        $alertHeaders = [
            'Conducteur', 
            'Limite de vitesse', 
            'Zone de travail', 
            'Zone de stationnement', 
            'Activité après heures', 
            'Début en retard', 
            'Conducteur absent', 
            'Total'
        ];
        
        $headerRow = $currentRow;
        foreach ($alertHeaders as $col => $header) {
            $columnLetter = chr(65 + $col); // A, B, C, etc.
            $sheet->setCellValue($columnLetter . $headerRow, $header);
        }
        
        // Style alert headers
        $headerRange = 'A' . $headerRow . ':H' . $headerRow;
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
                'color' => ['rgb' => 'F9FAFB']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB']
                ]
            ]
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);
        $currentRow++;

        // Add alert data rows
        $dataStartRow = $currentRow;
        
        foreach ($alertsData as $driverName => $alerts) {
            $totalAlerts = array_sum($alerts);
            
            $sheet->setCellValue('A' . $currentRow, $driverName);
            $sheet->setCellValue('B' . $currentRow, $alerts['speed_limit'] ?? 0);
            $sheet->setCellValue('C' . $currentRow, $alerts['working_zone'] ?? 0);
            $sheet->setCellValue('D' . $currentRow, $alerts['parking_zone'] ?? 0);
            $sheet->setCellValue('E' . $currentRow, $alerts['after_hours'] ?? 0);
            $sheet->setCellValue('F' . $currentRow, $alerts['late_start'] ?? 0);
            $sheet->setCellValue('G' . $currentRow, $alerts['absent_driver'] ?? 0);
            $sheet->setCellValue('H' . $currentRow, $totalAlerts);
            
            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        // Style alert data rows
        if ($dataEndRow >= $dataStartRow) {
            $dataRange = 'A' . $dataStartRow . ':H' . $dataEndRow;
            $sheet->getStyle($dataRange)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB']
                    ]
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            // Outline around the alerts table
            $sheet->getStyle('A' . $headerRow . ':H' . $dataEndRow)->applyFromArray([
                'borders' => [
                    'outline' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                        'color' => ['rgb' => 'D1D5DB']
                    ]
                ]
            ]);
            
            // Style individual columns
            $sheet->getStyle('A' . $dataStartRow . ':A' . $dataEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle('B' . $dataStartRow . ':H' . $dataEndRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            
            // Add alternating row colors and highlight high-alert drivers
            for ($row = $dataStartRow; $row <= $dataEndRow; $row++) {
                // Get total alerts for this row to apply color coding
                $totalCell = $sheet->getCell('H' . $row);
                $totalAlerts = (int)$totalCell->getCalculatedValue();
                
                if ($totalAlerts > 10) {
                    // High alert level - light red background
                    $sheet->getStyle('A' . $row . ':H' . $row)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('FEE2E2');
                } elseif ($totalAlerts > 5) {
                    // Medium alert level - light yellow background
                    $sheet->getStyle('A' . $row . ':H' . $row)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('FEF3C7');
                } elseif (($row - $dataStartRow) % 2 == 1) {
                    // Normal alternating row color
                    $sheet->getStyle('A' . $row . ':H' . $row)->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()->setRGB('F8FAFC');
                }
                
                $sheet->getRowDimension($row)->setRowHeight(25);
            }
        }

    $currentRow += 3; // Add spacing after alerts table
        return true;
    }

    private function addSummarySection($sheet, $data, &$currentRow)
    {
        // Summary title (boxed section title)
        $sheet->setCellValue('A' . $currentRow, 'Résumé Général');
        $sheet->mergeCells('A' . $currentRow . ':H' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1F2937']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F3F4F6']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'D1D5DB']]],
        ]);
        $currentRow += 1;

        // Calculate totals from driver data
        $totalDrivers = count($data['drivers']);
        $totalRevenue = array_sum(array_column($data['drivers'], 'total_revenue'));
        $totalTrips = array_sum(array_column($data['drivers'], 'total_trips'));
        $totalIncidents = array_sum(array_column($data['drivers'], 'incidents_count'));
        $averagePerformance = $data['average_performance_score'] ?? 0;
        
        // Count drivers needing attention (performance < 60)
        $driversNeedingAttention = count(array_filter($data['drivers'], fn($d) => $d['performance_score'] < 60));
        
        // Active drivers (with at least one trip)
        $activeDrivers = count(array_filter($data['drivers'], fn($d) => $d['total_trips'] > 0));
        
        // Key metrics grid
        $metrics = [
            ['Nombre total de conducteurs', number_format($totalDrivers, 0, ',', ' ')],
            ['Conducteurs actifs', number_format($activeDrivers, 0, ',', ' ')],
            ['Score moyen de performance', number_format($averagePerformance, 1) . '/100'],
            ['Revenu total généré', number_format($totalRevenue, 0, ',', ' ') . ' FCFA'],
            ['Nombre total de trajets', number_format($totalTrips, 0, ',', ' ')],
            ['Total incidents signalés', number_format($totalIncidents, 0, ',', ' ')],
            ['Conducteurs nécessitant une attention', number_format($driversNeedingAttention, 0, ',', ' ')],
            ['Taux de performance élevée', number_format($totalDrivers > 0 ? (($totalDrivers - $driversNeedingAttention) / $totalDrivers) * 100 : 0, 1) . '%']
        ];

        $metricsStart = $currentRow;
        foreach ($metrics as $metric) {
            $sheet->setCellValue('A' . $currentRow, $metric[0]);
            $sheet->setCellValue('B' . $currentRow, $metric[1]);
            $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
            $sheet->getStyle('B' . $currentRow)->getFont()->setSize(12);
            $sheet->getStyle('B' . $currentRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            
            $currentRow++;
        }
        $metricsEnd = $currentRow - 1;
        // Box the metrics grid
        $sheet->getStyle('A' . $metricsStart . ':B' . $metricsEnd)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']],
            ],
        ]);

        $currentRow += 2;

        // Performance insights
        $sheet->setCellValue('A' . $currentRow, 'Analyses et Recommandations');
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['rgb' => '1F2937']
            ]
        ]);
        $currentRow += 1;

        $insights = $this->generateInsights($data);
        foreach ($insights as $insight) {
            $sheet->setCellValue('A' . $currentRow, '• ' . $insight);
            $sheet->getStyle('A' . $currentRow)->getAlignment()->setWrapText(true);
            $sheet->getStyle('A' . $currentRow)->getFont()->setSize(10);
            $sheet->getRowDimension($currentRow)->setRowHeight(20);
            $currentRow++;
        }

        // Footer
        $currentRow += 2;
        $sheet->setCellValue('A' . $currentRow, 'Rapport généré par LogixLaravel - ' . Carbon::now()->format('d/m/Y à H:i:s'));
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'italic' => true,
                'size' => 9,
                'color' => ['rgb' => '6B7280']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER
            ]
        ]);
        $sheet->mergeCells('A' . $currentRow . ':H' . $currentRow);
    }

    private function generateInsights($data): array
    {
        $insights = [];
        $totalDrivers = count($data['drivers']);
        $lowPerformers = array_filter($data['drivers'], fn($d) => $d['performance_score'] < 60);
        $highIncidents = array_filter($data['drivers'], fn($d) => $d['incidents_count'] > 5);
        $topPerformers = array_slice($data['top_performers'] ?? [], 0, 3);
        
        if (count($lowPerformers) > 0) {
            $insights[] = count($lowPerformers) . " conducteur(s) ont un score inférieur à 60/100 et nécessitent une formation urgente.";
        }
        
        if (count($highIncidents) > 0) {
            $insights[] = count($highIncidents) . " conducteur(s) ont plus de 5 incidents - renforcez la formation en sécurité routière.";
        }
        
        if ($totalDrivers > 0) {
            $activeRate = (count(array_filter($data['drivers'], fn($d) => $d['total_trips'] > 0)) / $totalDrivers) * 100;
            if ($activeRate < 80) {
                $insights[] = "Taux d'activité des conducteurs faible (" . number_format($activeRate, 1) . "%) - analysez les causes d'inactivité.";
            }
        }
        
        if (!empty($topPerformers)) {
            $insights[] = "Mettez en place un programme de reconnaissance pour les top performers comme " . 
                         implode(', ', array_map(fn($p) => $p['driver']->full_name ?? 'N/A', array_slice($topPerformers, 0, 2)));
        }
        
        if (empty($insights)) {
            $insights[] = "Performance globale satisfaisante - maintenez les standards actuels.";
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
