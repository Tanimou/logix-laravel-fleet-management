<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\InsuranceRenewalRequestResource\Pages;
use App\Models\InsuranceRenewalRequest;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Support\Facades\Auth;

class InsuranceRenewalRequestResource extends Resource
{
    protected static ?string $model = InsuranceRenewalRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';
    
    protected static ?string $navigationGroup = 'Gestion d\'assurances';
    
    protected static ?string $navigationLabel = 'Demandes de renouvellement';
    
    protected static ?int $navigationSort = 2;
    
    protected static ?string $modelLabel = 'Demande de renouvellement';
    
    protected static ?string $pluralModelLabel = 'Demandes de renouvellement';

    public static function canViewAny(): bool
    {
        $user = Auth::user();
        if ($user->is_super_user) {
            return true;
        }
        
        $profile = $user->profile;
        if (!$profile || empty($profile->permissions)) {
            return false;
        }
        
        $allowedModules = collect($profile->permissions)
            ->pluck('module_code')
            ->toArray();
            
        return in_array('gestion_assurance', $allowedModules) || 
               in_array('insurance_management', $allowedModules);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('company_account_id', Auth::user()->company_account_id)
            ->with(['insurancePolicy']); // Eager load relationships
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                    
                TextColumn::make('insurancePolicy.name')
                    ->label('Police d\'assurance')
                    ->sortable()
                    ->searchable(),
                    
                TextColumn::make('insurancePolicy.policy_number')
                    ->label('Numéro de police')
                    ->sortable()
                    ->searchable(),
                    
                TextColumn::make('request_status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'En attente',
                        'approved' => 'Approuvée',
                        'rejected' => 'Rejetée',
                        default => $state,
                    }),
                    
                TextColumn::make('request_comment')
                    ->label('Commentaire')
                    ->wrap(),
                    
                TextColumn::make('created_at')
                    ->label('Créée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('updated_at')
                    ->label('Mise à jour le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('request_status')
                    ->label('Statut')
                    ->options([
                        'pending' => 'En attente',
                        'approved' => 'Approuvée',
                        'rejected' => 'Rejetée',
                    ]),
                    
                Filter::make('request_date')
                    ->form([
                        Forms\Components\DatePicker::make('request_date_from')
                            ->label('Date de début'),
                        Forms\Components\DatePicker::make('request_date_to')
                            ->label('Date de fin'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['request_date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('request_date', '>=', $date),
                            )
                            ->when(
                                $data['request_date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('request_date', '<=', $date),
                            );
                    })
            ])
            ->defaultSort('request_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInsuranceRenewalRequests::route('/'),
        ];
    }
}
