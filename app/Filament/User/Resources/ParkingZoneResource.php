<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\ParkingZoneResource\Pages;
use App\Models\Vehicle;
use App\Models\Zone;
use Filament\Forms;
use App\Models\ParkingZone;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Cheesegrits\FilamentGoogleMaps\Columns\MapColumn;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Cheesegrits\FilamentGoogleMaps\Fields\Map;
use Cheesegrits\FilamentGoogleMaps\Fields\Geocomplete;

class ParkingZoneResource extends Resource
{
    protected static ?string $model = ParkingZone::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Zones de Stationnement';

    protected static ?string $modelLabel = 'Zone de Stationnement';

    protected static ?string $pluralModelLabel = 'Zones de Stationnement';

    protected static ?string $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 1;
    public static function getPluralModelLabel(): string
    {
        return 'Zone de stationnement';
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Informations Générales')
                    ->description('Définissez les informations de base de la zone de stationnement')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nom de la Zone')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Ex: Zone Centre Ville')
                                    ->helperText('Nom descriptif de la zone de stationnement'),

                                    Geocomplete::make('address')
                                    ->label('Adresse')
                                    ->required()
                                    ->default('')                  // ← NEW: never null
                                    ->geocodeOnLoad(true)
                                    ->maxLength(500)
                                    ->placeholder('Ex : Rue de la Paix, Abidjan')
                                    ->helperText('Tapez une adresse pour localiser la zone')
                                    ->countries(['CI'])
                                    ->reverseGeocode([
                                        'city'    => '%L',
                                        'zip'     => '%z',
                                        'state'   => '%A1',
                                        'country' => '%C',
                                    ])
                                    ->updateLatLng(true),          // fills latitude & longitude
                                
                            ]),
                    ])
                    ->columnSpan(2),

                Section::make('Localisation GPS')
                    ->description('Définissez la position et le périmètre de la zone')
                    ->schema([
                        Grid::make(1)
                            ->schema([

                                TextInput::make('radius')
                                    ->label('Rayon (mètres)')
                                    ->required()
                                    ->numeric()
                                    ->suffix('m')
                                    ->default(1000)
                                    ->minValue(1)
                                    ->maxValue(50000)
                                    ->placeholder('1000')
                                    ->helperText('Rayon de la zone en mètres')
                                    ->reactive(),
                            ]),
                        
                        Map::make('location')
                            ->label('Carte Interactive')
                            ->mapControls([
                                'mapTypeControl'    => true,
                                'scaleControl'      => true,
                                'streetViewControl' => true,
                                'rotateControl'     => true,
                                'fullscreenControl' => true,
                                'searchBoxControl'  => false,
                                'zoomControl'       => true,
                            ])
                            ->height(fn ($get) => '400px')
                            ->defaultZoom(15)
                            ->autocomplete('address')
                            ->autocompleteReverse(true)
                            ->reverseGeocode([
                                'street' => '%n %S',
                                'city' => '%L',
                                'state' => '%A1',
                                'zip' => '%z',
                            ])
                            ->reactive()
                            ->draggable()
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'filament-google-maps-field parking-zone-map',
                            ])

                    ])
                    ->columnSpan(2),

                Section::make('Véhicules Assignés')
                    ->description('Sélectionnez les véhicules autorisés dans cette zone')
                    ->schema([
                        Forms\Components\Select::make('vehicle_ids')
                            ->label('Véhicules de la Flotte')
                            ->multiple()
                            ->searchable()
                            ->preload(false) // Don't preload to avoid long initial load
                            ->options(function () {
                                // Only show first 50 vehicles initially to improve performance
                                $vehicles = Vehicle::with(['vehicleBrand', 'vehicleModel'])
                                    ->where('company_account_id', Auth::user()->company_account_id)
                                    ->where('vehicle_category', Auth::user()->companyAccount->company->vehicle_category)
                                    ->orderBy('plate_number')
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(function ($vehicle) {
                                        $label = $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A';
                                        if ($vehicle->vehicleBrand && $vehicle->vehicleModel) {
                                            $label .= ' - ' . $vehicle->vehicleBrand->name . ' ' . $vehicle->vehicleModel->name;
                                        }
                                        return [$vehicle->id => $label];
                                    });
                                                               
                                return $vehicles;
                            })
                            ->getSearchResultsUsing(function (string $search): array {
                                return Vehicle::with(['vehicleBrand', 'vehicleModel'])
                                    ->where('company_account_id', Auth::user()->company_account_id)
                                    ->where('vehicle_category', Auth::user()->companyAccount->company->vehicle_category)
                                    ->where(function ($query) use ($search) {
                                        $query->where('plate_number', 'like', "%{$search}%")
                                              ->orWhere('temporary_plate_number', 'like', "%{$search}%")
                                              ->orWhereHas('vehicleBrand', function ($q) use ($search) {
                                                  $q->where('name', 'like', "%{$search}%");
                                              })
                                              ->orWhereHas('vehicleModel', function ($q) use ($search) {
                                                  $q->where('name', 'like', "%{$search}%");
                                              });
                                    })
                                    ->limit(50)
                                    ->get()
                                    ->mapWithKeys(function ($vehicle) {
                                        $label = $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A';
                                        if ($vehicle->vehicleBrand && $vehicle->vehicleModel) {
                                            $label .= ' - ' . $vehicle->vehicleBrand->name . ' ' . $vehicle->vehicleModel->name;
                                        }
                                        return [$vehicle->id => $label];
                                    })
                                    ->toArray();
                            })
                            ->getOptionLabelsUsing(function (array $values): array {
                                return Vehicle::with(['vehicleBrand', 'vehicleModel'])
                                    ->whereIn('id', $values)
                                    ->get()
                                    ->mapWithKeys(function ($vehicle) {
                                        $label = $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A';
                                        if ($vehicle->vehicleBrand && $vehicle->vehicleModel) {
                                            $label .= ' - ' . $vehicle->vehicleBrand->name . ' ' . $vehicle->vehicleModel->name;
                                        }
                                        return [$vehicle->id => $label];
                                    })
                                    ->toArray();
                            })
                            ->required()
                            ->validationMessages([
                                'required' => 'Veuillez sélectionner au moins un véhicule.',
                            ])
                            ->helperText('🔍 Tapez pour rechercher par plaque, marque ou modèle. Limite: 50 résultats par recherche.')
                            ->columnSpanFull()
                            ->native(false)
                            ->maxItems(null) // Allow unlimited selections
                            ->selectablePlaceholder(false)
                            ->optionsLimit(50) // Limit dropdown to 50 items for better performance
                            ->searchPrompt('Tapez au moins 2 caractères pour rechercher...')
                            ->noSearchResultsMessage('Aucun véhicule trouvé pour cette recherche.')
                            ->loadingMessage('Recherche en cours...'),
                    ])
                    ->columnSpan(2),

                Hidden::make('company_account_id')
                    ->default(fn () => Auth::user()->company_account_id),

                Hidden::make('type')
                    ->default('parking'),
            ])
            ->columns(2);
    }//5.4061066 -3.9887994

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('address')
                    ->label('Adresse')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('radius')
                    ->label('Rayon (m)')
                    ->suffix(' m')
                    ->sortable(),

                Tables\Columns\TextColumn::make('vehicles_count')
                    ->label('Véhicules')
                    ->getStateUsing(function ($record) {
                        return $record->vehicles()->count();
                    })
                    ->sortable(false),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                MapColumn::make('location')
                    ->extraAttributes([
                    'class' => 'my-funky-class'
                    ]) // Optionally set any additional attributes, merged into the wrapper div around the image tag
                    ->extraImgAttributes(
                        fn ($record): array => ['title' => $record->latitude . ',' . $record->longitude]
                    ) // Optionally set any additional attributes you want on the img tag
                    ->height('80') // API setting for map height in PX
                    ->width('150') // API setting got map width in PX
                    ->type('hybrid') // API setting for map type (hybrid, satellite, roadmap, tarrain)
                    ->zoom(15) // API setting for zoom (1 through 20)
                    ->ttl(60 * 60 * 24 * 30), // number of seconds to cache image before refetching from API
            ])
            ->filters([
                //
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
            'index' => Pages\ListParkingZones::route('/'),
            'create' => Pages\CreateParkingZone::route('/create'),
            'edit' => Pages\EditParkingZone::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('company_account_id', Auth::user()->company_account_id);
    }
}