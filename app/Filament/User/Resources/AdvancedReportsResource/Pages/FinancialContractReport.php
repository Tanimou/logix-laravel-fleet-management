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

class FinancialContractReport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = AdvancedReportsResource::class;
    protected static string $view = 'filament.user.pages.reports.financial-contract';

    public ?array $data = [];
    public ?array $reportData = null;

    public function mount(): void
    {
        // Check if user has access to financial contract reports
        $user = Auth::user();
        $companyAccount = $user->companyAccount ?? null;
        $contractType = $companyAccount && $companyAccount->company 
            ? $companyAccount->company->contract_type 
            : null;

        if ($contractType !== \App\Enums\ContractTypeEnum::LEASING) {
            Notification::make()
                ->title('Accès refusé')
                ->body('Les rapports financiers par contrat ne sont disponibles que pour les entreprises avec des contrats de location.')
                ->danger()
                ->send();
                
            abort(403, 'Accès refusé - Contrat de location requis');
        }

        $this->form->fill([
            'start_date' => Carbon::now()->startOfMonth()->toDateString(),
            'end_date' => Carbon::now()->endOfMonth()->toDateString(),
            'leasing_contract_id' => null,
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
                                    
                                Forms\Components\Select::make('leasing_contract_id')
                                    ->label('Contrat de Leasing')
                                    ->placeholder('Sélectionner un contrat de leasing')
                                    ->options(function () {
                                        return \App\Models\LeasingContract::whereHas('vehicles', function ($query) {
                                            $query->where('company_account_id', Auth::user()->company_account_id)
                                                ->where('vehicle_category', Auth::user()->companyAccount->company->vehicle_category); // Only leasing contracts
                                        })
                                        ->get()
                                        ->mapWithKeys(function ($contract) {
                                            return [$contract->id => $contract->title];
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
                ->icon('heroicon-o-currency-dollar')
                ->color('success')
                ->action('generateReport'),
        ];
    }

    public function generateReport(): void
    {
        $this->validate();
        
        $startDate = Carbon::parse($this->data['start_date']);
        $endDate = Carbon::parse($this->data['end_date']);
        $leasingContractId = $this->data['leasing_contract_id'];
        
        $service = new AdvancedReportsService();
        $this->reportData = $service->getFinancialContractReport(
            $leasingContractId,
            $startDate,
            $endDate
        );
        
        Notification::make()
            ->title('Rapport financier généré avec succès !')
            ->success()
            ->send();
    }

    public function getTitle(): string
    {
        return 'Rapport Financier ';
    }

    public function getHeading(): string
    {
        return 'Financier ';
    }

    public function getSubheading(): ?string
    {
        return 'Assurer une transparence financière totale en fonction du modèle contractuel';
    }
}
