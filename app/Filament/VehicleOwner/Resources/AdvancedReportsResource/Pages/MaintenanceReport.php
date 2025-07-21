<?php

namespace App\Filament\VehicleOwner\Resources\AdvancedReportsResource\Pages;

use App\Filament\VehicleOwner\Resources\AdvancedReportsResource;
use App\Services\AdvancedReportsService;
use Filament\Resources\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Actions;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;

class MaintenanceReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.vehicle-owner.pages.reports.maintenance';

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
                                    ->label('Véhicule (optionnel)')
                                    ->placeholder('Tous les véhicules')
                                    ->options(function () {
                                        $vehicleOwner = Auth::guard('vehicleowner')->user(); // This is a VehicleOwner instance
                                        
                                        // Filter vehicles by the authenticated vehicle owner
                                        $query = \App\Models\Vehicle::where('vehicle_owner', $vehicleOwner->id);
                                        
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
                ->icon('heroicon-o-wrench-screwdriver')
                ->color('success')
                ->action('generateReport'),
                
            Actions\Action::make('export_pdf')
                ->label('Exporter PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->visible(fn () => $this->reportData !== null)
                ->action('exportPdf'),
        ];
    }

    public function generateReport(): void
    {
        $this->validate();
        
        $vehicleOwner = Auth::guard('vehicleowner')->user(); // This is a VehicleOwner instance
        $startDate = Carbon::parse($this->data['start_date']);
        $endDate = Carbon::parse($this->data['end_date']);
        $vehicleId = $this->data['vehicle_id'] ?? null;
        
        $service = new AdvancedReportsService();
        $this->reportData = $service->getMaintenanceReportForVehicleOwner(
            $vehicleOwner->id,
            $startDate,
            $endDate,
            $vehicleId
        );
        
        Notification::make()
            ->title('Rapport de maintenance généré avec succès !')
            ->success()
            ->send();
    }

    public function exportPdf(): void
    {
        Notification::make()
            ->title('Export PDF en cours de développement...')
            ->info()
            ->send();
    }

    public function getTitle(): string
    {
        return 'Rapport de Maintenance';
    }

    public function getHeading(): string
    {
        return 'Rapport de Maintenance';
    }

    public function getSubheading(): ?string
    {
        return 'Maîtriser les coûts de maintenance et maximiser la disponibilité des véhicules';
    }
}
