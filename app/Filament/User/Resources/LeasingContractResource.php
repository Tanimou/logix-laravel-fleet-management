<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\LeasingContractResource\Pages;
use App\Models\LeasingContract;
use App\Models\CompanyAccount;
use App\Models\Vehicle;
use App\Models\VehicleOwner;
use App\Models\ContractOption;
use App\Enums\ContractTypeEnum;
use App\Enums\LocationTypeEnum;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Closure;
use Illuminate\Database\Eloquent\Model;

class LeasingContractResource extends Resource
{
    protected static ?string $model = LeasingContract::class;

    public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'heroicon-o-document-text';
        }

        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Gestion de flotte';
        }

        return null;
    }

    public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Contrats de Leasing';
        }

        // Return a default label if not LEASING to satisfy return type
        return '';
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        $company_account = CompanyAccount::find($user->company_account_id);
        $company = $company_account ? $company_account->company : null;
        return $company && $company->contract_type === ContractTypeEnum::LEASING;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('Informations de base'))
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label(__('Titre du contrat'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('vehicle_owner_id')
                            ->label('Propriétaire du véhicule')
                            ->relationship('vehicleOwner', 'owner_name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('vehicle_ids')
                            ->label(__('Véhicules'))
                            ->multiple()
                            ->options(function (?Model $record) {
                                //$ownerId= $get('vehicle_owner_id');
                                $companyAccount = Auth::user()->companyAccount;
                                if (!$companyAccount) {
                                    return [];
                                }
                                $query = Vehicle::query()->where('vehicle_category', $companyAccount->company->vehicle_category)
                                    ->where('is_active', true)
                                    ->where('company_account_id', Auth::user()->company_account_id);

                                $query->where(function ($subQuery) use ($record) {
                                    $subQuery->whereNull('leasing_contract_id');
                                    if ($record) {
                                        $subQuery->orWhere('leasing_contract_id', $record->id);
                                    }
                                });

                                return $query->pluck('plate_number', 'id');
                            })
                            ->preload()
                            ->required(),
                    ])->columns(2),

            // Contract Details Section
            Section::make('Détails du contrat')
                ->schema([
                    DatePicker::make('start_date')
                        ->label('Date de début')
                        ->required()
                        ->native(false),

                    DatePicker::make('end_date')
                        ->label('Date de fin')
                        ->required()
                        ->native(false)
                        ->afterOrEqual('start_date'),

                    Select::make('periodicity')
                        ->label('Périodicité')
                        ->options([
                            'daily' => 'Journalier',
                            'monthly' => 'Mensuel',
                            'annually' => 'Annuel',
                        ])
                        ->required(),

                    Select::make('contract_option')
                        ->label('Option de contrat')
                        ->options(ContractOption::pluck('name', 'id'))
                        ->reactive()
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            $option = ContractOption::find($get('contract_option'));
                            if (!$option) return;

                            // Set location_type based on selected option
                            $locationType = match ($option->name) {
                                'Loyer Fixe Mensuel' => LocationTypeEnum::FIXED,
                                'Loyer Variable Basé sur l\'Utilisation' => LocationTypeEnum::VARIABLE_USAGE,
                                'Loyer Basé sur un Pourcentage du Chiffre d\'Affaires généré' => LocationTypeEnum::VARIABLE_REVENUE,
                                'Loyer basé sur Chiffre d\'Affaires et Taux d\'Intérêt' => LocationTypeEnum::FINANCIAL_ADVANCE,
                                default => null,
                            };
                            $set('location_type', $locationType?->value);
                        })
                        ->required(),

                    TextInput::make('location_type')
                        ->label('Type de location')
                        ->disabled(),
                ])->columns(2),

            // Fixed Rent Section
            Section::make('Détails loyer fixe')
                ->schema([
                    TextInput::make('fixed_rent_amount')
                        ->label('Montant loyer fixe')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                ])
                ->visible(fn (Get $get): bool => $get('location_type') === LocationTypeEnum::FIXED->value),

            // Usage-based Rent Section
            Section::make('Détails loyer basé sur l\'utilisation')
                ->schema([
                    TextInput::make('base_rent_amount')
                        ->label('Montant loyer de base')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    TextInput::make('cost_per_km')
                        ->label('Coût par km')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                ])
                ->visible(fn (Get $get): bool => $get('location_type') === LocationTypeEnum::VARIABLE_USAGE->value)
                ->columns(2),

            // Revenue-based Rent Section
            Section::make('Détails loyer basé sur le CA')
                ->schema([
                    TextInput::make('revenue_percentage')
                        ->label('Taux % CA')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required(),

                    TextInput::make('minimum_guaranteed_rent')
                        ->label('Loyer minimal garanti')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                ])
                ->visible(fn (Get $get): bool => $get('location_type') === LocationTypeEnum::VARIABLE_REVENUE->value)
                ->columns(2),

            // Financial Advance Section
            Section::make('Détails avance financière')
                ->schema([
                    TextInput::make('financed_amount')
                        ->label('Montant financé')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    TextInput::make('months_count')
                        ->label('Nombre de mois')
                        ->numeric()
                        ->minValue(1)
                        ->required(),

                    TextInput::make('annual_interest_rate')
                        ->label('Taux d\'intérêt annuel (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->required(),
                ])
                ->visible(fn (Get $get): bool => $get('location_type') === LocationTypeEnum::FINANCIAL_ADVANCE->value)
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->searchable(),
                Tables\Columns\TextColumn::make('vehicles_count')
                    ->label('Véhicules')
                    ->counts('vehicles')
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('vehicleOwner.owner_name')
                    ->label('Propriétaire')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('view_vehicles')
                    ->label('Voir véhicules')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->modalHeading(fn ($record) => 'Véhicules du contrat: ' . $record->title)
                    ->modalContent(fn ($record) => view('filament.user.modals.contract-vehicles', ['contract' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer'),
            ])
            ->bulkActions([]);
    }

    public static function getEloquentQuery(): Builder
    {
        $company_account_id = CompanyAccount::where('id', Auth::user()->company_account_id)->first();
        $company = $company_account_id ? $company_account_id->company : null;
        return parent::getEloquentQuery()
            ->where('company_id', $company ? $company->id : null)
            ->withCount('vehicles');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeasingContracts::route('/'),
            'edit' => Pages\EditLeasingContract::route('/{record}/edit'),
            'create' => Pages\CreateLeasingContract::route('/create'),
        ];
    }
}
