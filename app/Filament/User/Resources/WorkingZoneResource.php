<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\WorkingZoneResource\Pages;
use App\Models\WorkingZone;
use App\Models\Vehicle;
use App\Models\Zone;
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

                                Geocomplete::make('location')
                                    ->label('Adresse')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Adresse de la zone de travail')
                                    ->helperText('Tapez une adresse pour localiser automatiquement sur la carte')
                                    ->countries(['CI']) // Restrict to Côte d'Ivoire
                                    ->reverseGeocode([
                                        'city' => '%L',
                                        'zip' => '%z',
                                        'state' => '%A1',
                                        'country' => '%C',
                                    ])
                                    ->updateLatLng('latitude', 'longitude'),
                            ]),
                    ])
                    ->columnSpan(2),

                Section::make('Localisation GPS')
                    ->description('Définissez la position et le périmètre de la zone de travail')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextInput::make('latitude')
                                    ->label('Latitude')
                                    ->required()
                                    ->numeric()
                                    ->step(0.0000001)
                                    ->default(5.354)
                                    ->placeholder('5.354')
                                    ->rules(['min:-90', 'max:90'])
                                    ->reactive(),

                                TextInput::make('longitude')
                                    ->label('Longitude')
                                    ->required()
                                    ->numeric()
                                    ->step(0.0000001)
                                    ->default(-4.001)
                                    ->placeholder('-4.001')
                                    ->rules(['min:-180', 'max:180'])
                                    ->reactive(),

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
                            ->columnSpanFull()
                            ->extraAttributes([
                                'class' => 'filament-google-maps-field',
                            ])
                            //->zoom(fn ($get) => $get('radius') ? max(12, 22 - log10($get('radius'))) : 16)
                            ->dehydrated(false) // Don't save this field to database
                            ->afterStateHydrated(function (Map $component, $state, $record) {
                                if ($record && $record->latitude && $record->longitude) {
                                    $component->state([
                                        'lat' => (float) $record->latitude,
                                        'lng' => (float) $record->longitude,
                                    ]);
                                }
                            })
                    ])
                    ->columnSpan(2),

                Section::make('Véhicules Assignés')
                    ->description('Sélectionnez les véhicules autorisés dans cette zone de travail')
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

                Tables\Columns\TextColumn::make('latitude')
                    ->label('Latitude')
                    ->numeric(7),

                Tables\Columns\TextColumn::make('longitude')
                    ->label('Longitude')
                    ->numeric(7),

                Tables\Columns\TextColumn::make('radius')
                    ->label('Rayon')
                    ->suffix(' m')
                    ->numeric(),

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
