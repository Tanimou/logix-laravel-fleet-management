<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\VehicleContractResource\Pages;
use App\Models\VehicleContract;
use App\Models\CompanyAccount;
use App\Models\Vehicle;
use App\Models\Fleet;
use App\Services\LoggingService;
use App\Services\VehicleAvailabilityService;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use App\Enums\ContractTypeEnum;

class VehicleContractResource extends Resource
{
    protected static ?string $model = VehicleContract::class;

    public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 'heroicon-o-document-text';
        }

        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 'Gestion de flotte';
        }

        return null;
    }

    public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 'Contrats de véhicules';
        }

        // Return a default label if not MANAGEMENT to satisfy return type
        return '';
    }

    public static function getNavigationSort(): ?int
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::MANAGEMENT) {
            return 1;
        }

        return null;
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        $company_account = CompanyAccount::find($user->company_account_id);
        $company = $company_account ? $company_account->company : null;

        if (!$company) {
            return false;
        }

        return $company->contract_type === ContractTypeEnum::MANAGEMENT;
    }

    public static function getPluralModelLabel(): string
    {
        return 'Contrat de véhicule';
    }
    
    public static function form(Form $form): Form
    {
        return $form->schema([
            Tabs::make('Contract Tabs')
                ->tabs([
                    Tab::make('Détails du contrat')
                        ->icon('heroicon-o-document-text')
                        ->schema([
                            Section::make()
                                ->schema([
                                    Grid::make(2)
                                        ->schema([
                                            TextInput::make('title')
                                                ->label('Titre du contrat')
                                                ->required()
                                                ->maxLength(255),

                                            DatePicker::make('contract_start_date')
                                                ->label('Date de début')
                                                ->required()
                                                ->default(now())
                                                ->beforeOrEqual('contract_end_date'),

                                            DatePicker::make('contract_end_date')
                                                ->label('Date de fin')
                                                ->required()
                                                ->afterOrEqual('contract_start_date')
                                                ->default(now()->addYear()),
                                        ]),
                                ]),
                        ]),

                    Tab::make('Détails financiers')
                        ->icon('heroicon-o-currency-dollar')
                        ->visible(fn () => Auth::user()->is_super_user)
                        ->schema([
                            Section::make()
                                ->schema([
                                    Grid::make(2)
                                        ->schema([
                                            TextInput::make('minimum_amount')
                                                ->label('Montant minimum')
                                                ->numeric()
                                                ->minValue(0)
                                                ->visible(fn () => Auth::user()->is_super_user)
                                                ->required(fn () => Auth::user()->is_super_user),

                                            TextInput::make('maximum_amount')
                                                ->label('Montant maximum')
                                                ->numeric()
                                                ->minValue(fn (callable $get) => $get('minimum_amount') ?: 0)
                                                ->visible(fn () => Auth::user()->is_super_user)
                                                ->required(fn () => Auth::user()->is_super_user),
                                                
                                        ]),
                                ]),
                        ]),

                    Tab::make('Affectation de véhicule')
                        ->icon('heroicon-o-truck')
                        ->schema([
                            Section::make()
                                ->schema([
                                    Checkbox::make('select_all_vehicles')
                                        ->label('Sélectionner tous les véhicules')
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $set, $record) {
                                            if ($state) {
                                                // Get current contract ID if editing
                                                $currentContractId = $record?->id;
                                                Log::info('Current Contract ID:', ['id' => $currentContractId]);
                                                // Get all available vehicles
                                                $availableVehicles = VehicleAvailabilityService::getAvailableVehicles($currentContractId);
                                                $allVehicleIds = $availableVehicles->pluck('id')->toArray();
                                                
                                                $set('selected_vehicles', $allVehicleIds);
                                            } else {
                                                // If unchecked, clear selection
                                                $set('selected_vehicles', []);
                                            }
                                        })
                                        ->dehydrated(false), // Don't save this field to the database

                                    Select::make('selected_vehicles')
                                        ->label('Sélectionner des véhicules')
                                        ->multiple()
                                        ->required()
                                        ->searchable()
                                        ->preload()
                                        ->getOptionLabelsUsing(function ($values) {
                                            return VehicleAvailabilityService::getVehicleOptionLabels($values);
                                        })
                                        ->options(function ($record) {
                                            // Get current contract ID if editing
                                            $currentContractId = $record?->id;
                                            Log::info('Current Contract ID:', ['id' => $currentContractId]);

                                            return VehicleAvailabilityService::getAvailableVehicleOptions($currentContractId);
                                        })
                                        ->live()
                                        ->afterStateUpdated(function ($state, callable $set) {
                                            // Update the select all checkbox state based on selection
                                            if (empty($state)) {
                                                $set('select_all_vehicles', false);
                                            }
                                        }),
                                ]),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('contract_start_date')
                    ->label('Date de début')
                    ->date()
                    ->sortable(),

                TextColumn::make('contract_end_date')
                    ->label('Date de fin')
                    ->date()
                    ->sortable(),
                    
                TextColumn::make('minimum_amount')
                    ->label('Montant minimum')
                    ->money('XOF')
                    ->visible(fn () => Auth::user()->is_super_user),

                TextColumn::make('maximum_amount')
                    ->label('Montant maximum')
                    ->money('XOF')
                    ->visible(fn () => Auth::user()->is_super_user),

                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'draft' => 'Draft',
                        'expired' => 'Expired',
                        default => ucfirst($state),
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        'draft' => 'info',
                        'expired' => 'gray',
                        default => 'warning',
                    }),
                
                TextColumn::make('vehicle_count')
                    ->label('Vehicules')
                    ->getStateUsing(function ($record) {
                        $fleet = Fleet::where('vehicle_contract_id', $record->id)->first();
                        return $fleet ? count($fleet->vehicle_ids) : 0;
                    }),

                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'draft' => 'Brouillon',
                        'expired' => 'Expiré',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                
                Action::make('view_vehicles')
                    ->label('Voir les véhicules')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->modalHeading(fn (VehicleContract $record) => "Véhicules dans le contrat : {$record->title}")
                    ->modalContent(function (VehicleContract $record) {
                        $fleet = Fleet::where('vehicle_contract_id', $record->id)->first();
                        if (!$fleet || empty($fleet->vehicle_ids)) {
                            return new HtmlString('<div class="p-4 rounded bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">Aucun véhicule affecté à ce contrat.</div>');
                        }
                        
                        $vehicles = Vehicle::whereIn('id', $fleet->vehicle_ids)->get();
                        
                        $html = '<div class="space-y-2">';
                        foreach ($vehicles as $vehicle) {
                            $plateNumber = $vehicle->plate_number === 'PNP' 
                                ? $vehicle->temporary_plate_number 
                                : $vehicle->plate_number;
                                
                            $html .= '<div class="p-2 rounded flex justify-between items-center bg-gray-100 dark:bg-gray-700">';
                            $html .= '<div class="flex items-center">';
                            $html .= '<div class="text-primary-600 dark:text-primary-400 mr-2"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="h-5 w-5 fill-current"><path d="M8.965 18a3.5 3.5 0 01-6.93 0H1V6a1 1 0 011-1h5.001c.304 0 .591.138.782.375l2.419 3h10.798a1 1 0 011 1V18h-1.035a3.5 3.5 0 01-6.93 0H8.965zM4.5 16a2 2 0 100 4 2 2 0 000-4zm14 0a2 2 0 100 4 2 2 0 000-4z"/></svg></div>';
                            $html .= '<span class="text-gray-900 dark:text-gray-100">' . htmlspecialchars($plateNumber) . '</span>';
                            $html .= '</div>';
                            
                            // Vehicle type and brand if available
                            if ($vehicle->vehicleType || $vehicle->vehicleBrand) {
                                $html .= '<div class="text-sm text-gray-500 dark:text-gray-400">';
                                if ($vehicle->vehicleType) {
                                    $html .= htmlspecialchars($vehicle->vehicleType->name);
                                }
                                if ($vehicle->vehicleBrand) {
                                    $html .= $vehicle->vehicleType ? ' - ' : '';
                                    $html .= htmlspecialchars($vehicle->vehicleBrand->name);
                                }
                                $html .= '</div>';
                            }
                            
                            $html .= '</div>';
                        }
                        $html .= '</div>';
                        
                        return new HtmlString($html);
                    })
                    ->modalSubmitAction(false),
                    
                Action::make('toggle_status')
                    ->label(fn (VehicleContract $record) => $record->status === 'active' ? 'Désactiver' : 'Activer')
                    ->icon(fn (VehicleContract $record) => $record->status === 'active' ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn (VehicleContract $record) => $record->status === 'active' ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(function (VehicleContract $record) {
                        $user = Auth::user();
                        
                        // Check if expired
                        if ($record->status === 'expired') {
                            return false;
                        }
                        
                        // Super users can always toggle
                        if ($user->is_super_user) {
                            return true;
                        }
                        
                        // Check if user has admin permission in their profile
                        if ($user->profile && $user->profile->permissions) {
                            foreach ($user->profile->permissions as $permission) {
                                if (($permission['permission'] ?? '') === 'admin') {
                                    return true;
                                }
                            }
                        }
                        
                        return false;
                    })
                    ->action(function (VehicleContract $record) {
                        $user = Auth::user();
                        $oldStatus = $record->status;
                        
                        // Check if min/max amounts are set for activation
                        if ($record->status !== 'active' && (!$record->minimum_amount || !$record->maximum_amount)) {
                            // If not, show error
                            // Filament notification here
                            return;
                        }
                        
                        // Save the record before changes for logging
                        $before = $record->toArray();
                        
                        // Toggle status
                        $newStatus = $record->status === 'active' ? 'inactive' : 'active';
                        $record->status = $newStatus;
                        $record->save();
                        
                        // Save the record after changes for logging
                        $after = $record->toArray();
                        
                        // Create log entry
                        $action = 'update';
                        $description = "L'utilisateur {$user->full_name} a changé le statut du contrat {$record->title} de '{$oldStatus}' à '{$newStatus}'";
                        
                        LoggingService::logAction(
                            $user,
                            $action,
                            $user->company_account_id,
                            $description,
                            $record->id,
                            'fleet_contract',
                            ['before' => $before, 'after' => $after]
                        );
                    })
                    ->after(function () {
                        // Refresh the page after toggling status
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicleContracts::route('/'),
            'create' => Pages\CreateVehicleContract::route('/create'),
            'edit' => Pages\EditVehicleContract::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // Update contract statuses before querying
        VehicleAvailabilityService::updateContractStatuses();
        
        $query = parent::getEloquentQuery();
        $user = Auth::user();
        
        $fleets = Fleet::where('company_account_id', $user->company_account_id)
            ->get();
        $contractIds = $fleets->pluck('vehicle_contract_id')->filter()->unique()->toArray();
        
        if (!empty($contractIds)) {
            $query->whereIn('id', $contractIds);
        } else {
            // If no fleets, return empty query
            $query->whereRaw('0 = 1');
        }
        
        return $query;
    }
}