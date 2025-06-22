<?php

namespace App\Filament\User\Resources\TripDataReportResource\Pages;

use App\Filament\User\Resources\TripDataReportResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Vehicle;
use App\Models\TripVendorCompany;

class ListTripDataReports extends ListRecords
{
    protected static string $resource = TripDataReportResource::class;

    /* ───────────  valeurs des filtres (query-string)  ─────────── */

    public string $startDate;
    public string $endDate;
    public $vehicle = null;
    public $vendor  = null;
    public $status    = null;

    /* ───────────  init des filtres depuis la query-string  ─────── */

    public function mount(): void
    {
        $this->startDate  = request()->get('startDate', now()->startOfMonth()->toDateString());
        $this->endDate    = request()->get('endDate',   now()->toDateString());
        $this->vehicle = request()->get('vehicle');
        $this->vendor  = request()->get('vendor');
        $this->status     = request()->get('status');

        parent::mount();
    }

    /* ───────────  Action « Filtrer » (modal)  ─────────── */

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('filter')
                ->icon('heroicon-o-funnel')
                ->label('Filtrer')
                ->modalHeading('Filtrer les rapports de trajets')
                ->form([
                    DatePicker::make('startDate')
                        ->label('Date de début')
                        ->default(fn () => Carbon::parse($this->startDate))
                        ->required(),

                    DatePicker::make('endDate')
                        ->label('Date de fin')
                        ->default(fn () => Carbon::parse($this->endDate))
                        ->required(),

                    Select::make('vehicle')
                        ->label('Véhicule')
                        ->options(fn () =>
                            Vehicle::where('company_account_id', Auth::user()->company_account_id)
                                ->pluck('plate_number', 'id')
                        )
                        //->default($this->vehicle_id)
                        ->searchable()
                        ->placeholder('Tous les véhicules'),

                    Select::make('vendor')
                        ->label('Plateforme')
                        ->options(fn () => TripVendorCompany::pluck('name', 'id'))
                        //->default($this->vendor_id)
                        ->searchable()
                        ->placeholder('Toutes les plateformes'),

                    Select::make('status')
                        ->label('Statut')
                        ->options([
                            'completed' => 'Terminé',
                            'pending'   => 'En attente',
                            'cancelled' => 'Annulé',
                        ])
                        ->default($this->status)
                        ->placeholder('Tous les statuts'),
                ])
                ->action(function (array $data): void {
                    // persiste les filtres et recharge la page avec query-string
                    $this->startDate  = $data['startDate'];
                    $this->endDate    = $data['endDate'];
                    $this->vehicle    = $data['vehicle'] ?? null;
                    $this->vendor     = $data['vendor']  ?? null;
                    $this->status     = $data['status']  ?? null;

                    // vide la table puis redirige (AJAX safe)
                    $this->tableFilters = [];

                    $this->redirect(route(
                        'filament.user.resources.rapports.trajets.index',
                        [
                            'startDate'  => $this->startDate,
                            'endDate'    => $this->endDate,
                            'vehicle'   => $this->vehicle,
                            'vendor'  => $this->vendor,
                            'status'     => $this->status,
                        ]
                    ));
                }),
        ];
    }

    /* ───────────  rafraîchir le widget Stats quand filtres changent  ─── */

    protected function applyFilters(): void
    {
        parent::applyFilters();
        $this->dispatch('trip-data-report-filters-updated');
    }

    /* ───────────  Widgets header  ─────────── */

    protected function getHeaderWidgets(): array
    {
        return [
            TripDataReportResource\Widgets\TripDataReportStatsOverview::class,
        ];
    }

    /* ───────────  Table query avec filtres actifs  ─────────── */

    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return TripDataReportResource::getReportQuery(
            $this->startDate,
            $this->endDate,
            $this->vehicle,
            $this->vendor,
            $this->status,
        );
    }
}
