<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\ClaimNoticeResource\Pages;
use App\Models\ClaimNotice;
use App\Models\Driver;
use App\Models\Vehicle;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker; // Added
use Filament\Forms\Components\Tabs; // Added
use Filament\Forms\Components\Tabs\Tab; // Added
use Filament\Forms\Components\Section; // Added
use Filament\Forms\Form;
use Filament\Forms\Set; // Added
use Filament\Resources\Resource;    
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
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
                        Tab::make('Details sinistre')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Section::make('Informations')
                                    ->schema([
                                        DateTimePicker::make('claim_date')
                                            ->label('Date du sinistre')
                                            ->required(),
                                        
                                        TextInput::make('claim_location')
                                            ->label('Lieu')
                                            ->required(),
                                        
                                        Checkbox::make('is_insured_salaryman')
                                            ->label('Assuré salarié?'),
                                        
                                        Radio::make('finding_amicably')
                                            ->label('Rapport de règlement amical?')
                                            ->options([
                                                'oui' => 'Oui',
                                                'non' => 'Non',
                                            ]),
                                        
                                        Textarea::make('comment')
                                            ->label('Détails du sinistre')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                    ])->columns(2),
                            ]),
                        Tab::make('Conducteurs et véhicules')
                            ->icon('heroicon-o-users')
                            ->schema([
                                Section::make('Véhicules')
                                    ->schema([
                                        Select::make('vehicle_id')
                                            ->label('Véhicule')
                                            ->relationship(
                                                name: 'vehicle',
                                                titleAttribute: 'plate_number',
                                                modifyQueryUsing: fn (Builder $query) => $query->where('company_account_id', Auth::user()->company_account_id)
                                            )
                                            ->searchable()
                                            ->preload()
                                            ->required(),
                                    ]),
                                Section::make('Informations sur le conducteur')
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
                                            ->live() // Make the field live
                                            ->afterStateUpdated(function (Set $set, ?string $state) { // Populate driver fields
                                                if ($state) {
                                                    $driver = Driver::find($state);
                                                    if ($driver) {
                                                        $set('pc_number', $driver->pc_number);
                                                        $set('pc_delivrance_date', $driver->pc_delivery_date);
                                                        $set('categorie', $driver->pc_category);
                                                        $set('pc_validity_duration', $driver->pc_validity_duration);
                                                        $set('pc_delivrance_lieu', $driver->pc_delivery_lieu);
                                                    } else {
                                                        // Clear fields if driver not found or selection cleared
                                                        $set('pc_number', null);
                                                        $set('pc_delivrance_date', null);
                                                        $set('categorie', null);
                                                        $set('pc_validity_duration', null);
                                                        $set('pc_delivrance_lieu', null);
                                                    }
                                                } else {
                                                    // Clear fields if selection cleared
                                                    $set('pc_number', null);
                                                    $set('pc_delivrance_date', null);
                                                    $set('categorie', null);
                                                    $set('pc_validity_duration', null);
                                                    $set('pc_delivrance_lieu', null);
                                                }
                                            })
                                            ->required(),
                                        TextInput::make('pc_number')
                                            ->label('Numéro de permis')
                                            ->readOnly(),
                                        DatePicker::make('pc_delivrance_date')
                                            ->label('Date de délivrance du permis'),
                                        TextInput::make('categorie')
                                            ->label('Catégorie de permis')
                                            ->readOnly(),
                                        TextInput::make('pc_validity_duration')
                                            ->label('Validité du permis (Années)')
                                            ->readOnly(),
                                        TextInput::make('pc_delivrance_lieu')
                                            ->label('Lieu de délivrance du permis')
                                            ->readOnly(),
                                    ])->columns(2),
                            ]),
                        Tab::make('Documents')
                            ->icon('heroicon-o-paper-clip')
                            ->schema([
                                FileUpload::make('files')
                                    ->label('Documents de sinistre')
                                    ->multiple()
                                    ->directory('claim-notices')
                                    ->maxFiles(5)
                                    ->acceptedFileTypes(['image/*', 'application/pdf'])
                                    ->columnSpanFull(),
                            ]),
                    ])->columnSpanFull(), // Ensure Tabs span the full width
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('claim_date')
                    ->dateTime('d-m-Y H:i')
                    ->sortable()
                    ->label('Date du sinistre')
                    ->searchable(),
                
                TextColumn::make('claim_location')
                    ->label('Lieu du sinistre')
                    ->sortable()
                    ->searchable(),
                
                TextColumn::make('vehicle.plate_number')
                    ->label('Véhicule')
                    ->sortable()
                    ->searchable(),
                
                TextColumn::make('vehicle.insurancePolicy.policy_number')
                    ->label('Numéro de police')
                    ->sortable()
                    ->searchable(),
                
                TextColumn::make('driver.full_name')
                    ->label('Conducteur')
                    ->sortable()
                    ->searchable(),
                
                TextColumn::make('finding_amicably')
                    ->label('Amicable')
                    ->formatStateUsing(fn (string $state): string => 
                        match ($state) {
                            'oui' => 'Yes',
                            'non' => 'No',
                            default => $state,
                        }
                    ),
                
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string =>
                        match ($state) {
                            'pending' => 'warning',
                            'submitted' => 'info',
                            'approved' => 'success',
                            'rejected' => 'danger',
                            default => 'gray',
                        }
                    ),
                
                TextColumn::make('created_at')
                    ->dateTime('d-m-Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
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
                ->latest();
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
            ->latest();
    }
}
