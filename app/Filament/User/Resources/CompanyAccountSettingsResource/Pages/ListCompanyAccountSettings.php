<?php

namespace App\Filament\User\Resources\CompanyAccountSettingsResource\Pages;

use App\Filament\User\Resources\CompanyAccountSettingsResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListCompanyAccountSettings extends ListRecords
{
    protected static string $resource = CompanyAccountSettingsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn() => CompanyAccountSettingsResource::canCreate()),
        ];
    }
    
    // Filter to only show settings for the current user's company
    // protected function getTableQuery(): Builder
    // {
    //     $companyAccountId = Auth::user()->company_account_id;
        
    //     return parent::getTableQuery()
    //         ->where('company_account_id', $companyAccountId);
    // }
}
