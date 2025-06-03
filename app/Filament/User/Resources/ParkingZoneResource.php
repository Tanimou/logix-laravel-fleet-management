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

class ParkingZoneResource extends Resource
{
    protected static ?string $model = ParkingZone::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Zones de Stationnement';

    protected static ?string $modelLabel = 'Zone de Stationnement';

    protected static ?string $pluralModelLabel = 'Zones de Stationnement';

    protected static ?string $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 1;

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

                                Geocomplete::make('location')
                                    ->label('Adresse')
                                    ->required()
                                    //->default(fn () => ['lat' => 5.354, 'lng' => -4.001])

                                    ->isLocation(true)
                                    ->geocodeOnLoad(true)
                                    ->maxLength(500)
                                    ->placeholder('Ex: Rue de la Paix, Abidjan')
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
                    ->description('Définissez la position et le périmètre de la zone')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('latitude')
                                    ->label('Latitude')
                                    ->numeric()
                                    ->reactive()
                                    //->default(5.354)
                                    ->placeholder('5.354')
                                    ->rules(['min:-90', 'max:90'])
                                    ->helperText('Coordonnées GPS: latitude (ex: 5.354)')
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $set('location', [
                                            'lat' => floatVal($state),
                                            'lng' => floatVal($get('longitude')),
                                        ]);
                                    })
                                    ->lazy(), // important to use lazy, to avoid updates as you type
                                TextInput::make('longitude')
                                    ->label('Longitude')
                                    ->numeric()
                                    ->reactive()
                                    //->default(-4.001)
                                    ->placeholder('-4.001')
                                    ->rules(['min:-180', 'max:180'])
                                    ->helperText('Coordonnées GPS: longitude (ex: -4.001)')
                                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        $set('location', [
                                            'lat' => floatVal($get('latitude')),
                                            'lng' => floatVal($state),
                                        ]);
                                    })
                                    ->lazy(), // important to use lazy, to avoid updates as you type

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
                            //->latAttribute('latitude')     // NEW: column to read/write for latitude
                            //->lngAttribute('longitude') 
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
                            ->autocomplete('location')
                            ->autocompleteReverse(true)
                            ->reverseGeocode([
                                'street' => '%n %S',
                                'city' => '%L',
                                'state' => '%A1',
                                'zip' => '%z',
                            ])
                        //    ->defaultLocation([5.354, -4.001]) // Default to Abidjan coordinates
                            ->reactive()
                            ->draggable()
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'filament-google-maps-field',
                            ])

                    ])
                    ->columnSpan(2),

                Section::make('Véhicules Assignés')
                    ->description('Sélectionnez les véhicules autorisés dans cette zone')
                    ->schema([
                        CheckboxList::make('vehicle_ids')
                            ->label('Véhicules de la Flotte')
                            ->options(function () {
                                return Vehicle::where('company_account_id', Auth::user()->company_account_id)
                                    ->pluck('plate_number', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->bulkToggleable()
                            ->required()
                            ->validationMessages([
                                'required' => 'Veuillez sélectionner au moins un véhicule.',
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(2),

                Hidden::make('company_account_id')
                    ->default(fn () => Auth::user()->company_account_id),

                Hidden::make('type')
                    ->default('parking'),
            ])
            ->columns(2);
    }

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

                Tables\Columns\TextColumn::make('latitude')
                    ->label('Latitude')
                    ->numeric(6),

                Tables\Columns\TextColumn::make('longitude')
                    ->label('Longitude')
                    ->numeric(6),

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