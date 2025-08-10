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

class ProfitabilityExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, ShouldAutoSize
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
        $this->headerRow = 8;
    }

    public function collection()
    {
        // Get vehicles from company account
        $vehicles = \App\Models\Vehicle::where('company_account_id', $this->companyAccountId)->get();
        
        $vehicleData = [];
        foreach ($vehicles as $vehicle) {
            try {
                $profitabilityData = $this->reportsService->getVehicleProfitabilityReport(
                    $vehicle->id, 
                    $this->startDate, 
                    $this->endDate, 
                    'manager'
                );
                
                $vehicleData[] = [
                    'vehicle_info' => [
                        'license_plate' => $vehicle->license_plate,
                        'brand' => $vehicle->brand,
                        'model' => $vehicle->model
                    ],
                    'total_revenue' => $profitabilityData['total_revenue'] ?? 0,
                    'fuel_cost' => $profitabilityData['fuel_cost'] ?? 0,
                    'maintenance_cost' => $profitabilityData['maintenance_cost'] ?? 0,
                    'insurance_cost' => $profitabilityData['insurance_cost'] ?? 0,
                    'depreciation_cost' => $profitabilityData['depreciation_cost'] ?? 0,
                    'other_costs' => $profitabilityData['other_costs'] ?? 0,
                    'total_costs' => $profitabilityData['total_costs'] ?? 0,
                    'gross_profit' => $profitabilityData['gross_profit'] ?? 0,
                    'profit_margin' => $profitabilityData['profit_margin'] ?? 0,
                    'roi' => $profitabilityData['roi'] ?? 0,
                    'revenue_per_km' => $profitabilityData['revenue_per_km'] ?? 0,
                    'cost_per_km' => $profitabilityData['cost_per_km'] ?? 0,
                    'profitability_status' => $profitabilityData['profitability_status'] ?? 'N/A',
                    'total_distance' => $profitabilityData['total_distance'] ?? 0,
                    'utilization_rate' => $profitabilityData['utilization_rate'] ?? 0,
                ];
            } catch (\Exception $e) {
                // Handle vehicles that might not have profitability data
                $vehicleData[] = [
                    'vehicle_info' => [
                        'license_plate' => $vehicle->license_plate,
                        'brand' => $vehicle->brand,
                        'model' => $vehicle->model
                    ],
                    'total_revenue' => 0,
                    'fuel_cost' => 0,
                    'maintenance_cost' => 0,
                    'insurance_cost' => 0,
                    'depreciation_cost' => 0,
                    'other_costs' => 0,
                    'total_costs' => 0,
                    'gross_profit' => 0,
                    'profit_margin' => 0,
                    'roi' => 0,
                    'revenue_per_km' => 0,
                    'cost_per_km' => 0,
                    'profitability_status' => 'Données non disponibles',
                    'total_distance' => 0,
                    'utilization_rate' => 0,
                ];
            }
        }
        
        return collect($vehicleData)->map(function ($vehicle) {
            return [
                'Véhicule' => $vehicle['vehicle_info']['license_plate'] ?? 'N/A',
                'Marque/Modèle' => ($vehicle['vehicle_info']['brand'] ?? '') . ' ' . ($vehicle['vehicle_info']['model'] ?? ''),
                'Revenus Totaux' => $this->excelService->formatCurrency($vehicle['total_revenue'] ?? 0),
                'Coût Carburant' => $this->excelService->formatCurrency($vehicle['fuel_cost'] ?? 0),
                'Coût Maintenance' => $this->excelService->formatCurrency($vehicle['maintenance_cost'] ?? 0),
                'Coût Assurance' => $this->excelService->formatCurrency($vehicle['insurance_cost'] ?? 0),
                'Coût Amortissement' => $this->excelService->formatCurrency($vehicle['depreciation_cost'] ?? 0),
                'Autres Coûts' => $this->excelService->formatCurrency($vehicle['other_costs'] ?? 0),
                'Coûts Totaux' => $this->excelService->formatCurrency($vehicle['total_costs'] ?? 0),
                'Bénéfice Brut' => $this->excelService->formatCurrency($vehicle['gross_profit'] ?? 0),
                'Marge Bénéficiaire (%)' => $this->excelService->formatNumber($vehicle['profit_margin'] ?? 0, 2),
                'ROI (%)' => $this->excelService->formatNumber($vehicle['roi'] ?? 0, 2),
                'Revenus par km' => $this->excelService->formatCurrency($vehicle['revenue_per_km'] ?? 0),
                'Coût par km' => $this->excelService->formatCurrency($vehicle['cost_per_km'] ?? 0),
                'Rentabilité' => $vehicle['profitability_status'] ?? 'N/A',
                'Distance (km)' => $this->excelService->formatNumber($vehicle['total_distance'] ?? 0, 0),
                'Utilisation (%)' => $this->excelService->formatNumber($vehicle['utilization_rate'] ?? 0, 1)
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Véhicule',
            'Marque/Modèle',
            'Revenus Totaux',
            'Coût Carburant',
            'Coût Maintenance',
            'Coût Assurance',
            'Coût Amortissement',
            'Autres Coûts',
            'Coûts Totaux',
            'Bénéfice Brut',
            'Marge Bénéficiaire (%)',
            'ROI (%)',
            'Revenus par km',
            'Coût par km',
            'Rentabilité',
            'Distance (km)',
            'Utilisation (%)'
        ];
    }

    public function startCell(): string
    {
        return 'A' . $this->headerRow;
    }

    public function styles(Worksheet $sheet)
    {
        $this->addReportHeader($sheet);
        
        // Style headers
        $headerRange = 'A' . $this->headerRow . ':Q' . $this->headerRow;
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => '4472C4']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ]);

        // Style data rows
        $dataStartRow = $this->headerRow + 1;
        $dataEndRow = $this->headerRow + $this->collection()->count();
        
        if ($dataEndRow >= $dataStartRow) {
            $dataRange = 'A' . $dataStartRow . ':Q' . $dataEndRow;
            $sheet->getStyle($dataRange)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC']
                    ]
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
        }

        $sheet->getRowDimension($this->headerRow)->setRowHeight(25);

        return [];
    }

    private function addReportHeader(Worksheet $sheet): void
    {
        $currentRow = 1;

        // Main title
        $sheet->setCellValue('A' . $currentRow, 'Rapport de Rentabilité');
        $sheet->mergeCells('A' . $currentRow . ':Q' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 16,
                'color' => ['rgb' => '2F4F4F']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['rgb' => 'F0F8FF']
            ]
        ]);
        $sheet->getRowDimension($currentRow)->setRowHeight(30);
        $currentRow += 2;

        // Date range
        $dateRange = $this->getDateRangeText();
        if ($dateRange) {
            $sheet->setCellValue('A' . $currentRow, 'Période: ' . $dateRange);
            $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
            $currentRow += 1;
        }

        // Generation date
        $sheet->setCellValue('A' . $currentRow, 'Généré le: ' . Carbon::now()->format('d/m/Y à H:i'));
        $sheet->getStyle('A' . $currentRow)->getFont()->setItalic(true);
        $currentRow += 2;

        // Summary - Calculate from vehicles data
        $vehicles = \App\Models\Vehicle::where('company_account_id', $this->companyAccountId)->get();
        $totalRevenue = 0;
        $totalCosts = 0;
        $totalProfit = 0;
        $profitableVehicles = 0;
        $totalProfitMargin = 0;
        $totalROI = 0;
        $vehicleCount = 0;
        
        foreach ($vehicles as $vehicle) {
            try {
                $profitabilityData = $this->reportsService->getVehicleProfitabilityReport(
                    $vehicle->id, 
                    $this->startDate, 
                    $this->endDate, 
                    'manager'
                );
                
                $totalRevenue += $profitabilityData['total_revenue'] ?? 0;
                $totalCosts += $profitabilityData['total_costs'] ?? 0;
                $profit = ($profitabilityData['gross_profit'] ?? 0);
                $totalProfit += $profit;
                
                if ($profit > 0) {
                    $profitableVehicles++;
                }
                
                $totalProfitMargin += $profitabilityData['profit_margin'] ?? 0;
                $totalROI += $profitabilityData['roi'] ?? 0;
                $vehicleCount++;
            } catch (\Exception $e) {
                $vehicleCount++;
            }
        }
        
        $summary = [
            'total_revenue' => $totalRevenue,
            'total_costs' => $totalCosts,
            'total_profit' => $totalProfit,
            'avg_profit_margin' => $vehicleCount > 0 ? $totalProfitMargin / $vehicleCount : 0,
            'avg_roi' => $vehicleCount > 0 ? $totalROI / $vehicleCount : 0,
            'profitable_vehicles' => $profitableVehicles
        ];
        
        if (!empty($summary)) {
            $sheet->setCellValue('A' . $currentRow, 'Résumé:');
            $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
            $currentRow += 1;

            $summaryItems = [
                'Revenus totaux' => $this->excelService->formatCurrency($summary['total_revenue'] ?? 0),
                'Coûts totaux' => $this->excelService->formatCurrency($summary['total_costs'] ?? 0),
                'Bénéfice total' => $this->excelService->formatCurrency($summary['total_profit'] ?? 0),
                'Marge moyenne (%)' => $this->excelService->formatNumber($summary['avg_profit_margin'] ?? 0, 2),
                'ROI moyen (%)' => $this->excelService->formatNumber($summary['avg_roi'] ?? 0, 2),
                'Véhicules rentables' => $summary['profitable_vehicles'] ?? 0
            ];

            foreach ($summaryItems as $key => $value) {
                $sheet->setCellValue('A' . $currentRow, $key . ':');
                $sheet->setCellValue('B' . $currentRow, $value);
                $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
                $currentRow += 1;
            }
            $currentRow += 1;
        }

        $this->headerRow = $currentRow;
    }

    private function getDateRangeText(): ?string
    {
        $from = $this->startDate->format('d/m/Y');
        $to = $this->endDate->format('d/m/Y');
        return "Du {$from} au {$to}";
    }
}
