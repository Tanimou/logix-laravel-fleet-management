<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\LeasingContractAlertsResource\Pages;
use App\Models\CompanyAccountSettings;
use App\Models\CompanyAccount;
use App\Enums\ContractTypeEnum;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\{Section, Select, Checkbox, Hidden};
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class LeasingContractAlertsResource extends Resource
{
    protected static ?string $model = CompanyAccountSettings::class;
    

    public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'heroicon-o-bell-alert';
        }

        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Paramètres';
        }

        return null;
    }

    public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Gestion des alertes de contrats de leasing';
        }

        // Return a default label if not LEASING to satisfy return type
        return '';
    }
    public static function getModelLabel(): string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Alerte de contrat de leasing';
        }

        // Return a default label if not LEASING to satisfy return type
        return '';
    }
    public static function getPluralModelLabel(): string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Alertes de contrats de leasing';
        }

        // Return a default label if not LEASING to satisfy return type
        return '';
    }
    public static function getNavigationSort(): ?int
    {
        return 10; // Default sort order for this resource
    }
    public static function canViewAny(): bool
    {
        $user = Auth::user();
        $company_account = CompanyAccount::find($user->company_account_id);
        $company = $company_account ? $company_account->company : null;
        return $company && $company->contract_type === ContractTypeEnum::LEASING;
    }
    
    /**
     * Check if current user can access this resource.
     */

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Hidden field for company_account_id (automatically set to the user's company)
                Hidden::make('company_account_id')
                    ->default(fn () => Auth::user()->company_account_id),
                    
                Section::make('Configuration des alertes de contrats de leasing')
                    ->description('Configurez la fréquence de notification pour les échéances de vos contrats de leasing')
                    ->schema([
                        Checkbox::make('leasing_alerts_enabled')
                            ->label('M\'avertir des échéanches de contrat de leasing')
                            ->default(false)
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if (!$state) {
                                    $set('leasing_alert_frequency', null);
                                }
                            }),
                            
                        Select::make('leasing_alert_frequency')
                            ->label('Fréquence des alertes')
                            ->options([
                                'monthly' => 'Chaque mois',
                                'bimonthly' => 'Chaque 2 mois',
                                'quarterly' => 'Chaque 3 mois',
                            ])
                            ->default('monthly')
                            ->visible(fn ($get) => $get('leasing_alerts_enabled'))
                            ->required(fn ($get) => $get('leasing_alerts_enabled'))
                            ->placeholder('Sélectionnez la fréquence')
                            ->helperText('Détermine à quelle fréquence vous recevrez les notifications d\'échéances.')
                    ])
                    ->columns(1)
            ]);
    }

    public static function table(Table $table): Table
    {
        // This resource doesn't need a table view
        return $table
            ->columns([])
            ->filters([])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageLeasingContractAlerts::route('/'),
        ];
    }
    
    /**
     * Get the current settings record for the authenticated user.
     */
    public static function getSettingsRecord()
    {
        $user = Auth::user();
        if (!$user || !$user->company_account_id) {
            return null;
        }

        return CompanyAccountSettings::firstOrCreate([
            'company_account_id' => $user->company_account_id
        ], [
            'settings' => [],
            'dashboard_params' => []
        ]);
    }
}
