<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Models\CompanyAccount;
use App\Models\Profile;
use App\Notifications\SetupPasswordNotification;
use Filament\Forms\Components\{
    TextInput,
    Select,
    Toggle,
    Section,
    Grid,
    Tabs,
    Fieldset,
    Card,
    FileUpload
};
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Tables\Filters\{SelectFilter, TernaryFilter};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationGroup = 'Companies';
    protected static ?string $navigationIcon = 'heroicon-o-user';
    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getNavigationLabel(): string
    {
        return 'Users';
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
                                        ->maxLength(255)
                                        ->afterStateUpdated(function ($state, $record) {
                                            if ($record && $record->email !== $state) {
                                                $token = Str::random(64);
                                                $record->update([
                                                    'password_reset_token' => $token
                                                ]);
                                                $record->notify(new SetupPasswordNotification($token));
                                                
                                                Notification::make()
                                                    ->title('Password reset email sent')
                                                    ->body('An email has been sent to ' . $state . ' to set up their password.')
                                                    ->success()
                                                    ->send();
                                            }
                                        }),
                                ]),
                        ]),
                    
                    Tabs\Tab::make('Company & Role')
                        ->icon('heroicon-o-building-office')
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    Select::make('company_account_id')
                                        ->label('Compagnie')
                                        ->options(
                                            CompanyAccount::with('company')
                                                ->get()
                                                ->mapWithKeys(fn ($account) => [
                                                    $account->id => $account->company ? $account->company->name : 'Unknown',
                                                ])
                                        )
                                        ->searchable()
                                        ->required(),
                                        
                                    // Select::make('profile_id')
                                    //     ->label('Profil')
                                    //     ->options(
                                    //         Profile::orderBy('profile_name')
                                    //             ->pluck('profile_name', 'id')
                                    //             ->toArray()
                                    //     )
                                    //     ->searchable()
                                        //->required(),
                                ]),
                                
                            Fieldset::make('Permissions')
                                ->schema([
                                    Toggle::make('is_super_user')
                                        ->label('Super utilisateur?')
                                        ->helperText('Les super utilisateurs ont accès à toutes les fonctionnalités')
                                        ->default(true),
                                        
                                    Toggle::make('is_active')
                                        ->label('Compte actif?')
                                        ->helperText('Désactiver pour suspendre temporairement l\'accès')
                                        ->default(true),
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
                    ->label('Nom et Prénoms')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('username')
                    ->label('Nom utilisateur')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('companyAccount.company.name')
                    ->label('Compagnie')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('profile.profile_name')
                    ->label('Profil')
                    ->searchable()
                    ->badge(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),

                Tables\Columns\IconColumn::make('is_super_user')
                    ->label('Super User')
                    ->boolean(),
                    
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
                SelectFilter::make('company')
                    ->relationship('companyAccount', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->company?->name ?? 'Unknown')
                    ->label('Compagnie')
                    ->searchable(),
                    
                SelectFilter::make('profile')
                    ->relationship('profile', 'profile_name')
                    ->label('Profil')
                    ->searchable(),
                    
                TernaryFilter::make('is_super_user')
                    ->label('Super utilisateur'),
                    
                TernaryFilter::make('is_active')
                    ->label('Utilisateur actif'),
                    

            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('activate')
                    ->label(fn (User $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                    ->icon(fn (User $record): string => $record->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->action(fn (User $record) => $record->update(['is_active' => !$record->is_active])),
                Tables\Actions\Action::make('resetPassword')
                    ->label('Reset Password')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (User $record) {
                        $token = Str::random(64);
                        $record->update(['password_reset_token' => $token]);
                        $record->notify(new SetupPasswordNotification($token));
                        Notification::make()
                            ->title('Password reset email sent')
                            ->body('An email has been sent to ' . $record->email . ' to set up their password.')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}