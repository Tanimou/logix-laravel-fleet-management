<?php

namespace App\Filament\User\Resources\AdvancedReportsResource\Pages;

use App\Filament\User\Resources\AdvancedReportsResource;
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

class DriverPerformanceReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.user.pages.reports.driver-performance';

    public ?array $data = [];
    public ?array $reportData = null;
    public int $currentPage = 1;
    public int $perPage = 10;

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
        
        Notification::make()
            ->title('Rapport de performance des conducteurs généré avec succès !')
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
}
