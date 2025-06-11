<?php

namespace App\Filament\User\Resources\DriverPaymentReportResource\Pages;

use App\Filament\User\Resources\DriverPaymentReportResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\Driver;

class ListDriverPaymentReports extends ListRecords
{
    protected static string $resource = DriverPaymentReportResource::class;
    
    public $startDate;
    public $endDate;
    public $driver_id;
    public $status;

    
    public function mount(): void
    {
        // Initialize the date filters before mounting the parent
        $this->startDate = request()->get('startDate', now()->startOfMonth()->format('Y-m-d'));
        $this->endDate = request()->get('endDate', now()->format('Y-m-d'));
        $this->driver_id = request()->get('driver_id');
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
                        
                    Select::make('driver_id')
                        ->label('Conducteur')
                        ->options(fn () => Driver::where('company_account_id', Auth::user()->company_account_id)
                            ->pluck('full_name', 'id'))
                        ->default($this->driver_id)
                        ->searchable()
                        ->placeholder('Tous les conducteurs'),
                        
                    Select::make('status')
                        ->label('Statut')
                        ->options([
                            'completed' => 'Payé',
                            'pending' => 'En attente',
                            'failed' => 'Echoué'
                        ])
                        ->default($this->status)
                        ->placeholder('Tous les statuts'),
                ])
                ->action(function (array $data): void {
                    $this->startDate = $data['startDate'];
                    $this->endDate = $data['endDate'];
                    $this->driver_id = $data['driver_id'] ?? null;
                    $this->status = $data['status'] ?? null;
                    
                    $this->redirect(route('filament.user.resources.rapports.versements.index', [
                        'startDate' => $this->startDate,
                        'endDate' => $this->endDate,
                        'driver_id' => $this->driver_id,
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
            DriverPaymentReportResource\Widgets\DriverPaymentReportStatsOverview::class,
        ];
    }
    
    // Make sure our table query gets the filtered data
    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return DriverPaymentReportResource::getReportQuery(
            $this->startDate,
            $this->endDate,
            $this->driver_id,
            $this->status
            )->with(['driver','vehicle']);
    }
    
}
