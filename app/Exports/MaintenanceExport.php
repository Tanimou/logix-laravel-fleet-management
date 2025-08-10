<?php

namespace App\Exports;

use App\Services\AdvancedReportsService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MaintenanceExport implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private AdvancedReportsService $reportsService,
        private string $companyAccountId,
        private Carbon $startDate,
        private Carbon $endDate,
        private array $filters = []
    ) {}

    public function collection()
    {
        // Get the maintenance report data from the service
        $data = $this->reportsService->getMaintenanceReport(
            $this->companyAccountId,
            $this->startDate,
            $this->endDate,
            $this->filters['vehicle_id'] ?? null
        );

        $collection = new Collection();

        // Add summary section first
        $collection->push(['RÉSUMÉ DES MAINTENANCES']);
        $collection->push(['']);
        $collection->push(['Coût total de maintenance', 'FCFA ' . number_format($data['total_cost'], 0, ',', ' ')]);
        $collection->push(['Temps d\'immobilisation total', $data['total_downtime_hours'] . ' heures']);
        $collection->push(['Nombre total d\'interventions', $data['total_interventions']]);
        $collection->push(['Coût moyen par intervention', 'FCFA ' . number_format($data['average_cost_per_intervention'], 0, ',', ' ')]);
        $collection->push(['']);
        
        // Add top interventions
        $collection->push(['TOP INTERVENTIONS']);
        $collection->push(['Type d\'intervention', 'Nombre']);
        foreach ($data['top_interventions'] as $type => $count) {
            $collection->push([$type, $count]);
        }
        $collection->push(['']);
        
        // Add vehicles needing attention if any
        if ($data['vehicles_needing_attention']->isNotEmpty()) {
            $collection->push(['VÉHICULES NÉCESSITANT UNE ATTENTION']);
            $collection->push(['Véhicule', 'Raison']);
            foreach ($data['vehicles_needing_attention'] as $vehicle) {
                $collection->push([
                    $vehicle->plate_number ?? $vehicle->brand . ' ' . $vehicle->model,
                    'Maintenance programmée'
                ]);
            }
            $collection->push(['']);
        }
        
        // Add detailed maintenance records table
        $collection->push(['TABLEAU DES MAINTENANCES DÉTAILLÉES']);
        $collection->push(['']);

        // Add maintenance records
        if (isset($data['maintenance_records']) && $data['maintenance_records']->isNotEmpty()) {
            // Headers for maintenance records are added via headings() method
            foreach ($data['maintenance_records'] as $maintenance) {
                $collection->push([
                    $maintenance->vehicle->plate_number ?? ($maintenance->vehicle->brand . ' ' . $maintenance->vehicle->model),
                    $maintenance->maintenance_type ?? 'Non spécifié',
                    $maintenance->maintenance_responsable ?? 'Non spécifié',
                    $maintenance->maintenance_responsable_phone_number ?? 'Non spécifié',
                    $maintenance->maintenance_garage ?? 'Non spécifié',
                    $maintenance->maintenance_location ?? 'Non spécifié',
                    $this->translateStatus($maintenance->status),
                    $maintenance->motif ?? 'Non spécifié',
                    $maintenance->description ?? 'Non spécifiée',
                    $maintenance->maintenance_start_date ? Carbon::parse($maintenance->maintenance_start_date)->format('d/m/Y H:i') : 'Non définie',
                    $maintenance->maintenance_start_date_probable ? Carbon::parse($maintenance->maintenance_start_date_probable)->format('d/m/Y H:i') : 'Non définie',
                    $maintenance->maintenance_end_date ? Carbon::parse($maintenance->maintenance_end_date)->format('d/m/Y H:i') : 'Non définie',
                    $maintenance->maintenance_end_date_probable ? Carbon::parse($maintenance->maintenance_end_date_probable)->format('d/m/Y H:i') : 'Non définie',
                    $maintenance->maintenance_cost ? 'FCFA ' . number_format($maintenance->maintenance_cost, 0, ',', ' ') : 'FCFA 0',
                    $maintenance->duration ? $maintenance->duration . ' heures' : '0 heures',
                    $maintenance->maintenance_description ?? 'Non spécifiée'
                ]);
            }
        } else {
            $collection->push(['Aucune maintenance trouvée pour la période sélectionnée']);
        }

        return $collection;
    }

    public function headings(): array
    {
        // We need to calculate where the detailed table starts
        $data = $this->reportsService->getMaintenanceReport(
            $this->companyAccountId,
            $this->startDate,
            $this->endDate,
            $this->filters['vehicle_id'] ?? null
        );

        $headings = [];
        
        // Empty headings for summary section
        for ($i = 0; $i < $this->getSummaryRowCount($data); $i++) {
            $headings[] = [];
        }

        // Headers for detailed maintenance records
        $headings[] = [
            'Véhicule',
            'Type de maintenance',
            'Responsable',
            'Téléphone responsable',
            'Garage',
            'Lieu',
            'Statut',
            'Motif',
            'Description',
            'Date début',
            'Date début probable',
            'Date fin',
            'Date fin probable',
            'Coût',
            'Durée',
            'Description maintenance'
        ];

        return $headings;
    }

    public function styles(Worksheet $sheet)
    {
        $data = $this->reportsService->getMaintenanceReport(
            $this->companyAccountId,
            $this->startDate,
            $this->endDate,
            $this->filters['vehicle_id'] ?? null
        );

        $summaryRowCount = $this->getSummaryRowCount($data);
        $headerRow = $summaryRowCount + 1;
        $dataStartRow = $headerRow + 1;
        $lastDataRow = $dataStartRow + ($data['maintenance_records']->count() ?? 0) - 1;

        return [
            // Title styles
            'A1' => [
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '1F4E79']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E7F3FF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            
            // Summary section headers
            'A8' => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1F4E79']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E7F3FF']],
            ],
            
            // Vehicles needing attention header (if exists)
            $this->getVehiclesNeedingAttentionHeaderRow($data) => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1F4E79']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E7F3FF']],
            ],
            
            // Detailed table title
            "A{$summaryRowCount}" => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1F4E79']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E7F3FF']],
            ],

            // Header row style
            $headerRow => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => '4472C4']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]
                ]
            ],

            // Data rows alternating colors
            "{$dataStartRow}:{$lastDataRow}" => [
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]
                ]
            ]
        ];
    }

    public function title(): string
    {
        return 'Maintenance ' . $this->startDate->format('d-m-Y') . ' au ' . $this->endDate->format('d-m-Y');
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

    private function getSummaryRowCount($data): int
    {
        $count = 8; // Base summary rows + top interventions header
        $count += $data['top_interventions']->count(); // Top interventions data
        $count += 1; // Empty row after top interventions
        
        if ($data['vehicles_needing_attention']->isNotEmpty()) {
            $count += 2; // Header + column headers
            $count += $data['vehicles_needing_attention']->count(); // Data rows
            $count += 1; // Empty row
        }
        
        $count += 2; // Detailed table title + empty row
        
        return $count;
    }

    private function getVehiclesNeedingAttentionHeaderRow($data): string
    {
        $baseCount = 12; // Up to after top interventions
        if ($data['vehicles_needing_attention']->isNotEmpty()) {
            return "A{$baseCount}";
        }
        return "A1"; // Fallback if not exists
    }
}
