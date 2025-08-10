<?php

namespace App\Exports;

use App\Services\AdvancedReportsService;
use App\Services\ExcelExportService;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\Exportable;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class AllReportsExport implements WithMultipleSheets
{
    use Exportable;

    private AdvancedReportsService $reportsService;
    private string $companyAccountId;
    private Carbon $startDate;
    private Carbon $endDate;
    private array $filters;

    public function __construct(AdvancedReportsService $reportsService, string $companyAccountId, Carbon $startDate, Carbon $endDate, array $filters = [])
    {
        $this->reportsService = $reportsService;
        $this->companyAccountId = $companyAccountId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $sheets = [];

        // Fleet Performance Report
        $sheets[] = new FleetPerformanceExport($this->reportsService, $this->companyAccountId, $this->startDate, $this->endDate, $this->filters);

        // Driver Performance Report
        $sheets[] = new DriverPerformanceExport($this->reportsService, $this->companyAccountId, $this->startDate, $this->endDate, $this->filters);

        // Fuel Consumption Report
        $sheets[] = new FuelConsumptionExport($this->reportsService, $this->companyAccountId, $this->startDate, $this->endDate, $this->filters);

        // Incidents & Security Report
        $sheets[] = new IncidentsSecurityExport($this->reportsService, $this->companyAccountId, $this->startDate, $this->endDate, $this->filters);

        // Maintenance Report
        $sheets[] = new MaintenanceExport($this->reportsService, $this->companyAccountId, $this->startDate, $this->endDate, $this->filters);

        // Profitability Report
        $sheets[] = new ProfitabilityExport($this->reportsService, $this->companyAccountId, $this->startDate, $this->endDate, $this->filters);

        return $sheets;
    }

    /**
     * Get report titles for the multi-sheet export
     */
    public static function getReportTitles(): array
    {
        return [
            'Performance Flotte',
            'Performance Conducteurs',
            'Consommation Carburant',
            'Incidents & Sécurité',
            'Maintenance',
            'Rentabilité'
        ];
    }

    /**
     * Get individual export class for a specific report
     */
    public static function getExportClass(string $reportType, AdvancedReportsService $reportsService, string $companyAccountId, Carbon $startDate, Carbon $endDate, array $filters = []): mixed
    {
        switch ($reportType) {
            case 'fleet-performance':
                return new FleetPerformanceExport($reportsService, $companyAccountId, $startDate, $endDate, $filters);
            case 'driver-performance':
                return new DriverPerformanceExport($reportsService, $companyAccountId, $startDate, $endDate, $filters);
            case 'fuel-consumption':
                return new FuelConsumptionExport($reportsService, $companyAccountId, $startDate, $endDate, $filters);
            case 'incidents-security':
                return new IncidentsSecurityExport($reportsService, $companyAccountId, $startDate, $endDate, $filters);
            case 'maintenance':
                return new MaintenanceExport($reportsService, $companyAccountId, $startDate, $endDate, $filters);
            case 'profitability':
                return new ProfitabilityExport($reportsService, $companyAccountId, $startDate, $endDate, $filters);
            default:
                throw new \InvalidArgumentException("Unknown report type: {$reportType}");
        }
    }
}
