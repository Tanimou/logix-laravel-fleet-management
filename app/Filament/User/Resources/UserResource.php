<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\UserResource\Pages;
use App\Models\User;
use App\Models\Profile;
use App\Models\Driver;
use App\Notifications\SetupPasswordNotification;
use Filament\Forms\Components\{
    TextInput,
    Select,
    Toggle,
    Section,
    Grid,
    Tabs,
    Fieldset,
    Hidden
};
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationGroup = 'Paramètres';
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $recordTitleAttribute = 'full_name';
    protected static ?string $navigationLabel = 'Utilisateurs';

    protected static ?int $navigationSort = 5;
    public static function getPluralModelLabel(): string
    {
        return 'Utilisateurs';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Tabs::make('User Management')
                ->tabs([
                    Tabs\Tab::make('Personal Information')
                        ->icon('heroicon-o-user')
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    TextInput::make('full_name')
                                        ->label('Nom et Prénoms')
                                        ->required()
                                        ->maxLength(255),
                                    
                                    TextInput::make('phone_number')
                                        ->label('Numéro téléphone')
                                        ->tel()
                                        ->telRegex('/^[0-9\+\-\(\)\/\s]*$/')
                                        ->maxLength(30),
                                ]),
                                
                            Grid::make(2)
                                ->schema([
                                    TextInput::make('username')
                                        ->label('Nom utilisateur')
                                        ->unique(ignoreRecord: true)
                                        ->required()
                                        ->maxLength(255),
                                        
                                    TextInput::make('email')
                                        ->label('Email')
                                        ->email()
                                        ->unique(ignoreRecord: true)
                                        ->required()
                                        ->maxLength(255),
                                ]),
                        ]),
                        
                    Tabs\Tab::make('Role & Access')
                        ->icon('heroicon-o-shield-check')
                        ->schema([
                            Grid::make(1)
                                ->schema([
                                    Hidden::make('company_account_id')
                                        ->default(fn () => Auth::user()->company_account_id),
                                        
                                    Select::make('profile_id')
                                        ->label('Profil')
                                        ->options(function () {
                                            // Only show profiles from the current company
                                            return Profile::where('company_account_id', Auth::user()->company_account_id)
                                                ->orderBy('profile_name')
                                                ->pluck('profile_name', 'id')
                                                ->toArray();
                                        })
                                        ->searchable()
                                        ->required(),
                                ]),
                                
                            Fieldset::make('Account Status')
                                ->schema([
                                    Toggle::make('is_active')
                                        ->label('Compte actif?')
                                        ->helperText('Désactiver pour suspendre temporairement l\'accès')
                                        ->default(true),
                                ]),
                        ]),
                        
                    

                    Tabs\Tab::make('Assigned Drivers')
                        ->icon('heroicon-o-user-group')
                        ->schema([
                            Section::make('Conducteurs assignés')
                                ->schema([
                                    Select::make('assigned_drivers')
                                        ->label('Conducteurs')
                                        ->multiple()
                                        ->options(function () {
                                            // Only show drivers from the same company
                                            return Driver::where('company_account_id', Auth::user()->company_account_id)
                                                ->get()
                                                ->mapWithKeys(fn ($driver) => [
                                                    $driver->id => $driver->full_name
                                                ])
                                                ->toArray();
                                        })
                                        ->searchable()
                                        ->preload()
                                        ->helperText('Sélectionnez les conducteurs à assigner à cet utilisateur'),
                                ]),
                        ]),
                ])
                ->columnSpanFull(),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Nom complet')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('username')
                    ->label('Nom utilisateur')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('profile.profile_name')
                    ->label('Profil')
                    ->sortable(),
                    
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('profile')
                    ->relationship('profile', 'profile_name')
                    ->label('Profile')

                    ->preload() // Preload options for better performance
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('activer')
                    ->label(fn (User $record): string => $record->is_active ? 'Désactiver' : 'Activer')
                    ->icon(fn (User $record): string => $record->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->action(fn (User $record) => $record->update(['is_active' => !$record->is_active])),
                Tables\Actions\Action::make('resetPassword')
                    ->label('Réinitialiser le mot de passe')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Envoi de réinitialisation de mot de passe')
                    ->modalDescription('Cela enverra un e-mail de réinitialisation de mot de passe à l\'utilisateur. L\'utilisateur pourra définir un nouveau mot de passe en suivant le lien dans l\'e-mail.')
                    ->modalSubmitActionLabel('Oui, envoyer l\'e-mail')
                    ->action(function (User $record): void {
                        // Generate a password reset token
                        $token = Str::random(60);
                        
                        // Save the token to the user record
                        $record->update([
                            'password_reset_token' => $token,
                        ]);
                        
                        // Send the password setup notification
                        $record->notify(new SetupPasswordNotification($token));
                        
                        // Show success notification
                        Notification::make()
                            ->title('Réinitialisation de mot de passe envoyée')
                            ->body('L\'utilisateur recevra un e-mail avec des instructions pour réinitialiser son mot de passe.')
                            ->success()
                            ->send();
                    }),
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // Only show users from the current company
        return parent::getEloquentQuery()
            ->where('company_account_id', Auth::user()->company_account_id);
    }
}