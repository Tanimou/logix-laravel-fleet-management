<?php

namespace App\Filament\User\Resources;

use App\Models\Remainder;
use Filament\Resources\Resource;
use Filament\Tables;
use App\Filament\User\Resources\RemainderResource\Pages\ListRemainders;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Forms;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class RemainderResource extends Resource
{
    protected static ?string $model = Remainder::class;
    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationGroup = 'Gestion de conducteurs';
    protected static ?string $navigationLabel = 'Reliquats';
    protected static ?int $navigationSort = 30;
    public static function getPluralModelLabel(): string
    {
        return 'Reliquats';
    }
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $query = parent::getEloquentQuery();
        // Only show remainders for the user's company
        if ($user && $user->company_account_id) {
            $query->where('company_account_id', $user->company_account_id);
        }
        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('driver.full_name')
                    ->label('Conducteur')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('vehicle.plate_number')
                    ->label('Véhicule')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('remainder_date')
                    ->label('Date')
                    ->date('d-m-Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Montant du reliquat (FCFA)')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, ',', ' ')),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Statut')
                    ->colors([
                        'danger' => 'unpaid',
                        'success' => 'paid',
                    ])
                    ->formatStateUsing(fn ($state) => $state === 'paid' ? 'Payé' : 'Non payé'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'unpaid' => 'Non payé',
                        'paid' => 'Payé',
                    ]),
                SelectFilter::make('driver')
                    ->label('Conducteur')
                    ->relationship('driver', 'full_name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('vehicle')
                    ->label('Véhicule')
                    ->relationship('vehicle', 'plate_number')
                    ->searchable()
                    ->preload(),
                Filter::make('remainder_date')
                    ->form([
                        Forms\Components\DatePicker::make('remainder_date_from')->label('Date début'),
                        Forms\Components\DatePicker::make('remainder_date_until')->label('Date fin'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['remainder_date_from'], fn ($q, $date) => $q->whereDate('remainder_date', '>=', $date))
                            ->when($data['remainder_date_until'], fn ($q, $date) => $q->whereDate('remainder_date', '<=', $date));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['remainder_date_from'] ?? null) {
                            $indicators['remainder_date_from'] = 'Date début: ' . Carbon::parse($data['remainder_date_from'])->format('d/m/Y');
                        }
                        if ($data['remainder_date_until'] ?? null) {
                            $indicators['remainder_date_until'] = 'Date fin: ' . Carbon::parse($data['remainder_date_until'])->format('d/m/Y');
                        }
                        return $indicators;
                    }),
            ])
            ->defaultSort('remainder_date', 'desc')
            ->paginated([25, 50, 100])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRemainders::route('/'),
        ];
    }
}
