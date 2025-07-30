<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\IncidentParameterResource\Pages;
use App\Models\CompanyAccountSettings;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Grid;

class IncidentParameterResource extends Resource
{
    protected static ?string $model = CompanyAccountSettings::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = 'Paramétrage des Incidents';

    protected static ?string $navigationGroup = 'Paramètres';

    protected static ?int $navigationSort = 15;

    public static function getPluralModelLabel(): string
    {
        return 'Paramétrage des Incidents';
    }

    public static function getModelLabel(): string
    {
        return 'Paramètre d\'Incident';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Configuration des Alertes d\'Incidents')
                    ->description('Définissez le nombre d\'alertes tolérées avant qu\'elles soient considérées comme des fautes')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('settings.incident_parameters.speed_limit.tolerance_count')
                                    ->label('Nombre d\'alertes de dépassement de vitesse tolérées')
                                    ->helperText('Nombre d\'alertes de dépassement de vitesse avant considération comme faute')
                                    ->numeric()
                                    ->default(3)
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->required()
                                    ->suffix('alertes'),

                                Toggle::make('settings.incident_parameters.speed_limit.enabled')
                                    ->label('Alertes de vitesse activées')
                                    ->default(true)
                                    ->helperText('Activer/désactiver les alertes de dépassement de vitesse'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('settings.incident_parameters.geofence_violation.tolerance_count')
                                    ->label('Nombre d\'alertes de sortie de zone de travail tolérées')
                                    ->helperText('Nombre d\'alertes de sortie de zone de travail avant considération comme faute')
                                    ->numeric()
                                    ->default(2)
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->suffix('alertes'),

                                Toggle::make('settings.incident_parameters.geofence_violation.enabled')
                                    ->label('Alertes de géofencing activées')
                                    ->default(false)
                                    ->helperText('Activer/désactiver les alertes de sortie de zone de travail'),
                            ]),
                                                Grid::make(2)
                            ->schema([
                                TextInput::make('settings.incident_parameters.parking_violation.tolerance_count')
                                    ->label('Nombre d\'alertes de sortie de zone de stationnement tolérées')
                                    ->helperText('Nombre d\'alertes de sortie de zone de stationnement avant considération comme faute')
                                    ->numeric()
                                    ->default(2)
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->suffix('alertes'),

                                Toggle::make('settings.incident_parameters.parking_violation.enabled')
                                    ->label('Alertes de stationnement activées')
                                    ->default(false)
                                    ->helperText('Activer/désactiver les alertes de sortie de zone de stationnement'),
                            ]),


    

                        Grid::make(2)
                            ->schema([
                                TextInput::make('settings.incident_parameters.working_hours_violation.tolerance_count')
                                    ->label('Nombre d\'alertes d\'horaires tolérées')
                                    ->helperText('Nombre d\'alertes de violation d\'horaires avant considération comme faute')
                                    ->numeric()
                                    ->default(3)
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->suffix('alertes'),

                                Toggle::make('settings.incident_parameters.working_hours_violation.enabled')
                                    ->label('Alertes d\'horaires activées')
                                    ->default(false)
                                    ->helperText('Activer/désactiver les alertes de violation d\'horaires de travail'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('settings.incident_parameters.absent_driver.tolerance_count')
                                    ->label('Nombre d\'alertes d\'absence tolérées')
                                    ->helperText('Nombre d\'alertes d\'absence de conducteur avant considération comme faute')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->maxValue(50)
                                    ->suffix('alertes'),

                                Toggle::make('settings.incident_parameters.absent_driver.enabled')
                                    ->label('Alertes d\'absence activées')
                                    ->default(false)
                                    ->helperText('Activer/désactiver les alertes de conducteur absent'),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Configuration Avancée')
                    ->description('Paramètres avancés pour la gestion des incidents')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('settings.incident_parameters.notification_frequency')
                                    ->label('Fréquence de notification (minutes)')
                                    ->helperText('Délai minimum entre deux notifications du même type')
                                    ->numeric()
                                    ->default(30)
                                    ->minValue(5)
                                    ->maxValue(1440)
                                    ->suffix('minutes'),

                                Toggle::make('settings.incident_parameters.auto_escalation')
                                    ->label('Escalade automatique')
                                    ->default(false)
                                    ->helperText('Escalader automatiquement vers les administrateurs'),
                            ]),
                    ])
                    ->columnSpanFull()
                    ->collapsed(),
            ])
            ->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('companyAccount.company.name')
                    ->label('Entreprise')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('speed_limit_tolerance')
                    ->label('Seuil Vitesse')
                    ->getStateUsing(function ($record) {
                        $settings = $record->settings ?? [];
                        return $settings['incident_parameters']['speed_limit']['tolerance_count'] ?? 'Non défini';
                    })
                    ->suffix(' alertes')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\IconColumn::make('speed_limit_enabled')
                    ->label('Vitesse Activée')
                    ->getStateUsing(function ($record) {
                        $settings = $record->settings ?? [];
                        return $settings['incident_parameters']['speed_limit']['enabled'] ?? false;
                    })
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('geofence_tolerance')
                    ->label('Seuil Géofencing')
                    ->getStateUsing(function ($record) {
                        $settings = $record->settings ?? [];
                        return $settings['incident_parameters']['geofence_violation']['tolerance_count'] ?? 'Non défini';
                    })
                    ->suffix(' alertes')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('working_hours_tolerance')
                    ->label('Seuil Horaires')
                    ->getStateUsing(function ($record) {
                        $settings = $record->settings ?? [];
                        return $settings['incident_parameters']['working_hours_violation']['tolerance_count'] ?? 'Non défini';
                    })
                    ->suffix(' alertes')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('absent_driver_tolerance')
                    ->label('Seuil Absence')
                    ->getStateUsing(function ($record) {
                        $settings = $record->settings ?? [];
                        return $settings['incident_parameters']['absent_driver']['tolerance_count'] ?? 'Non défini';
                    })
                    ->suffix(' alertes')
                    ->badge()
                    ->color('danger'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Dernière Modification')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Modifier'),
            ])
            ->bulkActions([
                // No bulk actions needed for settings
            ])
            ->emptyStateHeading('Aucun paramétrage configuré')
            ->emptyStateDescription('Créez votre première configuration de paramètres d\'incidents.')
            ->emptyStateIcon('heroicon-o-exclamation-triangle');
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
            'index' => Pages\ListIncidentParameters::route('/'),
            'create' => Pages\CreateIncidentParameter::route('/create'),
            'edit' => Pages\EditIncidentParameter::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('company_account_id', Auth::user()->company_account_id)
            ->with('companyAccount');
    }

    public static function canCreate(): bool
    {
        // Only allow creation if no settings exist for the company
        return !CompanyAccountSettings::where('company_account_id', Auth::user()->company_account_id)->exists();
    }
}
