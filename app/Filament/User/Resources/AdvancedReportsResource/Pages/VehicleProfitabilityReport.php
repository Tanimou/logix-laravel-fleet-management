<?php

namespace App\Filament\User\Resources\AdvancedReportsResource\Pages;

use App\Filament\User\Resources\AdvancedReportsResource;
use App\Services\AdvancedReportsService;
use App\Exports\ProfitabilityExport;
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

class VehicleProfitabilityReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.user.pages.reports.vehicle-profitability';

    public ?array $data = [];
    public ?array $reportData = null;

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
                                    ->label('Véhicule')
                                    ->placeholder('Sélectionner un véhicule')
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
                                    ->searchable()
                                    ->required(),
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
                ->icon('heroicon-o-chart-pie')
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
        
        $startDate = Carbon::parse($this->data['start_date']);
        $endDate = Carbon::parse($this->data['end_date']);
        $vehicleId = $this->data['vehicle_id'];
        $perspective = 'manager'; // Always use manager perspective for user panel
        
        $service = new AdvancedReportsService();
        $this->reportData = $service->getVehicleProfitabilityReport(
            $vehicleId,
            $startDate,
            $endDate,
            $perspective
        );
        
        Notification::make()
            ->title('Rapport de rentabilité par véhicule généré avec succès !')
            ->success()
            ->send();
    }

    public function getTitle(): string
    {
        return 'Rapport de Rentabilité par Véhicule';
    }

    public function getHeading(): string
    {
        return 'Rentabilité par Véhicule';
    }

    public function getSubheading(): ?string
    {
        return 'Fournir le bilan final : un véhicule est-il profitable ?';
    }

    public function exportExcel()
    {
        try {
            $user = Auth::user();
            $startDate = Carbon::parse($this->data['start_date']);
            $endDate = Carbon::parse($this->data['end_date']);
            $vehicleId = $this->data['vehicle_id'];
            
            $service = new AdvancedReportsService();
            $export = new ProfitabilityExport(
                $service,
                $user->company_account_id,
                $startDate,
                $endDate,
                ['vehicle_id' => $vehicleId]
            );
            
            $filename = "rapport_rentabilite_vehicule_" . $startDate->format('Y-m-d') . "_" . $endDate->format('Y-m-d') . ".xlsx";
            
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
