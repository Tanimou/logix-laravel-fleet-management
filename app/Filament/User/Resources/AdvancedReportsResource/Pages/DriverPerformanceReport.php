<?php

namespace App\Filament\User\Resources\AdvancedReportsResource\Pages;

use App\Filament\User\Resources\AdvancedReportsResource;
use App\Services\AdvancedReportsService;
use App\Exports\DriverPerformanceExport;
use App\Exports\AllReportsExport;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Resources\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Actions;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;

class DriverPerformanceReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.user.pages.reports.driver-performance';

    public ?array $data = [];
    public ?array $reportData = null;
    public int $currentPage = 1;
    public int $perPage = 10;
    public int $alertsCurrentPage = 1;
    public int $alertsPerPage = 10;

    public function mount(): void
    {
        $this->form->fill([
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'end_date' => Carbon::now()->endOfMonth()->toDateString(),
            'driver_id' => null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Paramètres du Rapport')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\DatePicker::make('start_date')
                                    ->label('Date de début')
                                    ->required()
                                    ->default(Carbon::now()->startOfMonth()),
                                    
                                Forms\Components\DatePicker::make('end_date')
                                    ->label('Date de fin')
                                    ->required()
                                    ->default(Carbon::now()->endOfMonth()),
                                    
                                Forms\Components\Select::make('driver_id')
                                    ->label('Conducteur (optionnel)')
                                    ->placeholder('Tous les conducteurs')
                                    ->options(function () {
                                        return \Illuminate\Support\Facades\DB::table('driver')
                                            ->where('company_account_id', Auth::user()->company_account_id)
                                            ->get()
                                            ->mapWithKeys(function ($driver) {
                                                return [$driver->id => $driver->full_name];
                                            });
                                    })
                                    ->searchable(),
                            ]),
                    ])
                    ->collapsible(),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate_report')
                ->label('Générer le Rapport')
                ->icon('heroicon-o-users')
                ->color('success')
                ->action('generateReport'),
                
            Actions\Action::make('export_excel')
                ->label('Exporter Excel')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->visible(fn () => $this->reportData !== null)
                ->action('exportExcel'),
                
            
        ];
    }

    public function generateReport(): void
    {
        $this->validate();
        
        $user = Auth::user();
        $startDate = Carbon::parse($this->data['start_date']);
        $endDate = Carbon::parse($this->data['end_date']);
        $driverId = $this->data['driver_id'] ?? null;
        
        $service = new AdvancedReportsService();
        $this->reportData = $service->getDriverPerformanceReport(
            $user->company_account_id,
            $startDate,
            $endDate,
            $driverId
        );
        
        // Réinitialiser la pagination
        $this->currentPage = 1;
        $this->alertsCurrentPage = 1;
        
        Notification::make()
            ->title('Rapport de performance des conducteurs généré avec succès !')
            ->success()
            ->send();
    }

    public function exportExcel()
    {
        try {
            $user = Auth::user();
            $startDate = Carbon::parse($this->data['start_date']);
            $endDate = Carbon::parse($this->data['end_date']);
            $driverId = $this->data['driver_id'] ?? null;
            
            $service = new AdvancedReportsService();
            $export = new DriverPerformanceExport(
                $service,
                $user->company_account_id,
                $startDate,
                $endDate,
                ['driver_id' => $driverId]
            );
            
            $filename = "rapport_performance_conducteurs_" . $startDate->format('Y-m-d') . "_" . $endDate->format('Y-m-d') . ".xlsx";
            
            return Excel::download($export, $filename);
            
        } catch (\Exception $e) {
            Notification::make()
                ->title('Erreur lors de l\'export Excel')
                ->body('Une erreur est survenue: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    

    public function getTitle(): string
    {
        return 'Rapport de Performance des Conducteurs';
    }

    public function getHeading(): string
    {
        return 'Performance des Conducteurs';
    }

    public function getSubheading(): ?string
    {
        return 'Évaluer la performance des conducteurs sur des critères objectifs';
    }

    public function getPaginatedDrivers(): array
    {
        if (!$this->reportData || !isset($this->reportData['drivers'])) {
            return [];
        }

        $drivers = $this->reportData['drivers'];
        $offset = ($this->currentPage - 1) * $this->perPage;
        
        return array_slice($drivers, $offset, $this->perPage);
    }

    public function getTotalPages(): int
    {
        if (!$this->reportData || !isset($this->reportData['drivers'])) {
            return 1;
        }

        return ceil(count($this->reportData['drivers']) / $this->perPage);
    }

    public function previousPage(): void
    {
        if ($this->currentPage > 1) {
            $this->currentPage--;
        }
    }

    public function nextPage(): void
    {
        if ($this->currentPage < $this->getTotalPages()) {
            $this->currentPage++;
        }
    }

    public function goToPage(int $page): void
    {
        if ($page >= 1 && $page <= $this->getTotalPages()) {
            $this->currentPage = $page;
        }
    }

    public function hasDrivers(): bool
    {
        return $this->reportData && isset($this->reportData['drivers']) && count($this->reportData['drivers']) > 0;
    }

    // Methods for incident alerts table
    public function getIncidentAlertsData(): array
    {
        if (!$this->reportData || !isset($this->reportData['drivers'])) {
            return [];
        }

        $user = Auth::user();
        $startDate = Carbon::parse($this->data['start_date']);
        $endDate = Carbon::parse($this->data['end_date']);
        $driverId = $this->data['driver_id'] ?? null;

        // Build query for incident alerts with proper company filtering
        $query = \App\Models\IncidentAlert::with(['driver', 'vehicle'])
            ->where('company_account_id', $user->company_account_id)
            ->whereBetween('alert_date', [$startDate, $endDate])
            ->whereHas('driver', function ($q) use ($user) {
                $q->where('company_account_id', $user->company_account_id);
            });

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
            if ($alert->driver && $alert->driver->company_account_id !== $user->company_account_id) {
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

    public function getPaginatedAlertsData(): array
    {
        $alertsData = $this->getIncidentAlertsData();
        $offset = ($this->alertsCurrentPage - 1) * $this->alertsPerPage;
        
        return array_slice($alertsData, $offset, $this->alertsPerPage, true);
    }

    public function getAlertsTotalPages(): int
    {
        $alertsData = $this->getIncidentAlertsData();
        return ceil(count($alertsData) / $this->alertsPerPage);
    }

    public function previousAlertsPage(): void
    {
        if ($this->alertsCurrentPage > 1) {
            $this->alertsCurrentPage--;
        }
    }

    public function nextAlertsPage(): void
    {
        if ($this->alertsCurrentPage < $this->getAlertsTotalPages()) {
            $this->alertsCurrentPage++;
        }
    }

    public function goToAlertsPage(int $page): void
    {
        if ($page >= 1 && $page <= $this->getAlertsTotalPages()) {
            $this->alertsCurrentPage = $page;
        }
    }

    public function hasIncidentAlerts(): bool
    {
        $alertsData = $this->getIncidentAlertsData();
        return count($alertsData) > 0;
    }
}
