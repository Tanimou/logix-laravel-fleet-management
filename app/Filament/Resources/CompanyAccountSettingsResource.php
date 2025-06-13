<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/CompanyAccountSettingsResource.php

namespace App\Filament\Resources;

use App\Filament\Resources\CompanyAccountSettingsResource\Pages;
use App\Models\CompanyAccountSettings;
use App\Models\CompanyAccount;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\{Section, Select, TextInput, Grid, Toggle};
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Navigation\NavigationItem;
use Filament\Tables;
use Illuminate\Support\Facades\Log;

class CompanyAccountSettingsResource extends Resource
{
    protected static ?string $model = CompanyAccountSettings::class;
    protected static ?string $navigationGroup = 'Companies';
    protected static ?string $navigationIcon = 'heroicon-o-cog';


    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make()
                ->label('Settings')
                ->icon('heroicon-o-adjustments-horizontal')
                ->group('Companies')
                ->sort(3)
                ->url(static::getUrl('index')),

        
        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            // Information section explaining the admin/user separation
            Section::make('Information')
                ->description('Cette page permet d\'activer ou désactiver les paramètres qui seront disponibles aux utilisateurs. Les valeurs réelles des paramètres seront configurées par les utilisateurs dans leur panneau.')
                ->schema([])
                ->collapsible(),
                
            // 1) Company selection
            Select::make('company_account_id')
                ->label('Compagnie')
                ->options(function ($get, $livewire) {
                    // 1) Grab the existing record (if any)
                    $record = $livewire->record; // null if creating, otherwise an Eloquent model

                    // 2) If we are editing a record, allow its own company_account_id
                    // to remain in the options. We only exclude other duplicates.
                    if ($record && $record->company_account_id) {
                        // Exclude from the list all the used IDs except the current one
                        $alreadyUsedIds = \App\Models\CompanyAccountSettings::where('company_account_id', '!=', $record->company_account_id)
                            ->pluck('company_account_id')
                            ->toArray();
                    } else {
                        // We’re creating a new record, exclude all used IDs
                        $alreadyUsedIds = \App\Models\CompanyAccountSettings::pluck('company_account_id')->toArray();
                    }

                    // 3) Query CompanyAccount except those used IDs
                    $accounts = \App\Models\CompanyAccount::with('company')
                        ->whereNotIn('id', $alreadyUsedIds)
                        ->get();

                    // 4) Build the label => 'company.name'
                    return $accounts->mapWithKeys(function ($account) {
                        $label = $account->company ? $account->company->name : 'Unknown';
                        return [$account->id => $label];
                    });
                })
                ->searchable()
                ->required(),

            // 2) GPS Provider sections - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Configuration Okontrol')
                ->description('Activation des paramètres Okontrol')
                ->collapsible()
                ->schema([
                    Toggle::make('okontrol_enabled')
                        ->label('Activer Okontrol')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration Okontrol dans le panneau utilisateur'),
                ]),

            // 3) Fleeti credentials - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Configuration Fleeti')
                ->description('Activation des paramètres Fleeti')
                ->collapsible()
                ->schema([
                    Toggle::make('fleeti_enabled')
                        ->label('Activer Fleeti')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration Fleeti dans le panneau utilisateur'),
                ]),

            // 4) Optimum credentials - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Configuration Optimum')
                ->description('Activation des paramètres Optimum')
                ->collapsible()
                ->schema([
                    Toggle::make('optimum_enabled')
                        ->label('Activer Optimum')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration Optimum dans le panneau utilisateur'),
                ]),

            // 5) Wave credentials - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Paramètre de payment')
                ->description('Activation des paramètres Wave Payment')
                ->collapsible()
                ->schema([
                    Toggle::make('wave_enabled')
                        ->label('Activer Wave')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration Wave dans le panneau utilisateur'),
                ]),

            // 6) Driver settings - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Paramètres Chauffeur')
                ->description('Activation des paramètres chauffeur (reliquat maximum, blocage moteur, etc.)')
                ->collapsible()
                ->schema([
                    Toggle::make('driver_settings_enabled')
                        ->label('Activer paramètres chauffeur')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration des paramètres chauffeur dans le panneau utilisateur'),
                ]),

