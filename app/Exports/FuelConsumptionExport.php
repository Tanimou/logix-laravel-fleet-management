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

class FuelConsumptionExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, ShouldAutoSize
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
        $vehicleId = $this->filters['vehicle_id'] ?? null;
        $data = $this->reportsService->getFuelConsumptionReport($this->companyAccountId, $this->startDate, $this->endDate, $vehicleId);
        
        return collect($data['vehicles'])->map(function ($vehicle) {
            return [
                'Véhicule' => $vehicle['vehicle_info']['license_plate'] ?? 'N/A',
                'Marque/Modèle' => ($vehicle['vehicle_info']['brand'] ?? '') . ' ' . ($vehicle['vehicle_info']['model'] ?? ''),
                'Type Carburant' => $vehicle['vehicle_info']['fuel_type'] ?? 'N/A',
                'Conducteur Principal' => $vehicle['primary_driver'] ?? 'Non assigné',
                'Distance Parcourue (km)' => $this->excelService->formatNumber($vehicle['distance_traveled'], 2),
                'Consommation Totale (L)' => $this->excelService->formatNumber($vehicle['total_consumption'], 2),
                'Consommation/100km (L)' => $this->excelService->formatNumber($vehicle['consumption_per_100km'], 2),
                'Coût Total Carburant' => $this->excelService->formatCurrency($vehicle['total_fuel_cost']),
                'Coût par Litre' => $this->excelService->formatCurrency($vehicle['cost_per_liter']),
                'Coût par km' => $this->excelService->formatCurrency($vehicle['cost_per_km']),
                'Nb Ravitaillements' => number_format($vehicle['refuel_count'] ?? 0, 0, ',', ' '),
                'Consommation Prévue (L)' => $this->excelService->formatNumber($vehicle['expected_consumption'] ?? 0, 2),
                'Écart vs Prévu (%)' => $this->excelService->formatNumber($vehicle['consumption_variance'] ?? 0, 1),
                'Économies/Surcoût' => $this->excelService->formatCurrency($vehicle['savings_or_excess'] ?? 0),
                'Efficacité Énergétique' => $vehicle['efficiency_rating'] ?? 'N/A'
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Véhicule',
            'Marque/Modèle',
            'Type Carburant',
            'Conducteur Principal',
            'Distance Parcourue (km)',
            'Consommation Totale (L)',
            'Consommation/100km (L)',
            'Coût Total Carburant',
            'Coût par Litre',
            'Coût par km',
            'Nb Ravitaillements',
            'Consommation Prévue (L)',
            'Écart vs Prévu (%)',
            'Économies/Surcoût',
            'Efficacité Énergétique'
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
        $headerRange = 'A' . $this->headerRow . ':O' . $this->headerRow;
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
            $dataRange = 'A' . $dataStartRow . ':O' . $dataEndRow;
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
        $sheet->setCellValue('A' . $currentRow, 'Rapport de Consommation de Carburant');
        $sheet->mergeCells('A' . $currentRow . ':O' . $currentRow);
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

        // Summary
        $vehicleId = $this->filters['vehicle_id'] ?? null;
        $data = $this->reportsService->getFuelConsumptionReport($this->companyAccountId, $this->startDate, $this->endDate, $vehicleId);
        $summary = $data['summary'] ?? [];
        
        if (!empty($summary)) {
            $sheet->setCellValue('A' . $currentRow, 'Résumé:');
            $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true);
            $currentRow += 1;

            $summaryItems = [
                'Nombre de véhicules' => $summary['total_vehicles'] ?? 0,
                'Distance totale (km)' => $this->excelService->formatNumber($summary['total_distance'] ?? 0, 2),
                'Consommation totale (L)' => $this->excelService->formatNumber($summary['total_consumption'] ?? 0, 2),
                'Coût total carburant' => $this->excelService->formatCurrency($summary['total_cost'] ?? 0),
                'Consommation moyenne/100km' => $this->excelService->formatNumber($summary['avg_consumption_per_100km'] ?? 0, 2) . ' L',
                'Coût moyen par litre' => $this->excelService->formatCurrency($summary['avg_cost_per_liter'] ?? 0)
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
