<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/VehicleOwnerResource.php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\VehicleOwnerResource\Pages;
use App\Models\CompanyAccount;
use App\Models\VehicleOwner;
use App\Enums\OwnerTypeEnum;
use App\Enums\ContractTypeEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use App\Notifications\SetupVehicleOwnerPasswordNotification;
use Filament\Notifications\Notification;
use App\Models\User;

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Log;

class VehicleOwnerResource extends Resource
{
    protected static ?string $model = VehicleOwner::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'Gestion de flotte';
    protected static ?string $navigationLabel = 'Propriétaires de véhicules';
    protected static ?int $navigationSort = 10;
    public static function getPluralModelLabel(): string
    {
        return 'Propriétaires';
    }
    public static function form(Form $form): Form
    {
        $user = Auth::user();
        $company = $user->companyAccount->company;

        return $form->schema([
            Hidden::make('company_account_id')
                ->default(fn () => $user->company_account_id),

            Section::make('Informations du propriétaire')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('owner_name')
                                ->label('Nom du propriétaire')
                                ->required()
                                ->maxLength(255),

                        ]),

                    Grid::make(2)
                        ->schema([
                            TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->maxLength(255),

                            TextInput::make('owner_phone_number')
                                ->label('Numéro de téléphone')
                                ->tel()
                                ->maxLength(20),
                        ]),
                    
                    Select::make('owner_type')
                        ->label('Type de propriétaire')
                        ->options([
                            OwnerTypeEnum::INDIVIDUAL->value => 'Individuel',
                            OwnerTypeEnum::FINANCIAL_COMPANY->value => 'Société financière'
                        ])
                        ->default(OwnerTypeEnum::INDIVIDUAL->value)
                        ->required()
                        ->native(false)
                        
                        ->visible(fn () => $company->contract_type === ContractTypeEnum::LEASING),

                    Toggle::make('is_active')
                        ->label('Actif')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('owner_name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('owner_phone_number')
                    ->label('Téléphone')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('owner_type')
                    ->label('Type')
                    ->badge()
                    ->colors([
                        'primary' => OwnerTypeEnum::INDIVIDUAL->value,
                        'success' => OwnerTypeEnum::FINANCIAL_COMPANY->value,
                    ]),

                IconColumn::make('is_active')
                    ->label('Actif')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                
                TernaryFilter::make('is_active')
                    ->label('Actif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('resetPassword')
                    ->label('Réinitialiser le mot de passe')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->visible(fn () => Auth::user()->companyAccount->company->contract_type === ContractTypeEnum::LEASING)
                    ->requiresConfirmation()
                    ->modalHeading('Envoi de réinitialisation de mot de passe')
                    ->modalDescription('Cela enverra un e-mail de réinitialisation de mot de passe au propriétaire du véhicule. Il pourra définir un nouveau mot de passe en suivant le lien dans l\'e-mail.')
                    ->modalSubmitActionLabel('Oui, envoyer l\'e-mail')
                    ->action(function (VehicleOwner $record): void {
                        if (!$record->email) {
                            Notification::make()
                                ->title('Email manquant')
                                ->body('Ce propriétaire de véhicule n\'a pas d\'adresse e-mail associée.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $token = Str::random(60);
                        $record->update(['password_reset_token' => $token]);
                        $record->notify(new SetupVehicleOwnerPasswordNotification($token));

                        Notification::make()
                            ->title('Réinitialisation de mot de passe envoyée')
                            ->body('Le propriétaire du véhicule recevra un e-mail avec des instructions pour réinitialiser son mot de passe.')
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
            'index' => Pages\ListVehicleOwners::route('/'),
            'create' => Pages\CreateVehicleOwner::route('/create'),
            'edit' => Pages\EditVehicleOwner::route('/{record}/edit'),
        ];
    }  
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Auth::user();

        // Always filter by company
        $query = $query->where('company_account_id', $user->company_account_id);

        
        return $query;
    }  
}