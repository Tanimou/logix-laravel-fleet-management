<?php

namespace App\Filament\User\Resources\IncidentParameterResource\Pages;

use App\Filament\User\Resources\IncidentParameterResource;
use App\Models\CompanyAccountSettings;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListIncidentParameters extends ListRecords
{
    protected static string $resource = IncidentParameterResource::class;

    protected function getHeaderActions(): array
    {
        // Check if settings already exist for this company
        $existingSettings = CompanyAccountSettings::where('company_account_id', Auth::user()->company_account_id)->first();
        
        if ($existingSettings) {
            return [
                Actions\Action::make('edit_settings')
                    ->label('Modifier les Paramètres')
                    ->icon('heroicon-o-pencil')
                    ->url(fn () => static::getResource()::getUrl('edit', ['record' => $existingSettings])),
            ];
        }

        return [
            Actions\CreateAction::make()
                ->label('Créer les Paramètres'),
        ];
    }
}
