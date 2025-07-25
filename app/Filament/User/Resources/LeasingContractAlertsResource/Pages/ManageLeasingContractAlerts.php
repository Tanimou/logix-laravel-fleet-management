<?php

namespace App\Filament\User\Resources\LeasingContractAlertsResource\Pages;

use App\Filament\User\Resources\LeasingContractAlertsResource;
use App\Models\CompanyAccountSettings;
use Filament\Actions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ManageLeasingContractAlerts extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = LeasingContractAlertsResource::class;

    protected static string $view = 'filament.user.pages.manage-leasing-contract-alerts';
    
    protected static ?string $title = 'Gestion des alertes de contrats de leasing';
    
    protected static ?string $navigationLabel = 'Gestion des alertes de contrats de leasing';

    public ?array $data = [];
    
    public CompanyAccountSettings $record;

    public function mount(): void
    {
        // Get or create the settings record for the current user's company
        $this->record = LeasingContractAlertsResource::getSettingsRecord();
        
        if (!$this->record) {
            abort(403, 'Accès non autorisé');
        }

        // Fill the form with existing data
        $this->fillForm();
    }

    public function fillForm(): void
    {
        $settings = $this->record->settings ?? [];
        
        // Parse leasing alert settings
        $leasingAlerts = $settings['leasing_alerts'] ?? [];
        
        $this->form->fill([
            'company_account_id' => $this->record->company_account_id,
            'leasing_alerts_enabled' => $leasingAlerts['enabled'] ?? false,
            'leasing_alert_frequency' => $leasingAlerts['frequency'] ?? 'monthly',
        ]);
    }

    public function form(Form $form): Form
    {
        return LeasingContractAlertsResource::form($form)
            ->statePath('data');
    }

    public function save(): void
    {
        try {
            $data = $this->form->getState();
            
            Log::info('Saving leasing contract alerts data:', ['data' => $data]);
            
            // Get existing settings
            $settings = $this->record->settings ?? [];
            
            // Update leasing alerts settings
            $settings['leasing_alerts'] = [
                'enabled' => (bool)($data['leasing_alerts_enabled'] ?? false),
                'frequency' => $data['leasing_alert_frequency'] ?? 'monthly',
            ];
            
            // Save the updated settings
            $this->record->settings = $settings;
            $this->record->save();
            
            Log::info('Leasing contract alerts settings updated for company account', [
                'company_account_id' => $this->record->company_account_id,
                'settings' => $settings,
            ]);
            
            Notification::make()
                ->title('Paramètres sauvegardés')
                ->body('Les paramètres d\'alertes de contrats de leasing ont été sauvegardés avec succès.')
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            Log::error('Error saving leasing contract alerts settings:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title('Erreur')
                ->body('Une erreur est survenue lors de la sauvegarde des paramètres.')
                ->danger()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('save')
                ->label('Sauvegarder')
                ->action('save')
                ->color('primary')
                ->icon('heroicon-o-check'),
        ];
    }
}
