<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\VehicleResource\Pages;
use App\Models\GpsProviderCompany;
use App\Models\InsurancePolicy;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Models\VehicleOwner;
use App\Models\VehicleType;
use App\Services\VehicleBlockingService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use App\Models\Company; // Added
use App\Models\CompanyAccount; // Added
use App\Enums\VehicleCategoryEnum; // Added
use Filament\Forms\Get; // Added

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Gestion de flotte';
    protected static ?string $navigationLabel = 'Vehicules';
    protected static ?int $navigationSort = 1;
    public static function getPluralModelLabel(): string
    {
        return 'Véhicules';
    }
    public static function form(Form $form): Form
    {
        // Get the current user's company and its vehicle category
        

        return $form->schema([
            // Add hidden field for company_account_id
            Hidden::make('company_account_id')
                ->default(fn () => Auth::user()->company_account_id),

            Tabs::make('Détails du véhicule')
                ->tabs([
                    Tabs\Tab::make('Informations sur le véhicule')
                        ->schema([
                            Grid::make(4)
                                ->schema([
                                    TextInput::make('plate_number')
                                        ->label('Plaque d\'immatriculation')
                                        ->maxLength(255)
                                        ->required(),

                                    TextInput::make('temporary_plate_number')
                                        ->label('Plaque temporaire')
                                        ->maxLength(255),
                                                                
                                    TextInput::make('vin_number')
                                        ->label('Numéro VIN')
                                        ->maxLength(255),

                                ]),

                            Grid::make(3)
                                ->schema([
                                    Select::make('vehicle_owner')
                                        ->label('Propriétaire')
                                        ->options(function () {
                                            // Filter owners by company
                                            $companyId = Auth::user()->company_account_id;
                                            return VehicleOwner::where('company_account_id', $companyId)
                                                ->pluck('owner_name', 'id');
                                        })
                                        ->searchable()
                                        ->reactive(),
                                        
                                    Select::make('vehicle_type_id')
                                        ->label('Carrosserie de véhicule')
                                        ->options(function () {
                                            $user = Auth::user();
                                            $company_account = CompanyAccount::find($user->company_account_id);
                                            $company = $company_account ? $company_account->company : null;
                                            if (!$company || !$company->vehicle_category) {
                                                return [];
                                            }
                                            return VehicleType::query()
                                                ->where('category', $company->vehicle_category)
                                                ->pluck('name', 'id');
                                        })
                                        ->searchable()
                                        ->reactive()
                                        ->afterStateUpdated(function (callable $set) {
                                            $set('vehicle_brand_id', null);
                                            $set('vehicle_model_id', null);
                                        }),

                                    Select::make('vehicle_brand_id')
                                        ->label('Marque')
                                        ->options(function (callable $get) {
                                            $vehicleTypeId = $get('vehicle_type_id');
                                            $user = Auth::user();
                                            $company_account = CompanyAccount::find($user->company_account_id);
                                            $company = $company_account ? $company_account->company : null;

                                            if (!$vehicleTypeId || !$company || !$company->vehicle_category) {
                                                return [];
                                            }
                                            return VehicleBrand::query()
                                                ->where('type_id', $vehicleTypeId)
                                                ->where('category', $company->vehicle_category)
                                                ->pluck('name', 'id');
                                        })
                                        ->searchable()
                                        ->reactive()
                                        ->afterStateUpdated(fn (callable $set) => $set('vehicle_model_id', null)),
                                ]),
                                
                            Grid::make(3)
                                ->schema([
                                    Select::make('vehicle_model_id')
                                        ->label('Modèle')
                                        ->options(function (callable $get) {
                                            $vehicleBrandId = $get('vehicle_brand_id');
                                            $user = Auth::user();
                                            $company_account = CompanyAccount::find($user->company_account_id);
                                            $company = $company_account ? $company_account->company : null;

                                            if (!$vehicleBrandId || !$company || !$company->vehicle_category) {
                                                return [];
                                            }
                                            return VehicleModel::query()
                                                ->where('brand_id', $vehicleBrandId)
                                                ->where('category', $company->vehicle_category)
                                                ->pluck('name', 'id');
                                        })
                                        ->searchable(),
                                        
                                    Select::make('gps_vendor')
                                        ->label('Fournisseur GPS')
                                        ->options(GpsProviderCompany::pluck('name', 'id'))
                                        ->searchable(),
                                        
                                    Select::make('insurance_policy_id')
                                        ->label('Police d\'assurance')
                                        ->options(function() {
                                            // Filter policies by company
                                            $companyId = Auth::user()->company_account_id;
                                            return InsurancePolicy::where('company_account_id', $companyId)
                                                ->pluck('policy_number', 'id');
                                        })
                                        ->searchable(),
                                ]),
                        ]),

                    Tabs\Tab::make('Documents')
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    FileUpload::make('registration_document')
                                        ->label('Document d\'immatriculation')
                                        ->directory('vehicles/registration')
                                        ->preserveFilenames()
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                                        ->maxSize(5120),
                                        
                                    FileUpload::make('technical_inspection')
                                        ->label('Contrôle technique')
                                        ->directory('vehicles/inspection')
                                        ->preserveFilenames()
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                                        ->maxSize(5120),
                                ]),

                            Grid::make(2)
                                ->schema([
                                    FileUpload::make('registration_card_file')
                                        ->label('Carte d\'immatriculation')
                                        ->directory('vehicles/registration_card')
                                        ->preserveFilenames()
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                                        ->maxSize(5120),
                                        
                                    FileUpload::make('insurance_card_file')
                                        ->label('Carte d\'assurance')
                                        ->directory('vehicles/insurance')
                                        ->preserveFilenames()
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                                        ->maxSize(5120),
                                ]),
                        ]),

                    Tabs\Tab::make('Important Dates')
                        ->schema([
                            Grid::make(3)
                                ->schema([
                                    DatePicker::make('technical_inspection_end_date')
                                        ->label('Date de fin du contrôle technique'),

                                    DatePicker::make('pickup_start_date')
                                        ->label('Date de prise en charge'),

                                    DatePicker::make('service_start_date')
                                        ->label('Date de début de service'),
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
                TextColumn::make('plate_number')
                    ->label('Plaque d\'immatriculation')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('vehicleType.name')
                    ->label('Type')
                    ->sortable(),
                
                TextColumn::make('vehicleBrand.name')
                    ->label('Marque')
                    ->sortable(),
                
                Tables\Columns\ImageColumn::make('qr_code')
                    ->label('QR Code')
                    ->disk('public')
                    ->square(),
                
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->formatStateUsing(function ($record) {
                        $service = app(VehicleBlockingService::class);
                        // Show "Bloqué" if vehicle is blocked
                        if ($service->isVehicleBlockingEnabled() && $service->isVehicleBlocked($record)) {
                            return 'Bloqué';
                        }
                        return $record->status;
                    })
                    ->color(function ($record) {
                        $service = app(VehicleBlockingService::class);
                        // Red color for blocked vehicles
                        if ($service->isVehicleBlockingEnabled() && $service->isVehicleBlocked($record)) {
                            return 'danger';
                        }
                        
                        return match ($record->status) {
                            'Disponible' => 'success',
                            'inactif' => 'danger',
                            'maintenance' => 'warning',
                            'En service' => 'info',
                            default => 'gray',
                        };
                    }),
                
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'Disponible' => 'Disponible',
                        'Inactif' => 'Inactif',
                        'Maintenance' => 'Maintenance',
                        'En service' => 'En service',
                    ]),
                    
                SelectFilter::make('vehicle_state')
                    ->label('État du véhicule')
                    ->options([
                        'available' => 'Disponible',
                        'in_use' => 'En utilisation',
                        'maintenance' => 'En maintenance',
                        'blocked' => 'Bloqué',
                    ])
                    ->visible(function () {
                        $service = app(VehicleBlockingService::class);
                        return $service->isVehicleBlockingEnabled() && $service->userCanBlockVehicles();
                    }),
                ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                
                // Block vehicle action
                Tables\Actions\Action::make('blockVehicle')
                    ->label('Bloquer véhicule')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Bloquer le véhicule')
                    ->modalDescription('Êtes-vous sûr de vouloir bloquer ce véhicule? Il ne pourra plus être assigné à des conducteurs ou des trajets.')
                    ->modalSubmitActionLabel('Oui, bloquer ce véhicule')
                    ->action(function ($record) {
                        $service = app(VehicleBlockingService::class);
                        
                        if ($service->blockVehicle($record)) {
                            Notification::make()
                                ->title('Véhicule bloqué avec succès')
                                ->success()
                                ->send();
                        }
                    })
                    ->visible(function ($record) {
                        $service = app(VehicleBlockingService::class);
                        return $service->isVehicleBlockingEnabled() && 
                               !$service->isVehicleBlocked($record) &&
                               $service->userCanBlockVehicles();
                    }),
                    
                // Unblock vehicle action
                Tables\Actions\Action::make('unblockVehicle')
                    ->label('Débloquer véhicule')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Débloquer le véhicule')
                    ->modalDescription('Êtes-vous sûr de vouloir débloquer ce véhicule?')
                    ->modalSubmitActionLabel('Oui, débloquer ce véhicule')
                    ->action(function ($record) {
                        $service = app(VehicleBlockingService::class);
                        
                        if ($service->unblockVehicle($record)) {
                            Notification::make()
                                ->title('Véhicule débloqué avec succès')
                                ->success()
                                ->send();
                        }
                    })
                    ->visible(function ($record) {
                        $service = app(VehicleBlockingService::class);
                        return $service->isVehicleBlockingEnabled() && 
                               $service->isVehicleBlocked($record) &&
                               $service->userCanBlockVehicles();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('markActive')
                        ->label('Mark as Active')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Builder $query) => $query->update(['is_active' => true])),
                        
                    Tables\Actions\BulkAction::make('markMaintenance')
                        ->label('Mark as In Maintenance')
                        ->icon('heroicon-o-wrench')
                        ->color('warning')
                        ->action(fn (Builder $query) => $query->update(['status' => 'maintenance'])),
                        
                    // Block multiple vehicles
                    Tables\Actions\BulkAction::make('blockVehicles')
                        ->label('Bloquer les véhicules')
                        ->icon('heroicon-o-lock-closed')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Bloquer les véhicules sélectionnés')
                        ->modalDescription('Êtes-vous sûr de vouloir bloquer tous les véhicules sélectionnés? Ils ne pourront plus être assignés à des conducteurs ou des trajets.')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $service = app(VehicleBlockingService::class);
                            $successCount = 0;
                            
                            foreach ($records as $vehicle) {
                                if ($service->blockVehicle($vehicle)) {
                                    $successCount++;
                                }
                            }
                            
                            Notification::make()
                                ->title("{$successCount} véhicules ont été bloqués avec succès")
                                ->success()
                                ->send();
                        })
                        ->visible(function () {
                            $service = app(VehicleBlockingService::class);
                            return $service->isVehicleBlockingEnabled() && $service->userCanBlockVehicles();
                        }),
                        
                    // Unblock multiple vehicles
                    Tables\Actions\BulkAction::make('unblockVehicles')
                        ->label('Débloquer les véhicules')
                        ->icon('heroicon-o-lock-open')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Débloquer les véhicules sélectionnés')
                        ->modalDescription('Êtes-vous sûr de vouloir débloquer tous les véhicules sélectionnés?')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                            $service = app(VehicleBlockingService::class);
                            $successCount = 0;
                            
                            foreach ($records as $vehicle) {
                                if ($service->unblockVehicle($vehicle)) {
                                    $successCount++;
                                }
                            }
                            
                            Notification::make()
                                ->title("{$successCount} véhicules ont été débloqués avec succès")
                                ->success()
                                ->send();
                        })
                        ->visible(function () {
                            $service = app(VehicleBlockingService::class);
                            return $service->isVehicleBlockingEnabled() && $service->userCanBlockVehicles();
                        }),
                ]),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
            'view' => Pages\ViewVehicle::route('/{record}'),
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        // Always filter by company
        $query = $query->where('company_account_id', $user->company_account_id);

        // If not a super user, only show vehicles assigned to the user through their profile
        if (!$user->is_super_user) {
            // Get vehicle IDs from user's profile
            $profileVehicles = $user->profile?->vehicles ?? [];
            
            // Filter query to only show these vehicles
            $query->whereIn('id', $profileVehicles);
        }

        return $query;
    }
}