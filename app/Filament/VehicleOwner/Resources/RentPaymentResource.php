<?php

namespace App\Filament\VehicleOwner\Resources;

use App\Filament\VehicleOwner\Resources\RentPaymentResource\Pages;
use App\Models\RentPayment;
use App\Models\LeasingContract;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class RentPaymentResource extends Resource
{
    protected static ?string $model = RentPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Historique de paiements';

    protected static ?string $navigationGroup = 'Gestion des loyers';

    protected static ?string $modelLabel = 'Paiement de loyer';

    protected static ?string $pluralModelLabel = 'Paiements de loyers';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false; // No creation allowed
    }

    public static function canEdit($record): bool
    {
        return false; // No editing allowed
    }

    public static function canDelete($record): bool
    {
        return false; // No deletion allowed
    }

    public static function canDeleteAny(): bool
    {
        return false; // No bulk deletion allowed
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // This form will only be used for viewing, as editing is disabled
                Forms\Components\Section::make('Informations du paiement')
                    ->schema([
                        Forms\Components\TextInput::make('leasingContract.title')
                            ->label('Contrat de location')
                            ->disabled(),
                            
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Date d\'échéance')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('amount_due')
                            ->label('Montant dû')
                            ->numeric()
                            ->prefix('CFA')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('amount_paid')
                            ->label('Montant payé')
                            ->numeric()
                            ->prefix('CFA')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('balance_remaining')
                            ->label('Solde restant')
                            ->formatStateUsing(fn ($record) => number_format(max(0, $record->amount_due - $record->amount_paid), 0) . ' CFA')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('status')
                            ->label('Statut')
                            ->formatStateUsing(function ($state) {
                                $map = [
                                    'paid' => 'Payé',
                                    'partially_paid' => 'Partiellement payé',
                                    'unpaid' => 'Non payé',
                                ];
                                return $map[$state] ?? $state;
                            })
                            ->disabled(),
                    ])->columns(2),
                    
                Forms\Components\Section::make('Informations du contrat')
                    ->schema([
                        Forms\Components\TextInput::make('leasingContract.vehicleOwner.owner_name')
                            ->label('Propriétaire du véhicule')
                            ->disabled(),
                            
                        Forms\Components\DatePicker::make('leasingContract.start_date')
                            ->label('Date début contrat')
                            ->disabled(),
                            
                        Forms\Components\DatePicker::make('leasingContract.end_date')
                            ->label('Date fin contrat')
                            ->disabled(),
                            
                        Forms\Components\TextInput::make('vehicles_count')
                            ->label('Nombre de véhicules')
                            ->formatStateUsing(fn ($record) => $record?->leasingContract?->vehicles_count ?? 'N/A')
                            ->disabled(),
                    ])->columns(2),
                    
                Forms\Components\Section::make('Dates importantes')
                    ->schema([
                        Forms\Components\DateTimePicker::make('created_at')
                            ->label('Créé le')
                            ->disabled(),
                            
                        Forms\Components\DateTimePicker::make('paid_at')
                            ->label('Payé le')
                            ->disabled(),
                            
                        Forms\Components\DateTimePicker::make('reminder_sent_at')
                            ->label('Rappel envoyé le')
                            ->disabled(),
                    ])->columns(2),
                    
                Forms\Components\Section::make('Notes et justificatifs')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->disabled()
                            ->rows(3),
                            
                        Forms\Components\Placeholder::make('attachments_info')
                            ->label('Pièces justificatives')
                            ->content(function ($record) {
                                if (empty($record->attachments)) {
                                    return 'Aucun document joint';
                                }
                                
                                $count = count($record->attachments);
                                return $count . ' document' . ($count > 1 ? 's' : '') . ' joint' . ($count > 1 ? 's' : '');
                            }),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('leasingContract.title')
                    ->label('Contrat')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                    
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Date d\'échéance')
                    ->date('d/m/Y')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('amount_due')
                    ->label('Montant dû')
                    ->money('XOF')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('amount_paid')
                    ->label('Montant payé')
                    ->money('XOF')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('balance_remaining')
                    ->label('Solde restant')
                    ->state(fn (RentPayment $record) => max(0, $record->amount_due - $record->amount_paid))
                    ->money('XOF'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Statut')
                    ->formatStateUsing(function ($state) {
                         $map = [
                             'paid' => 'Payé',
                             'partially_paid' => 'Partiellement payé',
                             'unpaid' => 'Non payé',
                         ];
                         return $map[$state] ?? $state;
                    })
                    ->badge()
                    ->colors([
                        'success' => 'paid',
                        'warning' => 'partially_paid',
                        'danger' => 'unpaid',
                    ])
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('vehicles_count')
                    ->label('Véhicules')
                    ->getStateUsing(fn (RentPayment $record) => $record->leasingContract?->vehicles_count ?? 0)
                    ->badge()
                    ->color('info'),
                    
                Tables\Columns\IconColumn::make('has_attachments')
                    ->label('Justificatifs')
                    ->boolean()
                    ->getStateUsing(fn ($record) => !empty($record->attachments))
                    ->trueIcon('heroicon-o-document-check')
                    ->falseIcon('heroicon-o-document-minus'),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Payé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'paid' => 'Payé',
                        'partially_paid' => 'Partiellement payé',
                        'unpaid' => 'Non payé',
                    ])
                    ->multiple(),
                    
                Tables\Filters\Filter::make('due_date')
                    ->label('Date d\'échéance')
                    ->form([
                        Forms\Components\DatePicker::make('due_date_from')
                            ->label('Du')
                            ->native(false),
                        Forms\Components\DatePicker::make('due_date_to')
                            ->label('Au')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['due_date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('due_date', '>=', $date),
                            )
                            ->when(
                                $data['due_date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('due_date', '<=', $date),
                            );
                    }),
                    
                Tables\Filters\SelectFilter::make('leasing_contract_id')
                    ->label('Contrat')
                    ->relationship('leasingContract', 'title')
                    ->searchable()
                    ->preload(),
                    
                Tables\Filters\Filter::make('overdue')
                    ->label('En retard')
                    ->query(fn (Builder $query): Builder => $query->where('due_date', '<', now())
                        ->where('status', '!=', 'paid'))
                    ->toggle(),
                    
                Tables\Filters\TernaryFilter::make('has_attachments')
                    ->label('Avec justificatifs')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('attachments')->where('attachments', '!=', '[]'),
                        false: fn (Builder $query) => $query->where(function ($q) {
                            $q->whereNull('attachments')->orWhere('attachments', '[]');
                        }),
                    ),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Voir détails'),
                    
                Tables\Actions\Action::make('view_attachments')
                    ->label('Voir justificatifs')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->visible(fn (RentPayment $record) => !empty($record->attachments))
                    ->modalHeading(fn ($record) => 'Justificatifs - Paiement du ' . $record->due_date->format('d/m/Y'))
                    ->modalContent(fn ($record) => view('filament.vehicleowner.modals.payment-attachments', ['payment' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer'),
            ])
            ->bulkActions([
                // No bulk actions for read-only resource
            ])
            ->defaultSort('due_date', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    public static function getEloquentQuery(): Builder
    {
        // Only show rent payments for contracts belonging to the authenticated vehicle owner
        $user = Auth::guard('vehicleowner')->user();
        
        if (!$user) {
            return parent::getEloquentQuery()->whereRaw('1 = 0'); // Return empty query if no user
        }
        
        return parent::getEloquentQuery()
            ->whereHas('leasingContract', function (Builder $query) use ($user) {
                $query->where('vehicle_owner_id', $user->id);
            })
            ->with([
                'leasingContract' => function ($query) {
                    $query->withCount('vehicles');
                },
                'leasingContract.vehicleOwner'
            ]); // Eager load to prevent N+1 queries
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRentPayments::route('/'),
            'view' => Pages\ViewRentPayment::route('/{record}'),
        ];
    }
}
