<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\MaintenanceOperationsResource\Pages;
use App\Filament\User\Resources\MaintenanceOperationsResource\RelationManagers;
use App\Models\MaintenanceOperations;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MaintenanceOperationsResource extends Resource
{
    protected static ?string $model = MaintenanceOperations::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench';
    protected static ?string $navigationGroup = 'Paramètres';
    protected static ?string $navigationLabel = 'Opération de maintenances';
    protected static ?int $navigationSort = 2; // This will place it after the main settings in the Paramètres group
    public static function getPluralModelLabel(): string
    {
        return 'Opérations de maintenances';
    }
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nom de l\'opération')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nom de l\'opération')
                    ->searchable()
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
                    
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Modifié le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }
    
    // public static function getEloquentQuery(): Builder
    // {
    //     $query = parent::getEloquentQuery();
        
    //     // Filter by company if the model has a company_account_id
    //     if (method_exists(app(static::getModel()), 'company') || 
    //         array_key_exists('company_account_id', (new (static::getModel()))->getFillable())) {
    //         $query->where('company_account_id', auth()->user()->company_account_id);
    //     }
        
    //     return $query;
    // }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaintenanceOperations::route('/'),
            'create' => Pages\CreateMaintenanceOperations::route('/create'),
            'edit' => Pages\EditMaintenanceOperations::route('/{record}/edit'),
        ];
    }
}
