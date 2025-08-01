<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\ClaimNoticeResource\Pages;
use App\Models\ClaimNotice;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\User;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;    
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ClaimNoticeResource extends Resource
{
    protected static ?string $model = ClaimNotice::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';
    
    protected static ?string $navigationGroup = 'Gestion de sinistres';

    protected static ?string $navigationLabel = 'Sinistres';
    
    public static function getPluralModelLabel(): string
    {
        return 'Sinistres';
    }
    
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('ClaimNoticeTabs')
                    ->tabs([
                        Tab::make('Informations générales')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Détails de l\'incident')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                DateTimePicker::make('claim_date')
                                                    ->label('Date du sinistre')
                                                    ->required()
                                                    ->default(now()),
                                                
                                                Select::make('incident_type')
                                                    ->label('Type d\'incident')
                                                    ->options(ClaimNotice::getIncidentTypes())
                                                    ->searchable()
                                                    ->required(),
                                            ]),
                                        
                                        TextInput::make('claim_location')
                                            ->label('Lieu du sinistre')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        
                                        Grid::make(3)
                                            ->schema([
                                                Select::make('status')
                                                    ->label('Statut')
                                                    ->options(ClaimNotice::getStatusOptions())
                                                    ->default(ClaimNotice::STATUS_OPEN)
                                                    ->required(),
                                                
                                                Select::make('priority')
                                                    ->label('Priorité')
                                                    ->options(ClaimNotice::getPriorityOptions())
                                                    ->default(ClaimNotice::PRIORITY_MEDIUM)
                                                    ->required(),
                                                
                                                TextInput::make('insurance_reference')
                                                    ->label('Référence assurance')
                                                    ->maxLength(255),
                                            ]),
                                        
                                        Textarea::make('comment')
                                            ->label('Description détaillée')
                                            ->rows(4)
                                            ->maxLength(1000)
                                            ->columnSpanFull(),
                                    ])->columns(1),
                            ]),
                            
                        Tab::make('Conducteur et véhicule')
                            ->icon('heroicon-o-users')
                            ->schema([
                                Section::make('Véhicule impliqué')
                                    ->schema([
                                        Select::make('vehicle_id')
                                            ->label('Véhicule')
                                            ->relationship(
                                                name: 'vehicle',
                                                titleAttribute: 'plate_number',
                                                modifyQueryUsing: fn (Builder $query) => $query->where('company_account_id', Auth::user()->company_account_id)
                                            )
                                            ->getOptionLabelFromRecordUsing(fn ($record) => 
                                                "{$record->plate_number} - {$record->model} "
                                            )
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                    ]),
                                    
                                Section::make('Conducteur')
                                    ->schema([
                                        Select::make('driver_id')
                                            ->label('Conducteur')
                                            ->relationship(
                                                name: 'driver',
                                                titleAttribute: 'full_name',
                                                modifyQueryUsing: fn (Builder $query) => $query->where('company_account_id', Auth::user()->company_account_id)
                                            )
                                            ->searchable()
                                            ->preload()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, ?string $state) {
                                                if ($state) {
                                                    $driver = Driver::find($state);
                                                    if ($driver) {
                                                        $set('pc_number', $driver->pc_number);
                                                        $set('pc_delivrance_date', $driver->pc_delivery_date);
                                                        $set('categorie', $driver->pc_category);
                                                        $set('pc_validity_duration', $driver->pc_validity_duration);
                                                        $set('pc_delivrance_lieu', $driver->pc_delivery_lieu);
                                                    }
                                                } else {
                                                    $set('pc_number', null);
                                                    $set('pc_delivrance_date', null);
                                                    $set('categorie', null);
                                                    $set('pc_validity_duration', null);
                                                    $set('pc_delivrance_lieu', null);
                                                }
                                            })
                                            ->required(),
                                            
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('pc_number')
                                                    ->label('Numéro de permis')
                                                    ->readOnly(),
                                                    
                                                DatePicker::make('pc_delivrance_date')
                                                    ->label('Date de délivrance'),
                                            ]),
                                            
                                        Grid::make(3)
                                            ->schema([
                                                TextInput::make('categorie')
                                                    ->label('Catégorie de permis')
                                                    ->readOnly(),
                                                    
                                                TextInput::make('pc_validity_duration')
                                                    ->label('Validité (années)')
                                                    ->readOnly(),
                                                    
                                                TextInput::make('pc_delivrance_lieu')
                                                    ->label('Lieu de délivrance')
                                                    ->readOnly(),
                                            ]),
                                    ]),
                                    
                                Section::make('Informations complémentaires')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                Toggle::make('is_insured_salaryman')
                                                    ->label('Assuré salarié')
                                                    ->default(false),
                                                    
                                                Radio::make('finding_amicably')
                                                    ->label('Constat amiable')
                                                    ->options([
                                                        'oui' => 'Oui',
                                                        'non' => 'Non',
                                                    ])
                                                    ->inline(),
                                            ]),
                                    ]),
                            ]),
                            
                        Tab::make('Coûts et résolution')
                            ->icon('heroicon-o-currency-dollar')
                            ->schema([
                                Section::make('Estimation des coûts')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('estimated_cost')
                                                    ->label('Coût estimé (FCFA)')
                                                    ->numeric()
                                                    ->prefix('FCFA')
                                                    ->step(0.01),
                                                    
                                                TextInput::make('actual_cost')
                                                    ->label('Coût réel (FCFA)')
                                                    ->numeric()
                                                    ->prefix('FCFA')
                                                    ->step(0.01),
                                            ]),
                                    ]),
                                    
                                Section::make('Résolution')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                DateTimePicker::make('resolved_at')
                                                    ->label('Date de résolution')
                                                    ->visible(fn ($get) => $get('status') === ClaimNotice::STATUS_RESOLVED),
                                                    
                                                Select::make('resolved_by')
                                                    ->label('Résolu par')
                                                    ->relationship('resolvedByUser', 'name')
                                                    ->searchable()
                                                    ->visible(fn ($get) => $get('status') === ClaimNotice::STATUS_RESOLVED),
                                            ]),
                                            
                                        Textarea::make('resolution_details')
                                            ->label('Détails de la résolution')
                                            ->rows(3)
                                            ->maxLength(1000)
                                            ->visible(fn ($get) => in_array($get('status'), [ClaimNotice::STATUS_RESOLVED, ClaimNotice::STATUS_CLOSED]))
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                            
                        Tab::make('Documents')
                            ->icon('heroicon-o-paper-clip')
                            ->schema([
                                Section::make('Pièces jointes')
                                    ->schema([
                                        FileUpload::make('files')
                                            ->label('Documents du sinistre')
                                            ->multiple()
                                            ->directory('claim-notices')
                                            ->maxFiles(10)
                                            ->acceptedFileTypes(['image/*', 'application/pdf', '.doc', '.docx'])
                                            ->maxSize(5120) // 5MB
                                            ->helperText('Formats acceptés: Images, PDF, Word. Maximum 10 fichiers de 5MB chacun.')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull()
                    ->persistTabInQueryString(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('claim_date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->label('Date')
                    ->searchable(),
                
                BadgeColumn::make('status')
                    ->label('Statut')
                    ->formatStateUsing(fn (string $state): string => ClaimNotice::getStatusOptions()[$state] ?? $state)
                    ->colors([
                        'warning' => ClaimNotice::STATUS_OPEN,
                        'info' => ClaimNotice::STATUS_IN_PROGRESS,
                        'success' => ClaimNotice::STATUS_RESOLVED,
                        'secondary' => ClaimNotice::STATUS_CLOSED,
                        'danger' => ClaimNotice::STATUS_CANCELLED,
                    ]),
                
                BadgeColumn::make('incident_type')
                    ->label('Type')
                    ->formatStateUsing(fn (?string $state): string => 
                        $state ? (ClaimNotice::getIncidentTypes()[$state] ?? $state) : 'Non spécifié'
                    )
                    ->color('primary'),
                
                BadgeColumn::make('priority')
                    ->label('Priorité')
                    ->formatStateUsing(fn (string $state): string => ClaimNotice::getPriorityOptions()[$state] ?? $state)
                    ->colors([
                        'secondary' => ClaimNotice::PRIORITY_LOW,
                        'info' => ClaimNotice::PRIORITY_MEDIUM,
                        'warning' => ClaimNotice::PRIORITY_HIGH,
                        'danger' => ClaimNotice::PRIORITY_CRITICAL,
                    ]),
                
                TextColumn::make('claim_location')
                    ->label('Lieu')
                    ->limit(30)
                    ->searchable(),
                
                TextColumn::make('vehicle.plate_number')
                    ->label('Véhicule')
                    ->sortable()
                    ->searchable(),
                
                TextColumn::make('driver.full_name')
                    ->label('Conducteur')
                    ->sortable()
                    ->searchable(),
                
                TextColumn::make('estimated_cost')
                    ->label('Coût estimé')
                    ->money('XOF')
                    ->sortable()
                    ->toggleable(),
                
                TextColumn::make('actual_cost')
                    ->label('Coût réel')
                    ->money('XOF')
                    ->sortable()
                    ->toggleable(),
                
                TextColumn::make('resolution_time')
                    ->label('Temps résolution')
                    ->suffix(' jours')
                    ->getStateUsing(fn ($record) => $record->resolution_time)
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('created_at')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(ClaimNotice::getStatusOptions()),
                    
                SelectFilter::make('incident_type')
                    ->label('Type d\'incident')
                    ->options(ClaimNotice::getIncidentTypes()),
                    
                SelectFilter::make('priority')
                    ->label('Priorité')
                    ->options(ClaimNotice::getPriorityOptions()),
            ])
            ->actions([
                Action::make('resolve')
                    ->label('Résoudre')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status !== ClaimNotice::STATUS_RESOLVED)
                    ->form([
                        Textarea::make('resolution_details')
                            ->label('Détails de la résolution')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $record->resolve($data['resolution_details'], Auth::id());
                        
                        Notification::make()
                            ->title('Incident résolu')
                            ->success()
                            ->send();
                    }),
                    
                Action::make('reopen')
                    ->label('Rouvrir')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn ($record) => $record->status === ClaimNotice::STATUS_RESOLVED)
                    ->form([
                        Textarea::make('reason')
                            ->label('Raison de la réouverture')
                            ->rows(2),
                    ])
                    ->action(function ($record, array $data) {
                        $record->reopen($data['reason'] ?? null);
                        
                        Notification::make()
                            ->title('Incident rouvert')
                            ->success()
                            ->send();
                    }),
                    
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('claim_date', 'desc');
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
            'index' => Pages\ListClaimNotices::route('/'),
            'create' => Pages\CreateClaimNotice::route('/create'),
            'edit' => Pages\EditClaimNotice::route('/{record}/edit'),
            'view' => Pages\ViewClaimNotice::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $query = parent::getEloquentQuery();
        
        if (!$user) {
            return $query->whereRaw('1=0'); // No results if no user
        }
        
        // For super users, get all claims for active company vehicles
        if ($user->is_super_user) {
            $activeVehicleIds = Vehicle::where('company_account_id', $user->company_account_id)
                                      ->where('is_active', true)
                                      ->pluck('id')
                                      ->toArray();
            
            return $query
                ->whereIn('vehicle_id', $activeVehicleIds)
                ->latest('claim_date');
        }
        
        // For non-super users, check if they have a profile
        if (!$user->profile) {
            return $query->whereRaw('1=0'); // No results if no profile
        }
        
        // Get active vehicles from the user's profile vehicles
        $userVehicleIds = $user->profile->vehicles ?? [];
        
        if (empty($userVehicleIds)) {
            return $query->whereRaw('1=0'); // No results if no allowed vehicles
        }
        
        $activeVehicleIds = Vehicle::whereIn('id', $userVehicleIds)
                                  ->where('is_active', true)
                                  ->pluck('id')
                                  ->toArray();
        
        if (empty($activeVehicleIds)) {
            return $query->whereRaw('1=0'); // No results if no active vehicles
        }
        
        return $query
            ->whereIn('vehicle_id', $activeVehicleIds)
            ->latest('claim_date');
    }
}
