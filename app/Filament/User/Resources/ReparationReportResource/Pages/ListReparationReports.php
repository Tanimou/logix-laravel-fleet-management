<?php

namespace App\Filament\User\Resources\ReparationReportResource\Pages;

use App\Filament\User\Resources\ReparationReportResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Carbon;

class ListReparationReports extends ListRecords
{
    protected static string $resource = ReparationReportResource::class;
    
    public $startDate;
    public $endDate;
    public $status;
    
    public function mount(): void
    {
        // Initialize the date filters before mounting the parent
        $this->startDate = request()->get('startDate', now()->startOfMonth()->format('Y-m-d'));
        $this->endDate = request()->get('endDate', now()->format('Y-m-d'));
        $this->status = request()->get('status');
        
        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('filter')
                ->form([
                    DatePicker::make('startDate')
                        ->label('Date de début')
                        ->default(fn () => $this->startDate ? Carbon::parse($this->startDate) : now()->startOfMonth())
                        ->required(),
                    
                    DatePicker::make('endDate')
                        ->label('Date de fin')
                        ->default(fn () => $this->endDate ? Carbon::parse($this->endDate) : now())
                        ->required(),
                        
                    Select::make('status')
                        ->label('Statut')
                        ->options([
                            'En attente' => 'En attente',
                            'En cours' => 'En cours',
                            'Terminé' => 'Terminé',
                        ])
                        ->default($this->status)
                        ->placeholder('Tous les statuts'),
                ])
                ->action(function (array $data): void {
                    $this->startDate = $data['startDate'];
                    $this->endDate = $data['endDate'];
                    $this->status = $data['status'] ?? null;
                    $this->tableFilters = [];
                    
                    $this->redirect(route('filament.user.resources.rapports.reparations.index', [
                        'startDate' => $this->startDate,
                        'endDate' => $this->endDate,
                        'status' => $this->status,
                    ]));
                })
                ->icon('heroicon-o-funnel')
                ->label('Filtrer'),
        ];
    }
    
    protected function getHeaderWidgets(): array
    {
        return [
            ReparationReportResource\Widgets\ReparationReportStatsOverview::class,
        ];
    }
    
    // Make sure our table query gets the filtered data
    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return ReparationReportResource::getReportQuery(
            $this->startDate,
            $this->endDate,
            $this->status
        );
    }
}
