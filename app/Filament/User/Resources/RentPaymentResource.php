<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\RentPaymentResource\Pages;
use App\Models\RentPayment;
use App\Models\LeasingContract;
use App\Models\CompanyAccount;
use App\Enums\ContractTypeEnum;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;

class RentPaymentResource extends Resource
{
    protected static ?string $model = RentPayment::class;
    
    public static function getNavigationIcon(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'heroicon-o-currency-dollar';
        }

        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Gestion de flotte';
        }

        return null;
    }

    public static function getNavigationLabel(): string
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;

        if ($company && $company->contract_type === ContractTypeEnum::LEASING) {
            return 'Paiements des loyers';
        }

        // Return a default label if not LEASING to satisfy return type
        return '';
    }
    
    public static function getNavigationSort(): ?int
    {
        return 5;
    }
    
    public static function canViewAny(): bool
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;
        return $company && $company->contract_type === ContractTypeEnum::LEASING;
    }
    
    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('Détails du paiement'))
                ->schema([
                    Forms\Components\Select::make('leasing_contract_id')
                        ->label('Contrat de location')
                        ->options(function () {
                            $user = Auth::user();
                            $companyAccount = CompanyAccount::find($user->company_account_id);
                            $company = $companyAccount ? $companyAccount->company : null;
                            
                            return LeasingContract::query()
                                ->where('company_id', $company ? $company->id : null)
                                ->get()
                                ->mapWithKeys(function ($contract) {
                                    $vehicleCount = $contract->vehicles->count();
                                    $title = "{$contract->title} - {$vehicleCount} " . ($vehicleCount > 1 ? 'véhicules' : 'véhicule');
                                    return [$contract->id => $title];
                                });
                        })
                        ->reactive()
                        ->searchable()
                        ->required(),
                        
                    Forms\Components\DatePicker::make('due_date')
                        ->label('Date d\'échéance')
                        ->required()
                        ->native(false),
                        
                    Forms\Components\Placeholder::make('contract_info')
                        ->label('Informations du contrat')
                        ->content(function (Get $get, ?RentPayment $record) {
                            $contractId = $get('leasing_contract_id');
                            if (!$contractId) {
                                return 'Sélectionnez un contrat pour afficher les détails';
                            }
                            
                            $contract = LeasingContract::find($contractId);
                            if (!$contract) {
                                return 'Contrat non trouvé';
                            }
                            
                            return "Période: {$contract->start_date->format('d/m/Y')} - {$contract->end_date->format('d/m/Y')}\n" .
                                   "Propriétaire: {$contract->vehicleOwner->owner_name}\n" .
                                   "Périodicité: " . match($contract->periodicity) {
                                       'daily' => 'Journalier',
                                       'monthly' => 'Mensuel',
                                       'annually' => 'Annuel',
                                       default => $contract->periodicity
                                   };
                        })
                ]),
                
            Forms\Components\Section::make(__('Montants'))
                ->schema([
                    Forms\Components\TextInput::make('amount_due')
                        ->label('Montant dû')
                        ->numeric()
                        ->minValue(0)
                        ->required()
                        ->disabled(fn (?RentPayment $record) => $record !== null),
                        
                    Forms\Components\TextInput::make('amount_paid')
                        ->label('Montant payé')
                        ->numeric()
                        ->minValue(0)
                        ->required()
                        ->live(true)
                        ->afterStateUpdated(function (Get $get, Set $set) {
                            $amountDue = (float) $get('amount_due');
                            $amountPaid = (float) $get('amount_paid');
                            $balanceRemaining = max(0, $amountDue - $amountPaid);
                            $set('balance_remaining', number_format($balanceRemaining, 2));
                        }),
                        
                    Forms\Components\TextInput::make('balance_remaining')
                        ->label('Solde restant')
                        ->disabled()
                        ->dehydrated(false)
                        ->default(function (Get $get) {
                            $amountDue = (float) $get('amount_due');
                            $amountPaid = (float) $get('amount_paid');
                            return number_format(max(0, $amountDue - $amountPaid), 2);
                        }),
                ]),
                
            Forms\Components\Section::make(__('Justificatifs'))
                ->schema([
                    Forms\Components\FileUpload::make('attachments')
                        ->label('Pièces justificatives')
                        ->multiple()
                        ->disk('public')
                        ->directory('rent-payment-proofs')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxFiles(5),
                        
                    Forms\Components\Textarea::make('notes')
                        ->label('Notes')
                        ->rows(3)
                        ->columnSpan('full'),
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
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Date d\'échéance')
                    ->date('d/m/Y')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('leasingContract.start_date')
                    ->label('Date début contrat')
                    ->date('d/m/Y')
                    ->sortable(),
                    
                Tables\Columns\TextColumn::make('leasingContract.end_date')
                    ->label('Date fin contrat')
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
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Mis à jour le')
                    ->dateTime()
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
                    ]),
                    
                Tables\Filters\Filter::make('due_date')
                    ->form([
                        Forms\Components\DatePicker::make('due_date_from')
                            ->label('De'),
                        Forms\Components\DatePicker::make('due_date_to')
                            ->label('À'),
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
                    ->options(function () {
                        $user = Auth::user();
                        $companyAccount = CompanyAccount::find($user->company_account_id);
                        $company = $companyAccount ? $companyAccount->company : null;
                        
                        return LeasingContract::query()
                            ->where('company_id', $company ? $company->id : null)
                            ->get()
                            ->mapWithKeys(function ($contract) {
                                return [$contract->id => $contract->title];
                            });
                    })
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('download_attachments')
                    ->label('Télécharger justificatifs')
                    ->icon('heroicon-o-document-arrow-down')
                    ->visible(fn (RentPayment $record) => !empty($record->attachments))
                    ->action(function (RentPayment $record) {
                        // This will be handled by frontend JS
                        Notification::make()
                            ->success()
                            ->title('Documents disponibles')
                            ->body('Les documents sont disponibles au téléchargement.')
                            ->send();
                    }),
            ])
            ->bulkActions([])
            ->defaultSort('due_date', 'asc');
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        $companyAccount = CompanyAccount::find($user->company_account_id);
        $company = $companyAccount ? $companyAccount->company : null;
        
        return parent::getEloquentQuery()
            ->whereHas('leasingContract', function ($query) use ($company) {
                $query->where('company_id', $company ? $company->id : null);
            })
            ->with('leasingContract'); // Eager load to prevent N+1 queries
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRentPayments::route('/'),
            'create' => Pages\CreateRentPayment::route('/create'),
            'edit' => Pages\EditRentPayment::route('/{record}/edit'),
            'view' => Pages\ViewRentPayment::route('/{record}'),
        ];
    }
}
