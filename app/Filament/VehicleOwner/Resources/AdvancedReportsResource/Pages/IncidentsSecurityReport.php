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

class IncidentsSecurityReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.vehicle-owner.pages.reports.incidents-security';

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
                ->icon('heroicon-o-shield-exclamation')
                ->color('success')
                ->action('generateReport'),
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
        $this->reportData = $service->getIncidentsSecurityReportForVehicleOwner(
            $vehicleOwner->id,
            $startDate,
            $endDate,
            $vehicleId
        );
        
        Notification::make()
            ->title('Rapport d\'incidents et sécurité généré avec succès !')
            ->success()
            ->send();
    }

    public function getTitle(): string
    {
        return 'Rapport d\'Incidents et Sécurité';
    }

    public function getHeading(): string
    {
        return 'Incidents et Sécurité';
    }

    public function getSubheading(): ?string
    {
        return 'Gérer les risques en identifiant et en suivant la résolution des incidents';
    }
}
