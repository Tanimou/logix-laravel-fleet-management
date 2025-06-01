<?php
// filepath: /home/digidev/Bureau/logix_laravel/logixlaravel/app/Filament/Resources/CompanyResource/Pages/CreateCompany.php

namespace App\Filament\Resources\CompanyResource\Pages;

use App\Filament\Resources\CompanyResource;
use App\Models\CompanyAccount;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    /**
     * Create a company account after a company is created
     */
    protected function afterCreate(): void
    {
        // Get the newly created company
        $company = $this->record;
        
        try {
            // Generate account number in the format LOGIX-{company_id}-{randomInt}-{currentYear}
            $randomInt = rand(1000, 9999);
            $currentYear = Carbon::now()->year;
            $accountNumber = "LOGIX-{$company->id}-{$randomInt}-{$currentYear}";
            
            // Create the company account
            $companyAccount = new CompanyAccount([
                'company_id' => $company->id,
                'account_number' => $accountNumber,
            ]);
            
            // Save the company account
            $companyAccount->save();
            
            // Log the creation for debugging
            Log::info('Company account created automatically:', [
                'company_id' => $company->id,
                'company_name' => $company->name,
                'account_number' => $accountNumber,
                'company_account_id' => $companyAccount->id,
            ]);
            
            // Show success notification
            Notification::make()
                ->title('Compte entreprise créé')
                ->body("Un compte entreprise a été automatiquement créé avec le numéro: {$accountNumber}")
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            // Log error
            Log::error('Failed to create company account:', [
                'company_id' => $company->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Show error notification
            Notification::make()
                ->title('Erreur')
                ->body('Impossible de créer le compte entreprise automatiquement. Veuillez contacter l\'administrateur.')
                ->danger()
                ->send();
        }
    }
    
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}