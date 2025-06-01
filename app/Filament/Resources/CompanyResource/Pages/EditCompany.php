<?php

namespace App\Filament\Resources\CompanyResource\Pages;

use App\Filament\Resources\CompanyResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    /**
     * Optionally modify the form data before saving.
     *
     * @param array $data
     * @return array
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // For example, trim the company name
        $data['name'] = trim($data['name']);
        // You can perform other data modifications here
        return $data;
    }

    /**
     * Perform actions after the company has been updated.
     *
     * This method is automatically called after a successful save.
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
        protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
