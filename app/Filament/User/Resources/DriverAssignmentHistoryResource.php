<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\DriverAssignmentHistoryResource\Pages;
use App\Models\DriverAssignment;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DriverAssignmentHistoryResource extends Resource
{
    protected static ?string $model = DriverAssignment::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Gestion de conducteurs';
    protected static ?string $navigationLabel = 'Historiques de véhicules/chauffeurs ';
    protected static ?int $navigationSort = 50;
    public static function getPluralModelLabel(): string
    {
        return 'Historique d\'attribution de conducteurs';
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('driver.full_name')
                    ->label('Conducteur')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('vehicle.plate_number')
                    ->label('Véhicule')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('assigned_from')
                    ->label('Date de début')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('assigned_to')
                    ->label('Date de fin')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('check_in_location')
                    ->label('Lieu de check-in')
                    ->searchable(),
                Tables\Columns\TextColumn::make('check_out_location')
                    ->label('Lieu de check-out')
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Actif',
                        'completed' => 'Terminé',
                        'cancelled' => 'Annulé'
                    ]),
            ])
            ->defaultSort('assigned_from', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDriverAssignmentHistory::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('driver', function ($query) {
                $query->where('company_account_id', Auth::user()->company_account_id);

            })
            ->whereHas('vehicle', function ($query) {
                $query->where('company_account_id', Auth::user()->company_account_id)
                       ->where('vehicle_category', Auth::user()->companyAccount->company->vehicle_category ?? null);

            });
    }
}