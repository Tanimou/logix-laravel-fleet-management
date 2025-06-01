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
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Gestion de flotte';
    protected static ?string $navigationLabel = 'Vehicules';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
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
                                        ->label('Type de véhicule')
                                        ->options(VehicleType::pluck('name', 'id'))
                                        ->searchable()
                                        ->reactive(),

                                    Select::make('vehicle_brand_id')
                                        ->label('Marque')
                                        ->options(function (callable $get) {
                                            $typeId = $get('vehicle_type_id');
                                            if (!$typeId) return [];
                                            
                                            return VehicleBrand::where('type_id', $typeId)
                                                ->pluck('name', 'id');
                                        })
                                        ->searchable()
                                        ->reactive(),
                                ]),
                                
                            Grid::make(3)
                                ->schema([
                                    Select::make('vehicle_model_id')
                                        ->label('Modèle')
                                        ->options(function (callable $get) {
                                            $brandId = $get('vehicle_brand_id');
                                            $typeId = $get('vehicle_type_id');
                                            if (!$brandId || !$typeId) return [];
                                            
                                            return VehicleModel::where('brand_id', $brandId)
                                                ->where('type_id', $typeId)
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
                    ->color(fn (string $state): string => match ($state) {
                        'Disponible' => 'success',
                        'inactif' => 'danger',
                        'maintenance' => 'warning',
                        'En service' => 'info',
                        default => 'gray',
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
                        ])
                    ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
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