<?php

namespace App\Filament\User\Resources\AdvancedReportsResource\Pages;

use App\Filament\User\Resources\AdvancedReportsResource;
use App\Services\AdvancedReportsService;
use App\Exports\FleetPerformanceExport;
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

class FleetPerformanceReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.user.pages.reports.fleet-performance';

    public ?array $data = [];
    public ?array $reportData = null;
    public int $currentPage = 1;
    public int $perPage = 10;

    public function mount(): void
    {
        $this->form->fill([
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'end_date' => Carbon::now()->endOfMonth()->toDateString(),
        ]);
        
        // Get page from query parameters
        $this->currentPage = (int) request()->query('page', 1);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Paramètres du Rapport')
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\DatePicker::make('start_date')
                                    ->label('Date de début')
                                    ->required()
                                    ->default(Carbon::now()->startOfMonth()),
                                    
                                Forms\Components\DatePicker::make('end_date')
                                    ->label('Date de fin')
                                    ->required()
                                    ->default(Carbon::now()->endOfMonth()),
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
                ->icon('heroicon-o-chart-bar')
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
        
        $service = new AdvancedReportsService();
        $this->reportData = $service->getFleetPerformanceReport(
            $user->company_account_id,
            $startDate,
            $endDate,
            [
                'page' => $this->currentPage,
                'per_page' => $this->perPage
            ]
        );
        
        Notification::make()
            ->title('Rapport généré avec succès !')
            ->success()
            ->send();
    }

    public function goToPage(int $page): void
    {
        $this->currentPage = $page;
        $this->generateReport();
    }

    public function previousPage(): void
    {
        if ($this->currentPage > 1) {
            $this->currentPage--;
            $this->generateReport();
        }
    }

    public function nextPage(): void
    {
        if ($this->reportData && isset($this->reportData['pagination'])) {
            $totalPages = $this->reportData['pagination']['total_pages'];
            if ($this->currentPage < $totalPages) {
                $this->currentPage++;
                $this->generateReport();
            }
        }
    }

    public function exportExcel()
    {
        try {
            $user = Auth::user();
            $startDate = Carbon::parse($this->data['start_date']);
            $endDate = Carbon::parse($this->data['end_date']);
            
            $service = new AdvancedReportsService();
            $export = new FleetPerformanceExport(
                $service,
                $user->company_account_id,
                $startDate,
                $endDate,
                []
            );
            
            $filename = "rapport_performance_flotte_" . $startDate->format('Y-m-d') . "_" . $endDate->format('Y-m-d') . ".xlsx";
            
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
        return 'Rapport de Performance de la Flotte';
    }

    public function getHeading(): string
    {
        return 'Performance de la Flotte';
    }

    public function getSubheading(): ?string
    {
        return 'Vue d\'ensemble de l\'activité opérationnelle et des revenus';
    }
}
