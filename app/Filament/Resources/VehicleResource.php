<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/VehicleResource.php

/*namespace App\Filament\Resources;

use App\Filament\Resources\VehicleResource\Pages;
use App\Models\CompanyAccount;
use App\Models\GpsProviderCompany;
use App\Models\InsurancePolicy;
use App\Models\TripVendorCompany;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Models\VehicleOwner;
use App\Models\VehicleType;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationGroup = 'Gestion de Flotte';
    protected static ?string $navigationLabel = 'Liste des véhicules';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Informations générales')
                ->schema([
                    Grid::make(4)
                        ->schema([
                            Select::make('company_account_id')
                                ->label('Compagnie')
                                ->options(function () {
                                    return CompanyAccount::with('company')
                                        ->get()
                                        ->mapWithKeys(function ($account) {
                                            return [$account->id => $account->company->name ?? 'Unknown'];
                                        });
                                })
                                ->searchable()
                                ->required(),

                            TextInput::make('plate_number')
                                ->label('Plaque d\'immatriculation')
                                ->maxLength(255),

                            TextInput::make('temporary_plate_number')
                                ->label('Plaque temporaire')
                                ->maxLength(255),
                                                            TextInput::make('vin_number')
                                ->label('Numéro VIN')
                                ->maxLength(255),

                        ]),

                    Grid::make(4)
                        ->schema([
                            Select::make('vehicle_owner')
                                ->label('Propriétaire')
                                ->options(VehicleOwner::pluck('owner_name', 'id'))
                                ->searchable()
                                ->reactive(),
                            Select::make('vehicle_type_id')
                                ->label('Type de véhicule')
                                ->options(VehicleType::pluck('name', 'id'))
                                ->searchable(),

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
                            Select::make('vehicle_model_id')
                                ->label('Modèle')
                                ->options(function (callable $get) {
                                    $brandId = $get('vehicle_brand_id');
                                    $typeId = $get('vehicle_type_id');
                                    if (!$brandId) return [];
                                    if (!$typeId) return [];
                                    
                                    return VehicleModel::where('brand_id', $brandId)
                                        ->where('type_id', $typeId)
                                        ->pluck('name', 'id');
                                })
                                ->searchable(),

                                //->disabled(fn (callable $get) => !$get('vehicle_brand_id')),
                        ]),

                ]),

            Section::make('Intégrations')
                ->schema([
                    Grid::make(3)
                        ->schema([
                            Select::make('gps_vendor')
                                ->label('Fournisseur GPS')
                                ->options(GpsProviderCompany::pluck('name', 'id'))
                                ->searchable(),
                                
                            Select::make('trip_vendor')
                                ->label('Fournisseur de voyages')
                                ->options(TripVendorCompany::pluck('name', 'id'))
                                ->searchable(),
                                
                            Select::make('insurance_policy_id')
                                ->label('Police d\'assurance')
                                ->options(InsurancePolicy::pluck('policy_number', 'id'))
                                ->searchable(),
                        ]),


                ]),

            Section::make('Documents')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            FileUpload::make('registration_document')
                                ->label('Document d\'enregistrement')
                                ->directory('vehicles/registration')
                                ->preserveFilenames()
                                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                                ->maxSize(5120),
                                
                            FileUpload::make('technical_inspection')
                                ->label('Inspection technique')
                                ->directory('vehicles/inspection')
                                ->preserveFilenames()
                                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                                ->maxSize(5120),
                        ]),

                    Grid::make(2)
                        ->schema([
                            FileUpload::make('registration_card_file')
                                ->label('Carte grise')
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

            Section::make('Dates importantes')
                ->schema([
                    Grid::make(3)
                        ->schema([
                            DatePicker::make('technical_inspection_end_date')
                                ->label('Date de fin d\'inspection technique'),
                                
                            DatePicker::make('pickup_start_date')
                                ->label('Date de pickup'),
                                
                            DatePicker::make('service_start_date')
                                ->label('Date de début de service'),
                        ]),
                ]),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('plate_number')
                    ->label('Plaque')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('companyAccount.company.name')
                    ->label('Entreprise')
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
                    ->disk('public') // references config/filesystems.php
                    ->square(), // path where QR codes are stored
                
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
                    ->label('Actif')
                    ->boolean(),
                
                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('company_account_id')
                    ->label('Entreprise')
                    ->options(function () {
                        return CompanyAccount::with('company')
                            ->get()
                            ->mapWithKeys(function ($account) {
                                return [$account->id => $account->company->name ?? 'Unknown'];
                            });
                    })
                    ->searchable(),
                
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'active' => 'Actif',
                        'inactive' => 'Inactif',
                        'maintenance' => 'En maintenance',
                        'reserved' => 'Réservé',
                    ]),
                
                SelectFilter::make('vehicle_type_id')
                    ->label('Type de véhicule')
                    ->options(VehicleType::pluck('name', 'id')),
                
                TernaryFilter::make('isOwned')
                    ->label('Propriété de l\'entreprise'),
                
                TernaryFilter::make('is_active')
                    ->label('Actif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }    
}*/