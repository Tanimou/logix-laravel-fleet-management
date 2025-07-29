<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\WorkingZoneResource\Pages;
use App\Models\WorkingZone;
use App\Models\Vehicle;
use App\Models\Zone;
use Cheesegrits\FilamentGoogleMaps\Columns\MapColumn;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Section;
use Cheesegrits\FilamentGoogleMaps\Fields\Map;
use Cheesegrits\FilamentGoogleMaps\Fields\Geocomplete;

class WorkingZoneResource extends Resource
{
    protected static ?string $model = WorkingZone::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = 'Zones de Travail';

    protected static ?string $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 11;
    public static function getPluralModelLabel(): string
    {
        return 'Zones de Travail';
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Informations de la Zone')
                    ->description('Définissez les détails de la zone de travail')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nom de la Zone')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Ex: Zone Chantier Nord')
                                    ->unique(Zone::class, 'name', ignoreRecord: true, modifyRuleUsing: function ($rule) {
                                        return $rule->where('type', 'working')
                                            ->where('company_account_id', Auth::user()->company_account_id);
                                    }),

                                TextInput::make('speed_limit_kmh')
                                    ->label('Limite de vitesse (Km/h)')
                                    ->numeric()
                                    ->required()
                                    ->minValue(5)
                                    ->maxValue(200)
                                    ->default(50)
                                    ->suffix('km/h')
                                    ->helperText('Définissez la vitesse maximale autorisée dans cette zone')
                                    ->placeholder('50'),

                                Geocomplete::make('address')
                                    ->label('Adresse')
                                    ->required()
                                    ->maxLength(255)
                                    ->default('')                  // ← NEW: never null
                                    ->geocodeOnLoad(true)
                                    ->placeholder('Adresse de la zone de travail')
                                    ->helperText('Tapez une adresse pour localiser automatiquement sur la carte')
                                    ->countries(['CI']) // Restrict to Côte d'Ivoire
                                    ->reverseGeocode([
                                        'city' => '%L',
                                        'zip' => '%z',
                                        'state' => '%A1',
                                        'country' => '%C',
                                    ])
                                    ->updateLatLng(true),
                            ]),
                    ])
                    ->columnSpan(2),

                Section::make('Localisation GPS')
                    ->description('Définissez la position et le périmètre de la zone de travail')
                    ->schema([
                        Grid::make(1)
                            ->schema([
        
                                TextInput::make('radius')
                                    ->label('Rayon (mètres)')
                                    ->required()
                                    ->numeric()
                                    ->suffix('m')
                                    ->default(500)
                                    ->minValue(1)
                                    ->maxValue(50000)
                                    ->placeholder('500')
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
                            ->defaultZoom(16) // Slightly higher zoom for working zones
                            ->autocomplete('address')
                            ->autocompleteReverse(true)
                            ->reverseGeocode([
                                'street' => '%n %S',
                                'city' => '%L',
                                'state' => '%A1',
                                'zip' => '%z',
                            ])
                            ->defaultLocation([5.354, -4.001]) // Default to Abidjan coordinates
                            ->reactive()
                            ->draggable()
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'filament-google-maps-field working-zone-map',
                            ])

                    ])
                    ->columnSpan(2),

                Section::make('Véhicules Assignés')
                    ->description('Sélectionnez les véhicules autorisés dans cette zone de travail')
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
                    ->default('working'),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom de la Zone')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('address')
                    ->label('Adresse')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('radius')
                    ->label('Rayon')
                    ->suffix(' m')
                    ->numeric(),

                Tables\Columns\TextColumn::make('speed_limit_kmh')
                    ->label('Limite vitesse')
                    ->suffix(' km/h')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state > 60 ? 'warning' : 'success'),

                Tables\Columns\TextColumn::make('vehicles_count')
                    ->label('Véhicules')
                    ->getStateUsing(function ($record) {
                        return $record->vehicles()->count();
                    })
                    ->badge(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                // MapColumn::make('location')
                //     ->extraAttributes([
                //     'class' => 'my-funky-class'
                //     ]) // Optionally set any additional attributes, merged into the wrapper div around the image tag
                //     ->extraImgAttributes(
                //         fn ($record): array => ['title' => $record->latitude . ',' . $record->longitude]
                //     ) // Optionally set any additional attributes you want on the img tag
                //     ->height('80') // API setting for map height in PX
                //     ->width('150') // API setting got map width in PX
                //     ->type('hybrid') // API setting for map type (hybrid, satellite, roadmap, tarrain)
                //     ->zoom(15) // API setting for zoom (1 through 20)
                //     ->ttl(60 * 60 * 24 * 30), // number of seconds to cache image before refetching from API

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
            'index' => Pages\ListWorkingZones::route('/'),
            'create' => Pages\CreateWorkingZone::route('/create'),
            'edit' => Pages\EditWorkingZone::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('company_account_id', Auth::user()->company_account_id);
    }
}