            // 7) Vehicle settings - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Paramètres Limite de vitesse de véhicule')
                ->description('Activation des paramètres limite de vitesse de véhicule')
                ->collapsible()
                ->schema([
                    Toggle::make('vehicle_settings_enabled')
                        ->label('Activer paramètres véhicule')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration des paramètres véhicule dans le panneau utilisateur'),
                ]),
            
            // 8) Trip settings - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Paramètres de trajet')
                ->description('Activation des paramètres de trajet')
                ->collapsible()
                ->schema([
                    Toggle::make('trip_settings_enabled')
                        ->label('Activer paramètres de trajet')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration des paramètres de trajet dans le panneau utilisateur'),
                ]),
                
            // 9) Vehicle Blocking settings - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Blocage de véhicule')
                ->description('Activation de la fonctionnalité de blocage de véhicule')
                ->collapsible()
                ->schema([
                    Toggle::make('vehicle_blocking_enabled')
                        ->label('Activer le blocage de véhicule')
                        ->default(false)
                        ->helperText('Active ou désactive la possibilité de bloquer les véhicules dans le panneau utilisateur'),
                ]),
            // 10) Tracksafe settings - ADMIN MODE: ONLY ACTIVATION TOGGLE
            Section::make('Paramètres Tracksafe')
                ->description('Activation des paramètres Tracksafe')
                ->collapsible()
                ->schema([
                    Toggle::make('tracksafe_enabled')
                        ->label('Activer Tracksafe')
                        ->default(false)
                        ->helperText('Active ou désactive la configuration Tracksafe dans le panneau utilisateur'),
                ]),
        ]);
    }

    public static function fillForm(Form $form, $record): Form
    {
        if (!$record) return $form;

        Log::info('Filling form for company account settings', ['record_id' => $record->id]);

        // Prepare form data
        $data = [
            'company_account_id' => $record->company_account_id,
        ];

        $settings = $record->settings ?? [];
        Log::debug('Original settings:', ['settings' => $settings]);

        // Helper function to parse JSON string if needed
        $parseJson = function($value) {
            if (is_string($value) && !empty($value)) {
                $decoded = json_decode($value, true);
                return $decoded !== null ? $decoded : $value;
            }
            return $value;
        };

        // 1. Handle Okontrol settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $okontrolParams = $parseJson($settings['okontrol_params'] ?? null);
        if (is_array($okontrolParams)) {
            $data['okontrol_enabled'] = isset($okontrolParams['enabled']) ? $okontrolParams['enabled'] : false;
        }

        // 2. Handle Fleeti settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $fleetiParams = $parseJson($settings['fleeti_params'] ?? null);
        if (is_array($fleetiParams)) {
            $data['fleeti_enabled'] = isset($fleetiParams['enabled']) ? $fleetiParams['enabled'] : false;
        }

        // 3. Handle Optimum settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $optimumParams = $parseJson($settings['optimum_params'] ?? null);
        if (is_array($optimumParams)) {
            $data['optimum_enabled'] = isset($optimumParams['enabled']) ? $optimumParams['enabled'] : false;
        }

        // 4. Handle Wave settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $waveParams = $parseJson($settings['wave_params'] ?? null);
        if (is_array($waveParams)) {
            $data['wave_enabled'] = isset($waveParams['enabled']) ? $waveParams['enabled'] : false;
        }

        // 5. Handle driver settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $driverSettings = $parseJson($settings['driver_remainder_max'] ?? null);
        if (is_array($driverSettings)) {
            $data['driver_settings_enabled'] = isset($driverSettings['enabled']) ? $driverSettings['enabled'] : false;
        }

        // 6. Handle vehicle settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $vehicleSettings = $parseJson($settings['speed_limit_setting'] ?? null);
        if (is_array($vehicleSettings)) {
            $data['vehicle_settings_enabled'] = isset($vehicleSettings['enabled']) ? $vehicleSettings['enabled'] : false;
        }

        // 7. Handle trip settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $tripSettings = $parseJson($settings['trip_settings'] ?? null);
        if (is_array($tripSettings)) {
            $data['trip_settings_enabled'] = isset($tripSettings['enabled']) ? $tripSettings['enabled'] : false;
        }
        
        // 8. Handle vehicle blocking settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $vehicleBlockingSettings = $parseJson($settings['vehicle_blocking'] ?? null);
        if (is_array($vehicleBlockingSettings)) {
            $data['vehicle_blocking_enabled'] = isset($vehicleBlockingSettings['enabled']) ? $vehicleBlockingSettings['enabled'] : false;
        }

        // 9. Handle tracksafe settings - ADMIN MODE: ONLY CHECK ACTIVATION
        $tracksafeSettings = $parseJson($settings['tracksafe_params'] ?? null);
        if (is_array($tracksafeSettings)) {
            $data['tracksafe_enabled'] = isset($tracksafeSettings['enabled']) ? $tracksafeSettings['enabled'] : false;
        }
        
        Log::info('Form data prepared:', ['data' => $data]);
        
        // Fill the form with prepared data
        $form->fill($data);

        return $form;
    }


    
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('companyAccount.company.name')
                    ->label('Compagnie')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('id')
                    ->label('Paramètres activés')
                    ->formatStateUsing(function ($record) {
                        $services = [];
                        $settings = $record->settings ?? [];
                        
                        $parseJson = function($value) {
                            if (is_string($value)) {
                                $decoded = json_decode($value, true);
                                return $decoded !== null ? $decoded : [];
                            }
                            return is_array($value) ? $value : [];
                        };
                        
                        // Check if Okontrol is enabled
                        $okontrolParams = $parseJson($settings['okontrol_params'] ?? null);
                        if (is_array($okontrolParams) && !empty($okontrolParams['enabled'])) {
                            $services[] = 'Okontrol';
                        }
                        
                        // Check if Fleeti is enabled
                        $fleetiParams = $parseJson($settings['fleeti_params'] ?? null);
                        if (is_array($fleetiParams) && !empty($fleetiParams['enabled'])) {
                            $services[] = 'Fleeti';
                        }
                        
                        // Check if Optimum is enabled
                        $optimumParams = $parseJson($settings['optimum_params'] ?? null);
                        if (is_array($optimumParams) && !empty($optimumParams['enabled'])) {
                            $services[] = 'Optimum';
                        }
                        
                        // Check if Wave is enabled
                        $waveParams = $parseJson($settings['wave_params'] ?? null);
                        if (is_array($waveParams) && !empty($waveParams['enabled'])) {
                            $services[] = 'Wave';
                        }
                        
                        // Check driver settings enabled
                        $driverSettings = $parseJson($settings['driver_remainder_max'] ?? null);
                        if (is_array($driverSettings) && !empty($driverSettings['enabled'])) {
                            $services[] = 'Chauffeur';
                        }
                        
                        // Check vehicle settings enabled
                        $vehicleSettings = $parseJson($settings['speed_limit_setting'] ?? null);
                        if (is_array($vehicleSettings) && !empty($vehicleSettings['enabled'])) {
                            $services[] = 'Véhicule';
                        }

                        // Check trip settings enabled
                        $tripSettings = $parseJson($settings['trip_settings'] ?? null);
                        if (is_array($tripSettings) && !empty($tripSettings['enabled'])) {
                            $services[] = 'Trajet';
                        }
                        
                        // Check vehicle blocking enabled
                        $vehicleBlockingSettings = $parseJson($settings['vehicle_blocking'] ?? null);
                        if (is_array($vehicleBlockingSettings) && !empty($vehicleBlockingSettings['enabled'])) {
                            $services[] = 'Blocage véhicule';
                        }

                        // Check tracksafe settings enabled
                        $tracksafeSettings = $parseJson($settings['tracksafe_params'] ?? null);
                        if (is_array($tracksafeSettings) && !empty($tracksafeSettings['enabled'])) {
                            $services[] = 'Tracksafe';
                        }
                        
                        return !empty($services)
                            ? '<div class="flex flex-wrap gap-1">' . implode('</span> <span class="bg-primary-500 text-white px-2 py-1 rounded-full text-xs font-medium">', $services) . '</div>'
                            : '<span class="text-gray-500">Aucun paramètre activé</span>';
                    })
                    ->html(),
                    
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Dernière modification')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('company_account_id')
                    ->label('Compagnie')
                    ->relationship('companyAccount.company', 'name')
                    ->searchable(),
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
    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListCompanyAccountSettings::route('/'),
            'create' => Pages\CreateCompanyAccountSettings::route('/create'),
            'edit'   => Pages\EditCompanyAccountSettings::route('/{record}/edit'),
        ];
    }
}