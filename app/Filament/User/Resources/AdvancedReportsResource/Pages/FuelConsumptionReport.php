<?php

namespace App\Filament\User\Resources\AdvancedReportsResource\Pages;

use App\Filament\User\Resources\AdvancedReportsResource;
use App\Services\AdvancedReportsService;
use App\Exports\FuelConsumptionExport;
use App\Exports\AllReportsExport;
use Filament\Resources\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Actions;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Maatwebsite\Excel\Facades\Excel;

class FuelConsumptionReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.user.pages.reports.fuel-consumption';

    public ?array $data = [];
    public ?array $reportData = null;
    public int $currentPage = 1;
    public int $perPage = 10;
    public int $totalVehicles = 0;

    public function mount(): void
    {
        $this->form->fill([
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'end_date' => Carbon::now()->endOfMonth()->toDateString(),
            'vehicle_id' => null,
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
                                    
                                Forms\Components\Select::make('vehicle_id')
                                    ->label('Véhicule (optionnel)')
                                    ->placeholder('Tous les véhicules')
                                    ->options(function () {
                                        $user = Auth::user();
                                        $companyAccount = $user->companyAccount ?? null;
                                        $vehicleCategory = $companyAccount && $companyAccount->company 
                                            ? $companyAccount->company->vehicle_category 
                                            : null;
                                        
                                        $query = \App\Models\Vehicle::where('company_account_id', $user->company_account_id);
                                        
                                        // Filter by company's vehicle category if it exists
                                        if ($vehicleCategory) {
                                            $query->where('vehicle_category', $vehicleCategory);
                                        }
                                        
                                        return $query->get()
                                            ->mapWithKeys(function ($vehicle) {
                                                return [$vehicle->id => $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A'];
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
                ->icon('heroicon-o-beaker')
                ->color('success')
                ->action('generateReport'),
                
            Actions\Action::make('excel_export')
                ->label('Export Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('primary')
                ->action('exportExcel')
                ->visible(fn () => $this->reportData !== null),
                
            Actions\Action::make('global_export')
                ->label('Export Tous les Rapports')
                ->icon('heroicon-o-document-arrow-down')
                ->color('warning')
                ->action('exportAllReports')
                ->visible(fn () => $this->reportData !== null),
        ];
    }

    public function generateReport(): void
    {
        $this->validate();
        
        $user = Auth::user();
        $startDate = Carbon::parse($this->data['start_date']);
        $endDate = Carbon::parse($this->data['end_date']);
        $vehicleId = $this->data['vehicle_id'] ?? null;
        
        $service = new AdvancedReportsService();
        $this->reportData = $service->getFuelConsumptionReport(
            $user->company_account_id,
            $startDate,
            $endDate,
            $vehicleId
        );
        
        // Set up pagination
        $this->totalVehicles = count($this->reportData['vehicles']);
        $this->currentPage = 1; // Reset to first page when generating new report
        
        Notification::make()
            ->title('Rapport de consommation de carburant généré avec succès !')
            ->success()
            ->send();
    }

    public function nextPage(): void
    {
        if ($this->currentPage < $this->getTotalPages()) {
            $this->currentPage++;
        }
    }

    public function previousPage(): void
    {
        if ($this->currentPage > 1) {
            $this->currentPage--;
        }
    }

    public function goToPage(int $page): void
    {
        if ($page >= 1 && $page <= $this->getTotalPages()) {
            $this->currentPage = $page;
        }
    }

    public function getTotalPages(): int
    {
        return ceil($this->totalVehicles / $this->perPage);
    }

    public function getPaginatedVehicles(): array
    {
        if (!$this->reportData || !isset($this->reportData['vehicles'])) {
            return [];
        }

        $offset = ($this->currentPage - 1) * $this->perPage;
        return array_slice($this->reportData['vehicles'], $offset, $this->perPage);
    }

    public function getStartRecord(): int
    {
        return ($this->currentPage - 1) * $this->perPage + 1;
    }

    public function getEndRecord(): int
    {
        return min($this->currentPage * $this->perPage, $this->totalVehicles);
    }

    public function changePerPage(int $perPage): void
    {
        $this->perPage = $perPage;
        $this->currentPage = 1; // Reset to first page when changing per page
    }

    public function getTitle(): string
    {
        return 'Rapport de Consommation de Carburant';
    }

    public function getHeading(): string
    {
        return 'Consommation de Carburant';
    }

    public function getSubheading(): ?string
    {
        return 'Suivre et optimiser le premier poste de dépense';
    }

    public function exportExcel()
    {
        try {
            $user = Auth::user();
            $startDate = Carbon::parse($this->data['start_date']);
            $endDate = Carbon::parse($this->data['end_date']);
            $vehicleId = $this->data['vehicle_id'] ?? null;
            
            $service = new AdvancedReportsService();
            $export = new FuelConsumptionExport(
                $service,
                $user->company_account_id,
                $startDate,
                $endDate,
                ['vehicle_id' => $vehicleId]
            );
            
            $filename = "rapport_consommation_carburant_" . $startDate->format('Y-m-d') . "_" . $endDate->format('Y-m-d') . ".xlsx";
            
            return Excel::download($export, $filename);
            
        } catch (\Exception $e) {
            Notification::make()
                ->title('Erreur lors de l\'export Excel')
                ->body('Une erreur est survenue: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function exportAllReports()
    {
        try {
            $user = Auth::user();
            $startDate = Carbon::parse($this->data['start_date']);
            $endDate = Carbon::parse($this->data['end_date']);
            
            $service = new AdvancedReportsService();
            $export = new AllReportsExport(
                $service,
                $user->company_account_id,
                $startDate,
                $endDate,
                []
            );
            
            $filename = "tous_rapports_" . $startDate->format('Y-m-d') . "_" . $endDate->format('Y-m-d') . ".xlsx";
            
            return Excel::download($export, $filename);
            
        } catch (\Exception $e) {
            Notification::make()
                ->title('Erreur lors de l\'export global')
                ->body('Une erreur est survenue: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
}
