<?php

/*namespace App\Filament\User\Resources;

use App\Filament\User\Resources\ParkingZoneResource\Pages;
use App\Models\CompanyAccountSettings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Cheesegrits\FilamentGoogleMaps\Fields\Map;
use Cheesegrits\FilamentGoogleMaps\Fields\Geocomplete;

class ParkingZoneResource extends Resource
{
    protected static ?string $model = CompanyAccountSettings::class;
    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    protected static ?string $navigationGroup = 'Paramètres';
    protected static ?string $navigationLabel = 'Zone de Stationnement';
    protected static ?int $navigationSort = 11;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $pluralModelLabel = 'Zones de Stationnement';
    protected static ?string $modelLabel = 'Zone de Stationnement';
    
    
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Hidden::make('id')->default(fn () => (string) Str::uuid()),
            Forms\Components\Hidden::make('zone_index'),
            Forms\Components\TextInput::make('name')
                ->label('Nom de la Zone')
                ->required(),
            Geocomplete::make('address')
                ->label('Adresse')
                ->required()
                ->geocomplete(['country' => 'CI']), // Restrict to Ivory Coast
            Map::make('location')
                ->label('Localisation')
                ->required()
                ->mapControls([
                    'mapTypeControl'    => true,
                    'scaleControl'      => true,
                    'streetViewControl' => true,
                    'rotateControl'     => true,
                    'fullscreenControl' => true,
                    'searchBoxControl'  => false, // Provided by Geocomplete
                    'zoomControl'       => true,
                ])
                ->height(400)
                ->defaultLocation([5.3600, -4.0000]) // Default to Abidjan
                ->defaultZoom(12)
                ->reactive()
                ->afterStateUpdated(function ($state, callable $set) {
                    if (isset($state['lat']) && isset($state['lng'])) {
                        $set('latitude', $state['lat']);
                        $set('longitude', $state['lng']);
                    }
                })
                ->geolocate() // Adds button to locate user
                ->geolocateLabel('Localisation Actuelle')
                ->reverseGeocode([
                    'address' => '%S %n, %z %L', // Street Number, Postal Code, Locality
                ])
                ->clickable(true)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('latitude')
                ->label('Latitude')
                ->readOnly()
                ->required(),
            Forms\Components\TextInput::make('longitude')
                ->label('Longitude')
                ->readOnly()
                ->required(),
            Forms\Components\TextInput::make('radius')
                ->label('Rayon (mètres)')
                ->numeric()
                ->required()
                ->default(200),
            Forms\Components\Select::make('vehicle_ids')
                ->label('Véhicules Associés')
                ->multiple()
                ->preload()
                ->searchable()
                ->getSearchResultsUsing(function (string $search): array {
                    // Get the current user's company account ID
                    $companyAccountId = Auth::user()->company_account_id ?? null;
                    if (!$companyAccountId) {
                        return [];
                    }
                    
                    // Search for vehicles in the same company account
                    return \App\Models\Vehicle::query()
                        ->where('company_account_id', $companyAccountId)
                        ->where('plate_number', 'like', "%{$search}%")
                        ->pluck('plate_number', 'plate_number')
                        ->toArray();
                })
                ->getOptionLabelUsing(fn ($value): ?string => $value)
                ->options(function (): array {
                    // Get the current user's company account ID
                    $companyAccountId = Auth::user()->company_account_id ?? null;
                    if (!$companyAccountId) {
                        return [];
                    }

                    return \App\Models\Vehicle::where('company_account_id', $companyAccountId)
                        ->pluck('plate_number', 'plate_number')
                        ->toArray();
                })
                ->required(),
        ]);
    }
    
    public static function table(Table $table): Table
    {
        return $table
            ->query(function () {
                // Get the current user's company account ID
                $companyAccountId = Auth::user()->company_account_id;
                
                // Get the company settings record for the current user's company
                return CompanyAccountSettings::where('company_account_id', $companyAccountId);
            })
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom')
                    ->getStateUsing(function (Model $record) {
                        // Extract the first parking zone name to display in the table
                        $parkingZones = data_get($record, 'settings.parking_zone.allowed_parking_zones', []);
                        return count($parkingZones) > 0 ? $parkingZones[0]['name'] : 'N/A';
                    }),
                Tables\Columns\TextColumn::make('zones_count')
                    ->label('Nombre de Zones')
                    ->getStateUsing(function (Model $record) {
                        $parkingZones = data_get($record, 'settings.parking_zone.allowed_parking_zones', []);
                        return count($parkingZones);
                    }),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Dernière Mise à Jour')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->actions([
                Tables\Actions\Action::make('manage')
                    ->label('Gérer les Zones')
                    ->icon('heroicon-o-cog')
                    ->url(fn (Model $record) => Pages\ManageParkingZones::getUrl(['record' => $record->id])),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListParkingZones::route('/'),
            'manage' => Pages\ManageParkingZones::route('/{record}/manage'),
        ];
    }
}
*/