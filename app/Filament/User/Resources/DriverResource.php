<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\DriverResource\Pages;
use App\Models\Driver;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Illuminate\Support\Facades\Notification as LaravelNotification;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Notifications\DriverPasswordNotification;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Cheesegrits\FilamentGoogleMaps\Fields\Geocomplete;

class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    
    protected static ?string $navigationGroup = 'Gestion de conducteurs';
    protected static ?string $navigationLabel = 'Conducteurs';


    protected static ?int $navigationSort = 1;
    
    public static function getPluralModelLabel(): string
    {
        return 'Conducteurs';
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Hidden field for company_account_id
                Forms\Components\Hidden::make('company_account_id')
                    ->default(fn () => Auth::user()->company_account_id),
                    
                Forms\Components\Tabs::make('Information du conducteur')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Informations')
                            ->schema([
                                Forms\Components\TextInput::make('full_name')
                                    ->required()
                                    ->label('Nom Complet')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('username')
                                    ->required()
                                    ->label('Nom d\'utilisateur')
                                    ->unique(ignorable: fn ($record) => $record)
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('phone_number')
                                    ->tel()
                                    ->label('Numéro de téléphone')
                                    ->required(),
                                Geocomplete::make('address')
                                    ->maxLength(255)
                                    ->label('Adresse'),

                                Forms\Components\Toggle::make('is_active')
                                    ->required()
                                    ->default(true),
                            ]),
                        

                            
                        Forms\Components\Tabs\Tab::make('Identification')
                            ->schema([
                                Forms\Components\TextInput::make('cni_number')
                                    ->label('CNI Number')
                                    ->maxLength(255)
                                    ->required(),
                                Forms\Components\FileUpload::make('cni_file')
                                    ->label('CNI Document')
                                    ->image()
                                    ->directory('driver-cni')
                                    ->preserveFilenames()
                                    ->maxSize(5120),
                                Forms\Components\FileUpload::make('profile_picture')
                                    ->label('Photo de profil')
                                    ->image()
                                    ->directory('driver-profiles')
                                    ->preserveFilenames()
                                    ->maxSize(5120),
                            ]),
                            
                        Forms\Components\Tabs\Tab::make('Driver License')
                            ->schema([
                                Forms\Components\TextInput::make('pc_number')
                                    ->label('Numéro de permis')
                                    ->maxLength(255)
                                    ->required(),
                                Forms\Components\TextInput::make('pc_category')
                                    ->label('Catégorie de permis')
                                    ->maxLength(255),
                                Forms\Components\DatePicker::make('pc_delivery_date')
                                    ->label('Date de délivrance du permis'),
                                Forms\Components\TextInput::make('pc_delivery_lieu')
                                    ->label('Lieu de délivrance du permis')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('pc_validity_duration')
                                    ->label('Durée de validité du permis')
                                    ->maxLength(255),
                                Forms\Components\FileUpload::make('pc_file')
                                    ->label('Document du permis')
                                    ->image()
                                    ->directory('driver-licenses')
                                    ->preserveFilenames()
                                    ->maxSize(5120),
                            ]),
                            
                        
                    ])
                    ->columnSpan('full'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('username')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('phone_number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueLabel('Active Drivers')
                    ->falseLabel('Inactive Drivers')
                    ->placeholder('All Drivers'),
            ])
            ->actions([
                Tables\Actions\Action::make('resetPassword')
                    ->label('Reset Password')
                    ->icon('heroicon-o-key')
                    ->requiresConfirmation()
                    ->action(function (Driver $record) {
                        // Generate new password
                        $password = \App\Services\PasswordGenerator::generate();
                        
                        // Set the new password
                        $record->set_password($password);
                        $record->save();
                        
                        // Send notification with the new password to the connected user
                        $user = \Illuminate\Support\Facades\Auth::user();
                        $user->notify(new \App\Notifications\DriverPasswordNotification(
                            password: $password,
                            driverFullName: $record->full_name,
                        )); 
                        //send a success notification
                        Notification::make()
                            ->title('Password Reset Successful')
                            ->body('An email has been sent to ' . Auth::user()->email . ' with the new password.')
                            ->success()
                            ->send();                  
                     }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (Driver $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                    ->icon(fn (Driver $record): string => $record->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn (Driver $record): string => $record->is_active ? 'danger' : 'success')
                    ->action(fn (Driver $record) => $record->update(['is_active' => !$record->is_active])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activateBulk')
                        ->label('Activate Selected')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn (Builder $query) => $query->update(['is_active' => true])),
                    Tables\Actions\BulkAction::make('deactivateBulk')
                        ->label('Deactivate Selected')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->action(fn (Builder $query) => $query->update(['is_active' => false])),
                ]),
            ]);
    }
    
    public static function getRelations(): array
    {
        return [];
    }
    
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDrivers::route('/'),
            'create' => Pages\CreateDriver::route('/create'),
            'edit' => Pages\EditDriver::route('/{record}/edit'),
            'view' => Pages\ViewDriver::route('/{record}'),
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        // Always filter by company
        $query = $query->where('company_account_id', $user->company_account_id);

        // If not a super user, only show assigned drivers
        if (!$user->is_super_user) {
            $assignedDrivers = $user->assigned_drivers ?? [];
            $query->whereIn('id', $assignedDrivers);
        }

        return $query;
    }
}