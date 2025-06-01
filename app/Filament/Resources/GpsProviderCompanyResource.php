<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/GpsProviderCompanyResource.php

namespace App\Filament\Resources;

use App\Filament\Resources\GpsProviderCompanyResource\Pages;
use App\Models\GpsProviderCompany;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Form;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GpsProviderCompanyResource extends Resource
{
    protected static ?string $model = GpsProviderCompany::class;

    protected static ?string $navigationGroup = 'Companies';
    protected static ?string $navigationIcon  = 'heroicon-o-user-group';
    protected static ?string $modelLabel = 'Fournisseur GPS';
    protected static ?string $pluralModelLabel = 'Fournisseurs GPS';

    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make()
                ->label('Fournisseurs GPS')
                ->icon('heroicon-o-rectangle-stack')
                ->group('Companies')
                ->url(self::getUrl('index'))
                ->sort(4),
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make()->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')
                            ->label('Nom')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Nom du fournisseur GPS')
                            ->columnSpan(1),

                        TextInput::make('code')
                            ->label('Code')
                            ->maxLength(50)
                            ->placeholder('Code interne')
                            ->columnSpan(1),
                    ]),
                    
                    Textarea::make('description')
                        ->label('Description')
                        ->placeholder('Description du fournisseur GPS')
                        ->maxLength(1000)
                        ->rows(4)
                        ->columnSpan(2),
                ])
                ->columns(1)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('description')
                    ->label('Description')
                    ->limit(50)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }
                        return $state;
                    }),
                    
                TextColumn::make('created_at')
                    ->label('Date de création')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                    
                TextColumn::make('updated_at')
                    ->label('Dernière modification')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Add filters if needed
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Modifier'),
                Tables\Actions\DeleteAction::make()
                    ->label('Supprimer'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Supprimer la sélection'),
                ]),
            ])
            ->defaultSort('name', 'asc');
    }

    public static function getRelations(): array
    {
        return [
            // Add relations if needed
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGpsProviderCompanies::route('/'),
            'create' => Pages\CreateGpsProviderCompany::route('/create'),
            'edit' => Pages\EditGpsProviderCompany::route('/{record}/edit'),
        ];
    }
}