<?php

namespace App\Filament\User\Resources\AdvancedReportsResource\Pages;

use App\Filament\User\Resources\AdvancedReportsResource;
use App\Services\AdvancedReportsService;
use App\Exports\AllReportsExport;
use Filament\Resources\Pages\Page;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;


class ListAdvancedReports extends Page
{
    protected static string $resource = AdvancedReportsResource::class;
    
    protected static string $view = 'filament.user.pages.advanced-reports-dashboard';

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export_all')
                ->label('Exporter tous les rapports')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->form([
                    Forms\Components\Section::make('Configuration de l\'Export')
                        ->schema([
                            Forms\Components\Grid::make(2)
                                ->schema([
                                    Forms\Components\DatePicker::make('start_date')
                                        ->label('Date de début')
                                        ->required()
                                        ->default(Carbon::now()->startOfMonth()),
                                        
                                    Forms\Components\DatePicker::make('end_date')
                                        ->label('Date de fin')
                                        ->required()
                                        ->default(Carbon::now()->endOfMonth()),
                                ]),
                                
                            Forms\Components\Textarea::make('description')
                                ->label('Description (optionnelle)')
                                ->placeholder('Décrivez le contexte de cet export...')
                                ->rows(2),
                                
                            Forms\Components\Placeholder::make('reports_included')
                                ->label('Rapports inclus')
                                ->content(function () {
                                    $reports = [
                                        '📊 Performance de la Flotte',
                                        '👨‍✈️ Performance des Conducteurs', 
                                        '⛽ Consommation de Carburant',
                                        '🚨 Incidents et Sécurité',
                                        '🔧 Maintenance',
                                        '💰 Rentabilité des Véhicules'
                                    ];
                                    
                                    return collect($reports)->map(fn($report) => "• {$report}")->join('<br>');
                                })
                                ->columnSpanFull(),
                        ])
                        ->collapsible(),
                ])
                ->action(function (array $data) {
                    $this->exportAllReports($data);
                })
                ->modalHeading('Export Complet des Rapports')
                ->modalDescription('Générez un fichier Excel avec tous les rapports sur des feuilles séparées.')
                ->modalSubmitActionLabel('Générer l\'Export')
                ->modalWidth('2xl'),
        ];
    }

    public function getTitle(): string
    {
        return 'Rapports Avancés';
    }

    public function getHeading(): string
    {
        return 'Tableau de Bord des Rapports Avancés';
    }

    public function getSubheading(): ?string
    {
        return 'Analysez vos données métier avec des rapports détaillés et actionnables';
    }

    /**
     * Get available reports for the dashboard
     */
    public function getAvailableReports(): array
    {
        return AdvancedReportsResource::getAvailableReports();
    }

    /**
     * Export all reports to a single Excel file with multiple worksheets
     */
    public function exportAllReports(array $data = []): void
    {
        // Ensure authenticated user in the correct guard
        $user = Auth::guard('web')->user();
        if (!$user || empty($user->company_account_id)) {
            Notification::make()
                ->title('Accès non autorisé')
                ->body('Impossible de déterminer votre entreprise. Veuillez vous reconnecter.')
                ->danger()
                ->duration(6000)
                ->send();
            return;
        }

        try {
            // Use correct form keys and consistent defaults
            $startDate = isset($data['start_date'])
                ? Carbon::parse($data['start_date'])->startOfDay()
                : Carbon::now()->startOfMonth();
            $endDate = isset($data['end_date'])
                ? Carbon::parse($data['end_date'])->endOfDay()
                : Carbon::now()->endOfMonth();

            // Validate date range
            if ($startDate->gt($endDate)) {
                Notification::make()
                    ->title('Plage de dates invalide')
                    ->body('La date de début doit être antérieure ou égale à la date de fin.')
                    ->danger()
                    ->duration(6000)
                    ->send();
                return;
            }

            // Dispatch the background job
            \App\Jobs\GenerateAllReportsExcel::dispatch(
                (string) $user->id,
                $user->company_account_id,
                $startDate,
                $endDate
            );

            // Show initial notification
            Notification::make()
                ->title('🚀 Export en cours de préparation')
                ->body(sprintf(
                    '📊 Votre fichier Excel est en cours de génération en arrière-plan.<br>' .
                    '📅 Période: %s au %s<br>' .
                    '⏱️ Vous serez notifié(e) une fois qu\'il sera prêt.<br>' .
                    '📬 <strong>Consultez vos notifications pour le téléchargement</strong>',
                    $startDate->format('d/m/Y'),
                    $endDate->format('d/m/Y')
                ))
                ->success()
                ->duration(8000)
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title('❌ Erreur lors de la demande d\'export')
                ->body('Impossible de lancer la génération du fichier Excel: ' . $e->getMessage())
                ->danger()
                ->duration(8000)
                ->send();

            Log::error('Failed to dispatch All Reports Export job', [
                'error' => $e->getMessage(),
                'user_id' => $user->id ?? null,
                'company_id' => $user->company_account_id ?? null,
            ]);
        }
    }

    /**
     * Check for unread export notifications (called by Livewire polling)
     */
    public function checkExportStatus()
    {
        $user = Auth::guard('web')->user();
        if (!$user) return;

        // Get the latest unread export notification
        $latestNotification = $user->unreadNotifications
            ->where('type', 'App\\Notifications\\ExportCompletedNotification')
            ->where('data.type', 'export_completed')
            ->first();
            
        if ($latestNotification) {
            $data = $latestNotification->data;
            
            // Mark as read to prevent repeated notifications
            $latestNotification->markAsRead();
            
            if ($data['success']) {
                // Success scenario - trigger download and show notification
                $this->dispatch('downloadExport', [
                    'url' => $data['data']['download_url'],
                    'filename' => $data['data']['filename']
                ]);

                Notification::make()
                    ->title('✅ Export terminé et téléchargé!')
                    ->body(sprintf(
                        '📊 Votre fichier Excel a été généré avec succès.<br>' .
                        '📅 Période: %s<br>' .
                        '📁 Fichier: %s<br>' .
                        '📂 <strong>Le téléchargement a commencé automatiquement</strong><br>' .
                        '💡 Vérifiez votre dossier de téléchargements',
                        $data['data']['period'] ?? 'Non définie',
                        $data['data']['filename'] ?? 'fichier.xlsx'
                    ))
                    ->success()
                    ->duration(10000)
                    ->send();
            } else {
                // Error scenario - show error notification
                Notification::make()
                    ->title('❌ Erreur lors de l\'export')
                    ->body(sprintf(
                        '😞 Une erreur est survenue lors de la génération.<br>' .
                        '🔄 Veuillez réessayer dans quelques minutes.<br>' .
                        '<small>Erreur: %s</small>',
                        $data['data']['error'] ?? 'Erreur inconnue'
                    ))
                    ->danger()
                    ->duration(8000)
                    ->send();
            }
        }
    }
}
