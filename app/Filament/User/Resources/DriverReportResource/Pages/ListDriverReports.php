<?php

namespace App\Filament\User\Resources\DriverReportResource\Pages;

use App\Filament\User\Resources\DriverReportResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use App\Models\Driver;
use App\Models\Vehicle;

class ListDriverReports extends ListRecords
{
    protected static string $resource = DriverReportResource::class;

    /* Filter state kept inside this Livewire component */
    public string  $startDate;
    public string  $endDate;
    public ?string $driver_id;
    public ?string $vehicle_id;

    public function mount(): void
    {
        $this->startDate  = request('startDate', now()->startOfMonth()->toDateString());
        $this->endDate    = request('endDate',   now()->toDateString());
        $this->driver_id  = request('driver_id');
        $this->vehicle_id = request('vehicle_id');

        parent::mount();   // must be last
    }

    /* -------------------------------------------------------------------- */
    /*  Header filter button                                                */
    /* -------------------------------------------------------------------- */
    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('filter')
                ->label('Filtrer')
                ->icon('heroicon-o-funnel')
                ->form([
                    DatePicker::make('startDate')
                        ->label('Date de début')
                        ->default(fn () => Carbon::parse($this->startDate))
                        ->required(),

                    DatePicker::make('endDate')
                        ->label('Date de fin')
                        ->default(fn () => Carbon::parse($this->endDate))
                        ->required(),

                    Select::make('driver_id')
                        ->label('Conducteur')
                        ->options(fn () => Driver::where('company_account_id', Auth::user()->company_account_id)
                            ->pluck('full_name', 'id'))
                        //->default($this->driver_id)
                        ->searchable()
                        ->placeholder('Tous les conducteurs'),

                    Select::make('vehicle_id')
                        ->label('Véhicule')
                        ->options(fn () => Vehicle::where('company_account_id', Auth::user()->company_account_id)
                            ->pluck('plate_number', 'id'))
                        //->default($this->vehicle_id)
                        ->searchable()
                        ->placeholder('Tous les véhicules'),
                ])
                ->action(function (array $data): void {
                    // update our public properties
                    $this->startDate  = $data['startDate'];
                    $this->endDate    = $data['endDate'];
                    $this->driver_id  = $data['driver_id']  ?? null;
                    $this->vehicle_id = $data['vehicle_id'] ?? null;

                    // full page reload keeps URL share-able
                    $this->redirect(route(
                        'filament.user.resources.rapports.conducteurs.index',
                        array_filter([
                            'startDate'  => $this->startDate,
                            'endDate'    => $this->endDate,
                            'driver_id'  => $this->driver_id,
                            'vehicle_id' => $this->vehicle_id,
                        ])
                    ));
                }),
        ];
    }

    /* -------------------------------------------------------------------- */
    /*  When table filters change (Livewire) → notify stats widget          */
    /* -------------------------------------------------------------------- */
    protected function applyFilters(): void
    {
        parent::applyFilters();

        $this->dispatch('driver-report-filters-updated', [
            'startDate'  => $this->startDate,
            'endDate'    => $this->endDate,
            'driverId'   => $this->driver_id,
            'vehicleId'  => $this->vehicle_id,
        ]);
    }

    /* -------------------------------------------------------------------- */
    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\User\Resources\DriverReportResource\Widgets\DriverReportStatsOverview::class,
        ];
    }
    
    // Make sure our table query gets the filtered data
    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return DriverReportResource::getReportQuery(
            $this->startDate,
            $this->endDate,
            $this->driver_id,
            $this->vehicle_id
        );
    }
}
