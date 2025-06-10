<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\CompanyAccountSettingsResource\Pages;
use App\Models\CompanyAccountSettings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\{Section, TextInput, Grid, Toggle, TimePicker, Hidden};
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

class CompanyAccountSettingsResource extends Resource
{
    protected static ?string $model = CompanyAccountSettings::class;
    protected static ?string $navigationGroup = 'Paramètres';
    protected static ?string $navigationIcon = 'heroicon-o-cog';
    protected static ?string $navigationLabel = 'Paramètres';
    protected static ?int $navigationSort = 1;
    public static function getPluralModelLabel(): string
    {
        return 'Paramètres du compte entreprise';
    }
    // Only allow one record per company account
    public static function canCreate(): bool
    {
        $companyAccountId = Auth::user()->company_account_id;
        return CompanyAccountSettings::where('company_account_id', $companyAccountId)->count() === 0;
    }

    public static function form(Form $form): Form
    {
        // Get user company settings to check which settings are enabled by admin
        $companyAccountId = Auth::user()->company_account_id;
        $companySettings = CompanyAccountSettings::where('company_account_id', $companyAccountId)->first();
        $settings = $companySettings ? ($companySettings->settings ?? []) : [];
        
        // Helper function to parse JSON string if needed
        $parseJson = function($value) {
            if (is_string($value) && !empty($value)) {
                $decoded = json_decode($value, true);
                return $decoded !== null ? $decoded : $value;
            }
            return $value ?: [];
        };
        
        // Check which settings are enabled by admin
        // Driver settings
        $driverSettingsEnabled = false;
        $driverSettings = $parseJson($settings['driver_remainder_max'] ?? null);
        if (is_array($driverSettings)) {
            $driverSettingsEnabled = !empty($driverSettings['enabled']);
        }
        
        // Working hours - could be in driver_settings or its own settings
        $workingHoursEnabled = false;
        
        // First check if it has its own setting
        $workingHours = $parseJson($settings['working_hours'] ?? null);
        if (is_array($workingHours)) {
            $workingHoursEnabled = !empty($workingHours['enabled']);
        }
        
        // If not found as its own setting, check if it's part of driver settings
        if (!$workingHoursEnabled && $driverSettingsEnabled) {
            $workingHoursEnabled = true;
        }
        
        // Vehicle settings
        $vehicleSettingsEnabled = false;
        $vehicleSettings = $parseJson($settings['speed_limit_setting'] ?? null);
        if (is_array($vehicleSettings)) {
            $vehicleSettingsEnabled = !empty($vehicleSettings['enabled']);
        }
        
        // Mileage maintenance settings
        $mileageMaintenanceEnabled = false;
        $mileageMaintenance = $parseJson($settings['mileage_maintenance'] ?? null);
        if (is_array($mileageMaintenance)) {
            $mileageMaintenanceEnabled = !empty($mileageMaintenance['enabled']);
        }

        //Okontrol settings
        $okontrolSettingsEnabled = false;
        $okontrolSettings = $parseJson($settings['okontrol_params'] ?? null);
        if (is_array($okontrolSettings)) {
            $okontrolSettingsEnabled = !empty($okontrolSettings['enabled']);
        }
        // Fleeti settings
        $fleetiSettingsEnabled = false;
        $fleetiSettings = $parseJson($settings['fleeti_params'] ?? null);
        if (is_array($fleetiSettings)) {
            $fleetiSettingsEnabled = !empty($fleetiSettings['enabled']);
        }
        // Optimum settings
        $optimumSettingsEnabled = false;
        $optimumSettings = $parseJson($settings['optimum_params'] ?? null);
        if (is_array($optimumSettings)) {
            $optimumSettingsEnabled = !empty($optimumSettings['enabled']);
        }
        // Wave settings
        $waveSettingsEnabled = false;
        $waveSettings = $parseJson($settings['wave_params'] ?? null);
        if (is_array($waveSettings)) {
            $waveSettingsEnabled = !empty($waveSettings['enabled']);
        }
        // trip settings
        $tripSettingsEnabled = false;
        $tripSettings = $parseJson($settings['trip_settings'] ?? null);
        if (is_array($tripSettings)) {
            $tripSettingsEnabled = !empty($tripSettings['enabled']);
        }
        // tracksafe settings
        $tracksafeSettingsEnabled = false;
        $tracksafeSettings = $parseJson($settings['tracksafe_params'] ?? null);
        if (is_array($tracksafeSettings)) {
            $tracksafeSettingsEnabled = !empty($tracksafeSettings['enabled']);
        }
        // Start with base form fields
        $formFields = [
            // Hidden field for company_account_id (automatically set to the user's company)
            Hidden::make('company_account_id')
                ->default(fn () => Auth::user()->company_account_id),
        ];
        
        // 1) Driver settings (only if enabled by admin)
        if ($driverSettingsEnabled) {
            $formFields[] = Section::make('Paramètres Chauffeur')
                ->description('Configurations pour les chauffeurs')
                ->collapsible()
                ->schema([
                    Grid::make(2)
                        ->schema([                            
                            // Remainder settings
                            TextInput::make('driver_remainder_max')
                                ->label('Solde maximum')
                                ->numeric()
                                ->required(),
                            
                            Toggle::make('driver_block_motor')
                                ->label('Bloquer moteur si dépassement')
                                ->default(false),
                        ]),
                ]);
        }

        // 2) Driver working hours settings (only if enabled by admin)
        if ($workingHoursEnabled) {
            $formFields[] = Section::make('Heures de travail du chauffeur')
                ->description('Définir les heures de début et de fin de travail')
                ->collapsible()
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TimePicker::make('work_start_time')
                                ->label('Heure de début')
                                ->seconds(false)
                                ->required(),
                                
                            TimePicker::make('work_end_time')
                                ->label('Heure de fin')
                                ->seconds(false)
                                ->required(),
                        ]),
                ]);
        }

        // 3) Vehicle settings (only if enabled by admin)
        if ($vehicleSettingsEnabled) {
            $formFields[] = Section::make('Paramètres Véhicule')
                ->description('Configurations pour les véhicules')
                ->collapsible()
                ->schema([
                    TextInput::make('speed_limit')
                        ->label('Limite de vitesse (km/h)')
                        ->numeric()
                        ->required(),
                ]);
        }
        
        // 4) Mileage maintenance settings (only if enabled by admin)
        if ($mileageMaintenanceEnabled) {
            $formFields[] = Section::make('Paramètres d\'entretien')
                ->description('Configurations pour l\'entretien de véhicule')
                ->collapsible()
                ->schema([
                    TextInput::make('mileage_threshold')
                        ->label('Seuil de kilométrage (km)')
                        ->numeric()
                        ->required(),
                ]);
        }

        // 5) Okontrol settings (only if enabled by admin)
        if ($okontrolSettingsEnabled) {
            $formFields[] = Section::make('Paramètres Okontrol')
                ->description('Configurations pour Okontrol')
                ->collapsible()
                ->schema([
                    TextInput::make('okontrol_user')
                        ->label('Utilisateur Okontrol'),

                    TextInput::make('okontrol_password')
                        ->label('Mot de passe Okontrol')
                        ->password(),
                ]);
                    }
        // 6) Fleeti settings (only if enabled by admin)
        if ($fleetiSettingsEnabled) {
            $formFields[] = Section::make('Paramètres Fleeti')
                ->description('Configurations pour Fleeti')
                ->collapsible()
                ->schema([
                    TextInput::make('fleeti_api_key')
                    ->label('Clé API Fleeti')
                    ->password(),

                TextInput::make('fleeti_timezone')
                    ->label('Fuseau horaire')
                    ->default('Europe/Paris'),
                                ]);
        }
        // 7) Optimum settings (only if enabled by admin)
        if ($optimumSettingsEnabled) {
            $formFields[] = Section::make('Paramètres Optimum')
                ->description('Configurations pour Optimum')
                ->collapsible()
                ->schema([
                    TextInput::make('optimum_client_id')
                    ->label('ID Client Optimum'),
                
                TextInput::make('optimum_client_secret')
                    ->label('Secret Client Optimum')
                    ->password(),
                                ]);
        }
        // 8) Wave settings (only if enabled by admin)
        if ($waveSettingsEnabled) {
            $formFields[] = Section::make('Paramètres Wave')
                ->description('Configurations pour Wave')
                ->collapsible()
                ->schema([
                    TextInput::make('wave_api_key')
                    ->label('Clé API Wave'),
                
                TextInput::make('wave_webhook_secret')
                    ->label('Secret Webhook Wave')
                    ->password(),
                                ]);
        }
        // 9) Trip settings (only if enabled by admin)
         if ($tripSettingsEnabled) {
             $formFields[] = Section::make('Paramètres Trip')
                 ->description('Configurations pour Trip')
                 ->collapsible()
                 ->schema([
            TextInput::make('x-api-key')
            ->label('Clé API')
            ->password(),
        
        TextInput::make('x-client_id')
            ->label('ID Client'),
        
        TextInput::make('x-partner_id')
            ->label('ID Partenaire'),        //         ]);
        ]);}

        // 10) TrackSafe settings (only if enabled by admin)
        if ($tracksafeSettingsEnabled) {
            $formFields[] = Section::make('Paramètres TrackSafe')
                ->description('Configurations pour TrackSafe')
                ->collapsible()
                ->schema([
                    TextInput::make('tracksafe_username')
                        ->label('Nom d\'utilisateur TrackSafe'),
                    TextInput::make('tracksafe_password')
                        ->label('Mot de passe TrackSafe')
                        ->password(),
                ]);
        }
        
        // If no settings are enabled by admin, show a placeholder message
        if (count($formFields) === 1) {
            $formFields[] = Section::make('Paramètres')
                ->description('Aucun paramètre n\'est disponible actuellement. Veuillez contacter votre administrateur pour activer des paramètres.')
                ->schema([]);
        }
        
        return $form->schema($formFields);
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

        // 1. Handle driver remainder settings
        $driverRemainder = $parseJson($settings['driver_remainder_max'] ?? null);
        if (is_array($driverRemainder)) {
            $data['driver_remainder_max'] = $driverRemainder['remainder_max'] ?? '';
            $data['driver_block_motor'] = $driverRemainder['block_motor'] ?? false;
        }

        // 2. Handle driver working hours settings
        $workingHours = $parseJson($settings['working_hours'] ?? null);
        if (is_array($workingHours)) {
            $data['work_start_time'] = $workingHours['start_time'] ?? null;
            $data['work_end_time'] = $workingHours['end_time'] ?? null;
        }

        // 3. Handle speed limit settings
        $speedLimit = $parseJson($settings['speed_limit_setting'] ?? null);
        if (is_array($speedLimit)) {
            $data['speed_limit'] = $speedLimit['speed_limit'] ?? '';
        }

        // 4. Handle mileage maintenance settings
        $mileageMaintenance = $parseJson($settings['mileage_maintenance'] ?? null);
        if (is_array($mileageMaintenance)) {
            $data['mileage_threshold'] = $mileageMaintenance['threshold'] ?? null;
        } 
        // 5. Handle Okontrol settings
        $okontrolParams = $parseJson($settings['okontrol_params'] ?? null);
        if (is_array($okontrolParams)) {
            $data['okontrol_user'] = $okontrolParams['okontrol_user'] ?? '';
            $data['okontrol_password'] = $okontrolParams['okontrol_password'] ?? '';
        }
        // 6. Handle Fleeti settings
        $fleetiParams = $parseJson($settings['fleeti_params'] ?? null);
        if (is_array($fleetiParams)) {
            $data['fleeti_api_key'] = $fleetiParams['fleeti_api_key'] ?? '';
            $data['fleeti_timezone'] = $fleetiParams['fleeti_timezone'] ?? 'Europe/Paris';
        }
        // 7. Handle Optimum settings
        $optimumParams = $parseJson($settings['optimum_params'] ?? null);
        if (is_array($optimumParams)) {
            $data['optimum_client_id'] = $optimumParams['optimum_client_id'] ?? '';
            $data['optimum_client_secret'] = $optimumParams['optimum_client_secret'] ?? '';
        }
        // 8. Handle Wave settings
        $waveParams = $parseJson($settings['wave_params'] ?? null);
        if (is_array($waveParams)) {
            $data['wave_api_key'] = $waveParams['wave_api_key'] ?? '';
            $data['wave_webhook_secret'] = $waveParams['wave_webhook_secret'] ?? '';
        }
        // 9. Handle Trip settings
        $tripSettings = $parseJson($settings['trip_settings'] ?? null);
        if (is_array($tripSettings)) {
            $data['x-api-key'] = $tripSettings['x-api-key'] ?? '';
            $data['x-client_id'] = $tripSettings['x-client_id'] ?? '';
            $data['x-partner_id'] = $tripSettings['x-partner_id'] ?? '';
        }

        // 10. Handle TrackSafe settings
        $tracksafeParams = $parseJson($settings['tracksafe_params'] ?? null);
        if (is_array($tracksafeParams)) {
            $data['tracksafe_username'] = $tracksafeParams['tracksafe_username'] ?? '';
            $data['tracksafe_password'] = $tracksafeParams['tracksafe_password'] ?? '';
        }

        // Log the prepared data for debugging
        Log::info('Form data prepared:', ['data' => $data]);
        
        // Fill the form with prepared data
        $form->fill($data);

        return $form;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([                
                Tables\Columns\TextColumn::make('id')
                    ->label('Paramètres configurés')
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
                        
                        // Check driver settings
                        if (isset($settings['driver_remainder_max'])) {
                            $services[] = 'Chauffeur';
                        }
                        
                        // Check working hours settings
                        if (isset($settings['working_hours'])) {
                            $services[] = 'Heures de travail';
                        }
                        
                        // Check vehicle settings
                        if (isset($settings['speed_limit_setting'])) {
                            $services[] = 'Véhicule';
                        }

                        // Check mileage maintenance settings
                        if (isset($settings['mileage_maintenance'])) {
                            $services[] = 'Seuil de kilométrage';
                        }

                        // Check Okontrol settings
                        if (isset($settings['okontrol_params'])) {
                            $okontrol = $parseJson($settings['okontrol_params']);
                            if (!empty($okontrol['enabled'])) {
                                $services[] = 'Okontrol';
                            }
                        }
                        // Check Fleeti settings
                        if (isset($settings['fleeti_params'])) {
                            $fleeti = $parseJson($settings['fleeti_params']);
                            if (!empty($fleeti['enabled'])) {
                                $services[] = 'Fleeti';
                            }
                        }
                        // Check Optimum settings
                        if (isset($settings['optimum_params'])) {
                            $optimum = $parseJson($settings['optimum_params']);
                            if (!empty($optimum['enabled'])) {
                                $services[] = 'Optimum';
                            }
                        }
                        // Check Wave settings
                        if (isset($settings['wave_params'])) {
                            $wave = $parseJson($settings['wave_params']);
                            if (!empty($wave['enabled'])) {
                                $services[] = 'Wave';
                            }
                        }
                        // Check Trip settings
                        if (isset($settings['trip_settings'])) {
                            $trip = $parseJson($settings['trip_settings']);
                            if (!empty($trip['enabled'])) {
                                $services[] = 'Trip';
                            }
                        }

                        // Check TrackSafe settings
                        if (isset($settings['tracksafe_params'])) {
                            $tracksafe = $parseJson($settings['tracksafe_params']);
                            if (!empty($tracksafe['enabled'])) {
                                $services[] = 'TrackSafe';
                            }
                        }
                        
                        return !empty($services) ? implode(', ', $services) : 'Aucun paramètre configuré';
                    }),
                    
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Dernière modification')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                // No bulk actions needed for this resource
            ]);
    }
    
    
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('company_account_id', Auth::user()->company_account_id);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanyAccountSettings::route('/'),
            'create' => Pages\CreateCompanyAccountSettings::route('/create'),
            'edit' => Pages\EditCompanyAccountSettings::route('/{record}/edit'),
        ];
    }
}
