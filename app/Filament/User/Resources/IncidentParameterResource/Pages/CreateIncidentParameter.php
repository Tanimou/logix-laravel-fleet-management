<?php

namespace App\Filament\User\Resources\IncidentParameterResource\Pages;

use App\Filament\User\Resources\IncidentParameterResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateIncidentParameter extends CreateRecord
{
    protected static string $resource = IncidentParameterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Set the company account ID
        $data['company_account_id'] = Auth::user()->company_account_id;
        
        // Initialize settings if not present
        if (!isset($data['settings'])) {
            $data['settings'] = [];
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
