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
                
                // Manager perspective expected keys:
                // gross_revenue, total_charges, net_result, cost_per_km, contract_type, breakdown[maintenance_cost,fuel_cost,leasing_cost]
                $grossRevenue = $profitabilityData['gross_revenue'] ?? 0;
                $totalCharges = $profitabilityData['total_charges'] ?? 0;
                $netResult = $profitabilityData['net_result'] ?? ($grossRevenue - $totalCharges);
                $costPerKm = $profitabilityData['cost_per_km'] ?? 0;
                $contractType = $profitabilityData['contract_type'] ?? null;
                $maintenance = $profitabilityData['breakdown']['maintenance_cost'] ?? 0;
                $fuel = $profitabilityData['breakdown']['fuel_cost'] ?? 0;
                $leasing = $profitabilityData['breakdown']['leasing_cost'] ?? 0;
                $estimatedDistance = ($costPerKm > 0) ? ($totalCharges / $costPerKm) : 0;

                // Normalize contract type to string
                if (is_object($contractType)) {
                    $contractType = property_exists($contractType, 'value') ? $contractType->value : (string) $contractType;
                }

                $vehicleData[] = [
                    'vehicle_info' => [
                        'license_plate' => $vehicle->license_plate ?? ($vehicle->plate_number ?? ($vehicle->temporary_plate_number ?? 'N/A')),
                        'brand' => $vehicle->brand,
                        'model' => $vehicle->model
                    ],
                    'gross_revenue' => $grossRevenue,
                    'total_charges' => $totalCharges,
                    'net_result' => $netResult,
                    'cost_per_km' => $costPerKm,
                    'maintenance_cost' => $maintenance,
                    'fuel_cost' => $fuel,
                    'leasing_cost' => $leasing,
                    'contract_type' => $contractType ?? 'N/A',
                    'estimated_distance' => $estimatedDistance,
                    'is_loss' => $netResult < 0,
                ];
            } catch (\Exception $e) {
                // Handle vehicles that might not have profitability data
                $vehicleData[] = [
                    'vehicle_info' => [
                        'license_plate' => $vehicle->license_plate ?? ($vehicle->plate_number ?? ($vehicle->temporary_plate_number ?? 'N/A')),
                        'brand' => $vehicle->brand,
                        'model' => $vehicle->model
                    ],
                    'gross_revenue' => 0,
                    'total_charges' => 0,
                    'net_result' => 0,
                    'cost_per_km' => 0,
                    'maintenance_cost' => 0,
                    'fuel_cost' => 0,
                    'leasing_cost' => 0,
                    'contract_type' => 'N/A',
                    'estimated_distance' => 0,
                    'is_loss' => false,
                ];
            }
        }
        
        return collect($vehicleData)->map(function ($vehicle) {
            return [
                'Véhicule' => $vehicle['vehicle_info']['license_plate'] ?? 'N/A',
                'Marque/Modèle' => ($vehicle['vehicle_info']['brand'] ?? '') . ' ' . ($vehicle['vehicle_info']['model'] ?? ''),
                'Revenus bruts' => $this->excelService->formatCurrency($vehicle['gross_revenue'] ?? 0),
                'Charges totales' => $this->excelService->formatCurrency($vehicle['total_charges'] ?? 0),
                'Résultat net' => $this->excelService->formatCurrency($vehicle['net_result'] ?? 0),
                'Coût par km' => $this->excelService->formatCurrency($vehicle['cost_per_km'] ?? 0),
                'Maintenance' => $this->excelService->formatCurrency($vehicle['maintenance_cost'] ?? 0),
                'Carburant' => $this->excelService->formatCurrency($vehicle['fuel_cost'] ?? 0),
                'Leasing' => $this->excelService->formatCurrency($vehicle['leasing_cost'] ?? 0),
                'Type de contrat' => (string) ($vehicle['contract_type'] ?? 'N/A'),
                'En perte ?' => ($vehicle['is_loss'] ?? false) ? 'Oui' : 'Non',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Véhicule',
            'Marque/Modèle',
            'Revenus bruts',
            'Charges totales',
            'Résultat net',
            'Coût par km',
            'Maintenance',
            'Carburant',
            'Leasing',
            'Type de contrat',
            'En perte ?'
        ];
    }

    public function startCell(): string
    {
        return 'A' . $this->headerRow;
    }

    public function styles(Worksheet $sheet)
    {
        $this->addReportHeader($sheet);
        
    // Style headers (11 columns A..K)
    $headerRange = 'A' . $this->headerRow . ':K' . $this->headerRow;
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
            $dataRange = 'A' . $dataStartRow . ':K' . $dataEndRow;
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
            // Outline full data table
            $sheet->getStyle('A' . $this->headerRow . ':K' . $dataEndRow)->applyFromArray([
                'borders' => [
                    'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'CBD5E1']]
                ]
            ]);
            // Zebra stripes for better readability
            for ($r = $dataStartRow; $r <= $dataEndRow; $r++) {
                if ($r % 2 === 0) {
                    $sheet->getStyle('A' . $r . ':K' . $r)
                        ->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FAFAFA');
                }
            }
        }

        $sheet->getRowDimension($this->headerRow)->setRowHeight(25);

        return [];
    }

    private function addReportHeader(Worksheet $sheet): void
    {
        $currentRow = 1;

        // Main title
        $sheet->setCellValue('A' . $currentRow, 'Rapport de Rentabilité');
    $sheet->mergeCells('A' . $currentRow . ':K' . $currentRow);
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

        // Build fleet-wide stats matching the Blade sections (manager perspective)
        $vehicles = \App\Models\Vehicle::where('company_account_id', $this->companyAccountId)->get();
        $sumRevenue = 0.0;
        $sumCharges = 0.0;
        $sumNet = 0.0;
        $sumDistance = 0.0; // estimated from cost_per_km
        $sumMaintenance = 0.0;
        $sumFuel = 0.0;
        $sumLeasing = 0.0;
        $lossVehicles = [];

        foreach ($vehicles as $v) {
            try {
                $data = $this->reportsService->getVehicleProfitabilityReport($v->id, $this->startDate, $this->endDate, 'manager');
                $gr = $data['gross_revenue'] ?? 0;
                $tc = $data['total_charges'] ?? 0;
                $nr = ($data['net_result'] ?? ($gr - $tc));
                $cpk = $data['cost_per_km'] ?? 0;
                $dist = $cpk > 0 ? ($tc / $cpk) : 0;
                $bd = $data['breakdown'] ?? [];

                $sumRevenue += $gr;
                $sumCharges += $tc;
                $sumNet += $nr;
                $sumDistance += $dist;
                $sumMaintenance += $bd['maintenance_cost'] ?? 0;
                $sumFuel += $bd['fuel_cost'] ?? 0;
                $sumLeasing += $bd['leasing_cost'] ?? 0;

                if ($nr < 0) {
                    $plate = $v->license_plate ?? ($v->plate_number ?? ($v->temporary_plate_number ?? 'N/A'));
                    $lossVehicles[] = [$plate, $nr];
                }
            } catch (\Throwable $th) {
                // skip vehicle on error
            }
        }

        // Spacer
        $currentRow += 1;

        // 1) Statistiques globales (boxed section)
        $sectionTitleRow = $currentRow;
        $sheet->setCellValue('A' . $sectionTitleRow, 'Statistiques globales');
    $sheet->mergeCells('A' . $sectionTitleRow . ':K' . $sectionTitleRow);
        $sheet->getStyle('A' . $sectionTitleRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F1FF']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'B4C6E7']]],
        ]);
        $currentRow += 1;

        $statsStart = $currentRow;
        $stats = [
            ['Revenus bruts', $this->excelService->formatCurrency($sumRevenue)],
            ['Charges totales', $this->excelService->formatCurrency($sumCharges)],
            ['Résultat net', $this->excelService->formatCurrency($sumNet)],
            ['Coût moyen par km', $this->excelService->formatCurrency($sumDistance > 0 ? ($sumCharges / $sumDistance) : 0)],
        ];
        $sheet->fromArray($stats, null, 'A' . $statsStart, true);
        $statsEndRow = $statsStart + count($stats) - 1;
        $sheet->getStyle('A' . $statsStart . ':B' . $statsEndRow)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D0D7E2']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'B4C6E7']],
            ],
        ]);
        $sheet->getStyle('A' . $statsStart . ':A' . $statsEndRow)->getFont()->setBold(true);
        $currentRow = $statsEndRow + 2; // spacer after box

        // 2) Répartition des coûts (boxed table)
        $costTitleRow = $currentRow;
        $sheet->setCellValue('A' . $costTitleRow, '💰 Répartition des coûts par catégorie');
    $sheet->mergeCells('A' . $costTitleRow . ':K' . $costTitleRow);
        $sheet->getStyle('A' . $costTitleRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFF7E6']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'F8CBAD']]],
        ]);
        $currentRow += 1;

        $totalChargesForPct = max($sumCharges, 1);
        $costHeader = ['Catégorie', 'Montant', 'Part'];
        $costRows = [
            ['Maintenance', $this->excelService->formatCurrency($sumMaintenance), number_format(($sumMaintenance / $totalChargesForPct) * 100, 1) . '%'],
            ['Carburant', $this->excelService->formatCurrency($sumFuel), number_format(($sumFuel / $totalChargesForPct) * 100, 1) . '%'],
            ['Leasing', $this->excelService->formatCurrency($sumLeasing), number_format(($sumLeasing / $totalChargesForPct) * 100, 1) . '%'],
        ];
        $costStart = $currentRow;
        $sheet->fromArray([$costHeader], null, 'A' . $costStart, true);
        $sheet->fromArray($costRows, null, 'A' . ($costStart + 1), true);
        $costEnd = $costStart + count($costRows);
        // Header styling
        $sheet->getStyle('A' . $costStart . ':C' . $costStart)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FCE4D6']],
        ]);
        // Outline and borders
        $sheet->getStyle('A' . $costStart . ':C' . $costEnd)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'F4B183']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'F4B183']],
            ],
        ]);
        // Zebra rows inside cost table
        for ($r = $costStart + 1; $r <= $costEnd; $r++) {
            if (($r - $costStart) % 2 === 1) {
                $sheet->getStyle('A' . $r . ':C' . $r)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF9F2');
            }
        }
        $currentRow = $costEnd + 2;

        // 3) Synthèse financière (boxed)
        $synTitle = $currentRow;
        $sheet->setCellValue('A' . $synTitle, 'Synthèse financière');
    $sheet->mergeCells('A' . $synTitle . ':K' . $synTitle);
        $sheet->getStyle('A' . $synTitle)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F5F5F5']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'BFBFBF']]],
        ]);
        $currentRow += 1;

        $synStart = $currentRow;
        $synthese = [
            ['Revenus', $this->excelService->formatCurrency($sumRevenue)],
            ['Charges', $this->excelService->formatCurrency($sumCharges)],
            ['Résultat net', $this->excelService->formatCurrency($sumNet)],
        ];
        $sheet->fromArray($synthese, null, 'A' . $synStart, true);
        $synEnd = $synStart + count($synthese) - 1;
        $sheet->getStyle('A' . $synStart . ':B' . $synEnd)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'BFBFBF']],
            ],
        ]);
        $sheet->getStyle('A' . $synStart . ':A' . $synEnd)->getFont()->setBold(true);
        $currentRow = $synEnd + 2;

        // 4) Véhicules en situation de perte (boxed, top 10 by loss)
        usort($lossVehicles, function($a, $b) { return $a[1] <=> $b[1]; }); // ascending (most negative first)
        $lossTop = array_slice($lossVehicles, 0, 10);
        if (!empty($lossTop)) {
            $lossTitle = $currentRow;
            $sheet->setCellValue('A' . $lossTitle, '⚠️ Véhicules en situation de perte');
            $sheet->mergeCells('A' . $lossTitle . ':K' . $lossTitle);
            $sheet->getStyle('A' . $lossTitle)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FFECEC']],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'F4CCCC']]],
            ]);
            $currentRow += 1;

            $lossHeaderRow = $currentRow;
            $sheet->fromArray([['Véhicule', 'Résultat net']], null, 'A' . $lossHeaderRow, true);
            $sheet->getStyle('A' . $lossHeaderRow . ':B' . $lossHeaderRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'FDE9EB']],
            ]);
            $lossRowsStart = $lossHeaderRow + 1;
            $lossRows = array_map(function ($row) { return [$row[0], $this->excelService->formatCurrency($row[1])]; }, $lossTop);
            $sheet->fromArray($lossRows, null, 'A' . $lossRowsStart, true);
            $lossEnd = $lossRowsStart + count($lossRows) - 1;
            $sheet->getStyle('A' . $lossHeaderRow . ':B' . $lossEnd)->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'F4CCCC']],
                    'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'E06666']],
                ],
            ]);
            $currentRow = $lossEnd + 2;
        }

        // 5) Recommandations d'optimisation (boxed paragraph)
        $reco = [];
        if ($sumNet < 0) {
            $reco[] = "Résultat net négatif : Réduire les coûts d'exploitation ou augmenter les revenus (révision des tarifs, optimisation des routes).";
        }
        if ($sumMaintenance > ($sumRevenue * 0.3)) {
            $reco[] = "Coûts de maintenance élevés (>30% des revenus) : Mettre en place une maintenance préventive et vérifier l'âge du parc.";
        }
        if ($sumLeasing == 0 && $sumFuel > ($sumRevenue * 0.4)) {
            $reco[] = "Carburant > 40% des revenus : Sensibiliser à l'éco-conduite, contrôler les itinéraires et la consommation.";
        }
        $reco[] = "Suivi continu : Ajuster les affectations et planifier les interventions pour maintenir une rentabilité durable.";
        
        $recoTitle = $currentRow;
        $sheet->setCellValue('A' . $recoTitle, '📋 Recommandations d\'optimisation');
            $sheet->mergeCells('A' . $recoTitle . ':K' . $recoTitle);
        $sheet->getStyle('A' . $recoTitle)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E6F7FF']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9AD5FF']]],
        ]);
        $currentRow += 1;

        $recoStart = $currentRow;
        if (empty($reco)) {
            $reco[] = "Aucune recommandation spécifique pour cette période.";
        }
        foreach ($reco as $i => $line) {
            $row = $recoStart + $i;
            $sheet->setCellValue('A' . $row, '• ' . $line);
            $sheet->mergeCells('A' . $row . ':K' . $row);
            $sheet->getStyle('A' . $row)->getAlignment()->setWrapText(true);
        }
        $recoEnd = $recoStart + count($reco) - 1;
        $sheet->getStyle('A' . $recoStart . ':J' . $recoEnd)->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'B7E3FF']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '7EC8FF']],
            ],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F5FBFF']],
        ]);
        $currentRow = $recoEnd + 3; // Add extra spacing before the main data table

        // Add main data table title
        $sheet->setCellValue('A' . $currentRow, 'Détails par véhicule');
        $sheet->mergeCells('A' . $currentRow . ':K' . $currentRow);
        $sheet->getStyle('A' . $currentRow)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'F8F9FA']],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'DEE2E6']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $currentRow += 2;

        $this->headerRow = $currentRow;
    }

    private function getDateRangeText(): ?string
    {
        $from = $this->startDate->format('d/m/Y');
        $to = $this->endDate->format('d/m/Y');
        return "Du {$from} au {$to}";
    }
}
