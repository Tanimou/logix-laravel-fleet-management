<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\DriverPaymentResource\Pages;
use App\Models\DriverPayment;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DriverPaymentResource extends Resource
{
    protected static ?string $model = DriverPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    
    protected static ?string $navigationGroup = 'Gestion de conducteurs';

    protected static ?string $navigationLabel = 'Gestion de paiements';

    protected static ?string $modelLabel = 'Paiement';

    protected static ?string $pluralModelLabel = 'Paiements';

    protected static ?int $navigationSort = 20;
    public static function getPluralModelLabel(): string
    {
        return 'Versements';
    }
    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $query = parent::getEloquentQuery()
            ->with(['driver', 'vehicle', 'driverAppTransactions' => function($q) {
                $q->latest('transaction_date');
            }])
            ->whereHas('driver', function ($query) use ($user) {
                $query->where('company_account_id', $user->company_account_id);
            })
            ->latest('payment_date');

        // Get all payments
        $payments = $query->get();
        Log::info('Payments retrieved: ' . $payments->count());
        // For each payment, check info and regenerate transaction URLs if needed
        foreach ($payments as $payment) {
            $latestTransaction = $payment->driverAppTransactions->first();
            if ($latestTransaction && in_array($payment->status, ['pending', 'partially_completed'])) {
                try {
                    Log::info('Regenerating payment URL for transaction ID: ' . $latestTransaction->id);
                    Log::info('Payment status: ' . $payment->status);
                    // Call the regenerate URL endpoint
                    //$response = Http::get(config('app.url') . "/api/v2/drivers/payments/regenerate_url/{$latestTransaction->id}");
                    // if ($response->successful()) {
                    //     // Refresh the transaction data
                    // //    $latestTransaction->refresh();
                    // }
                } catch (\Exception $e) {
                    Log::error('Error regenerating payment URL: ' . $e->getMessage());
                }
            }
        }

        return $query;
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
                Tables\Columns\TextColumn::make('payment_date')
                    ->label('Date')
                    ->date('d-m-Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('minimum_amount')
                    ->label('Montant minimum (FCFA)')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, ',', ' '))
                    ->sortable(),
                Tables\Columns\TextColumn::make('maximum_amount')
                    ->label('Montant maximum (FCFA)')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, ',', ' '))
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_paid')
                    ->label('Montant Total Payé (FCFA)')
                    ->formatStateUsing(fn ($record) => number_format($record->maximum_amount - $record->left_amount, 0, ',', ' '))
                    ->sortable(),
                Tables\Columns\TextColumn::make('pay_amount')
                    ->label('Montant payé (FCFA)')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, ',', ' '))
                    ->sortable(),
                Tables\Columns\TextColumn::make('left_amount')
                    ->label('Reste à payer (FCFA)')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, ',', ' '))
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Statut')
                    ->colors([
                        'warning' => 'pending',
                        'success' => fn ($state): bool => in_array($state, ['complete', 'completed']),
                        'primary' => 'partially_completed',
                    ])
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            'pending' => 'En attente',
                            'partially_completed' => 'Partiellement payé',
                            default => 'Payé',
                        };
                    }),
                Tables\Columns\ViewColumn::make('actions')
                    ->label('Actions')
                    ->view('filament.tables.columns.payment-actions'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'pending' => 'En attente',
                        'completed' => 'Payé',
                        'partially_completed' => 'Partiellement Payé',
                    ]),
                SelectFilter::make('driver')
                    ->label('Conducteur')
                    ->relationship('driver', 'full_name')
                    ->searchable()
                    ->preload(),
                Filter::make('payment_date')
                    ->form([
                        Forms\Components\DatePicker::make('payment_date_from')
                            ->label('Date début'),
                        Forms\Components\DatePicker::make('payment_date_until')
                            ->label('Date fin'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['payment_date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('payment_date', '>=', $date),
                            )
                            ->when(
                                $data['payment_date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('payment_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['payment_date_from'] ?? null) {
                            $indicators['payment_date_from'] = 'Date début: ' . Carbon::parse($data['payment_date_from'])->format('d/m/Y');
                        }
                        if ($data['payment_date_until'] ?? null) {
                            $indicators['payment_date_until'] = 'Date fin: ' . Carbon::parse($data['payment_date_until'])->format('d/m/Y');
                        }
                        return $indicators;
                    }),
            ])
            ->defaultSort('payment_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDriverPayments::route('/'),
        ];
    }
}
