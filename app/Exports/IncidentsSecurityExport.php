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

class IncidentsSecurityExport implements FromCollection, WithEvents, ShouldAutoSize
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
        // no fixed header row; we write the entire worksheet via AfterSheet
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

                $currentRow = 1;

                // Title
                $sheet->setCellValue('A' . $currentRow, 'Rapport des Incidents et Sécurité');
                $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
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

                // Fetch data
                $vehicleId = $this->filters['vehicle_id'] ?? null;
                $data = $this->reportsService->getIncidentsSecurityReport(
                    $this->companyAccountId,
                    $this->startDate,
                    $this->endDate,
                    $vehicleId
                );

                // Section: Métriques principales (summary table)
                $sheet->setCellValue('A' . $currentRow, 'Métriques principales');
                $sheet->mergeCells("A{$currentRow}:C{$currentRow}");
                $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                $currentRow += 1;
                $metrics = [
                    ['Incidents ouverts', $data['open_incidents']],
                    ['Incidents résolus', $data['resolved_incidents']],
                    ['Temps de résolution moyen (jours)', $data['average_resolution_time_days']],
                    ['Coût total (FCFA)', $this->excelService->formatCurrency($data['total_actual_cost'])],
                ];
                $start = $currentRow;
                foreach ($metrics as $metric) {
                    $sheet->setCellValue('A' . $currentRow, $metric[0]);
                    $sheet->setCellValue('B' . $currentRow, $metric[1]);
                    $currentRow++;
                }
                $this->applyTableStyle($sheet, "A{$start}:B" . ($currentRow - 1));
                // Box the metrics table
                $sheet->getStyle("A" . ($start - 1) . ":C" . ($currentRow - 1))->applyFromArray([
                    'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                ]);
                $currentRow += 1;

                // Section: Répartition par type d'incident (summary)
                $sheet->setCellValue('A' . $currentRow, "Répartition des incidents par type");
                $sheet->mergeCells("A{$currentRow}:C{$currentRow}");
                $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                $currentRow += 1;
                // headers
                $sheet->setCellValue('A' . $currentRow, 'Type');
                $sheet->setCellValue('B' . $currentRow, 'Nombre');
                $sheet->setCellValue('C' . $currentRow, '% du total');
                $sheet->getStyle("A{$currentRow}:C{$currentRow}")->applyFromArray($this->tableHeaderStyle());
                $headerTypeRow = $currentRow;
                $currentRow += 1;
                $totalIncidents = max(1, (int) $data['total_incidents']);
                $startType = $currentRow;
                foreach ($data['incidents_by_type'] as $type => $count) {
                    $sheet->setCellValue('A' . $currentRow, $type ?: 'Non spécifié');
                    $sheet->setCellValue('B' . $currentRow, $count);
                    $sheet->setCellValue('C' . $currentRow, round(($count / $totalIncidents) * 100, 1) . '%');
                    $currentRow++;
                }
                if ($currentRow > $startType) {
                    $this->applyTableStyle($sheet, "A{$startType}:C" . ($currentRow - 1));
                    // Outline full table (header + data)
                    $sheet->getStyle("A{$headerTypeRow}:C" . ($currentRow - 1))->applyFromArray([
                        'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                    ]);
                }
                $currentRow += 1;

                // Section: Répartition par priorité (summary)
                $sheet->setCellValue('A' . $currentRow, 'Répartition par priorité');
                $sheet->mergeCells("A{$currentRow}:B{$currentRow}");
                $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                $currentRow += 1;
                $sheet->setCellValue('A' . $currentRow, 'Priorité');
                $sheet->setCellValue('B' . $currentRow, 'Nombre');
                $sheet->getStyle("A{$currentRow}:B{$currentRow}")->applyFromArray($this->tableHeaderStyle());
                $headerPrioRow = $currentRow;
                $currentRow += 1;
                $startPrio = $currentRow;
                foreach ($data['incidents_by_priority'] as $priority => $count) {
                    $sheet->setCellValue('A' . $currentRow, $priority ?: 'Non spécifié');
                    $sheet->setCellValue('B' . $currentRow, $count);
                    $currentRow++;
                }
                if ($currentRow > $startPrio) {
                    $this->applyTableStyle($sheet, "A{$startPrio}:B" . ($currentRow - 1));
                    $sheet->getStyle("A{$headerPrioRow}:B" . ($currentRow - 1))->applyFromArray([
                        'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                    ]);
                }
                $currentRow += 1;

                // Section: Véhicules les plus impliqués (table)
                if (count($data['incidents_by_vehicle']) > 0) {
                    $sheet->setCellValue('A' . $currentRow, 'Véhicules les plus impliqués');
                    $sheet->mergeCells("A{$currentRow}:E{$currentRow}");
                    $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                    $currentRow += 1;
                    $sheet->fromArray([
                        ['Véhicule', 'Total incidents', 'Résolus', 'Coût total (FCFA)', 'Taux résolution'],
                    ], null, 'A' . $currentRow);
                    $sheet->getStyle("A{$currentRow}:E{$currentRow}")->applyFromArray($this->tableHeaderStyle());
                    $vehHeaderRow = $currentRow;
                    $currentRow += 1;
                    $startVeh = $currentRow;
                    $limit = 0;
                    foreach ($data['incidents_by_vehicle'] as $vehiclePlate => $row) {
                        if ($limit >= 10) break; // mirror web view top 10
                        $resolutionRate = ($row['count'] > 0) ? round(($row['resolved'] / $row['count']) * 100) . '%' : '0%';
                        $sheet->fromArray([
                            [
                                $vehiclePlate,
                                $row['count'],
                                $row['resolved'],
                                $this->excelService->formatCurrency($row['total_cost']),
                                $resolutionRate,
                            ]
                        ], null, 'A' . $currentRow);
                        $currentRow++;
                        $limit++;
                    }
                    if ($currentRow > $startVeh) {
                        $this->applyTableStyle($sheet, "A{$startVeh}:E" . ($currentRow - 1));
                        $sheet->getStyle("A{$vehHeaderRow}:E" . ($currentRow - 1))->applyFromArray([
                            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                        ]);
                    }
                    $currentRow += 1;
                }

                // Section: Conducteurs les plus impliqués (table)
                if (count($data['incidents_by_driver']) > 0) {
                    $sheet->setCellValue('A' . $currentRow, 'Conducteurs les plus impliqués');
                    $sheet->mergeCells("A{$currentRow}:D{$currentRow}");
                    $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                    $currentRow += 1;
                    $sheet->fromArray([
                        ['Conducteur', 'Total incidents', 'Résolus', 'Coût total (FCFA)'],
                    ], null, 'A' . $currentRow);
                    $sheet->getStyle("A{$currentRow}:D{$currentRow}")->applyFromArray($this->tableHeaderStyle());
                    $drvHeaderRow = $currentRow;
                    $currentRow += 1;
                    $startDrv = $currentRow;
                    $limit = 0;
                    foreach ($data['incidents_by_driver'] as $driverName => $row) {
                        if ($limit >= 10) break; // mirror web view top 10
                        $sheet->fromArray([
                            [
                                $driverName,
                                $row['count'],
                                $row['resolved'],
                                $this->excelService->formatCurrency($row['total_cost']),
                            ]
                        ], null, 'A' . $currentRow);
                        $currentRow++;
                        $limit++;
                    }
                    if ($currentRow > $startDrv) {
                        $this->applyTableStyle($sheet, "A{$startDrv}:D" . ($currentRow - 1));
                        $sheet->getStyle("A{$drvHeaderRow}:D" . ($currentRow - 1))->applyFromArray([
                            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                        ]);
                    }
                    $currentRow += 1;
                }

                // Section: Incidents récents (table)
                if (count($data['recent_incidents']) > 0) {
                    $sheet->setCellValue('A' . $currentRow, 'Incidents récents');
                    $sheet->mergeCells("A{$currentRow}:H{$currentRow}");
                    $sheet->getStyle('A' . $currentRow)->applyFromArray($this->sectionTitleStyle());
                    $currentRow += 1;
                    $sheet->fromArray([
                        ['Date', 'Type', 'Véhicule', 'Conducteur', 'Lieu', 'Priorité', 'Statut', 'Coût'],
                    ], null, 'A' . $currentRow);
                    $sheet->getStyle("A{$currentRow}:H{$currentRow}")->applyFromArray($this->tableHeaderStyle());
                    $recentHeaderRow = $currentRow;
                    $currentRow += 1;
                    $startRecent = $currentRow;
                    foreach ($data['recent_incidents'] as $incident) {
                        $plate = $incident->vehicle->plate_number ?? ($incident->vehicle->temporary_plate_number ?? 'N/A');
                        $driver = $incident->driver->full_name ?? 'N/A';
                        $cost = $incident->actual_cost
                            ? $this->excelService->formatCurrency($incident->actual_cost)
                            : ($incident->estimated_cost ? '~' . $this->excelService->formatCurrency($incident->estimated_cost) : '-');
                        $sheet->fromArray([
                            [
                                Carbon::parse($incident->claim_date)->format('d/m/Y H:i'),
                                $incident->incident_type_label ?? 'Non spécifié',
                                $plate,
                                $driver,
                                $incident->claim_location,
                                $incident->priority_label,
                                $incident->status_label,
                                $cost,
                            ]
                        ], null, 'A' . $currentRow);
                        $currentRow++;
                    }
                    if ($currentRow > $startRecent) {
                        $this->applyTableStyle($sheet, "A{$startRecent}:H" . ($currentRow - 1));
                        $sheet->getStyle("A{$recentHeaderRow}:H" . ($currentRow - 1))->applyFromArray([
                            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '9CA3AF']]],
                        ]);
                    }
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

    private function getDateRangeText(): string
    {
        $from = $this->startDate->format('d/m/Y');
        $to = $this->endDate->format('d/m/Y');
        return "Du {$from} au {$to}";
    }
}
