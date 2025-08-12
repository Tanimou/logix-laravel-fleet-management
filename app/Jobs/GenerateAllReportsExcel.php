<?php

namespace App\Jobs;

use App\Exports\AllReportsExport;
use App\Models\User;
use App\Services\AdvancedReportsService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class GenerateAllReportsExcel implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 minutes timeout
    public $tries = 1; // Only try once to avoid duplicate files

    private string $userId;
    private string $companyAccountId;
    private Carbon $startDate;
    private Carbon $endDate;
    private string $filename;

    /**
     * Create a new job instance.
     */
    public function __construct(
        string $userId,
        string $companyAccountId,
        Carbon $startDate,
        Carbon $endDate
    ) {
        $this->userId = $userId;
        $this->companyAccountId = $companyAccountId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        
        // Generate unique filename
        $this->filename = sprintf(
            "rapports_complets_%s_%s_%s.xlsx",
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d'),
            now()->format('His')
        );
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('Starting All Reports Excel generation', [
                'user_id' => $this->userId,
                'company_id' => $this->companyAccountId,
                'start_date' => $this->startDate->format('Y-m-d'),
                'end_date' => $this->endDate->format('Y-m-d'),
                'filename' => $this->filename
            ]);

            // Create the export service
            $service = new AdvancedReportsService();
            
            // Create the export instance
            $export = new AllReportsExport(
                $service,
                $this->companyAccountId,
                $this->startDate,
                $this->endDate,
                []
            );

            // Generate the Excel file and store it temporarily
            Excel::store($export, 'exports/' . $this->filename, 'public');

            // Get the download URL
            $downloadUrl = Storage::disk('public')->url('exports/' . $this->filename);
            
            Log::info('All Reports Excel generation completed successfully', [
                'user_id' => $this->userId,
                'filename' => $this->filename,
                'download_url' => $downloadUrl
            ]);

            // Send success notification with download link
            $this->sendSuccessNotification($downloadUrl);

        } catch (\Exception $e) {
            Log::error('All Reports Excel generation failed', [
                'user_id' => $this->userId,
                'company_id' => $this->companyAccountId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Send error notification to the user
            $this->sendErrorNotification($e->getMessage());
            
            // Re-throw to mark job as failed
            throw $e;
        }
    }

    /**
     * Send success notification to user
     */
    private function sendSuccessNotification(string $downloadUrl): void
    {
        $user = User::find($this->userId);
        
        if ($user) {
            try {
                // Send database notification with download action
                Notification::make()
                    ->title('✅ Fichier Excel prêt !')
                    ->body(sprintf(
                        '📊 Votre export complet est prêt à télécharger.<br>' .
                        '📅 Période: %s au %s<br>' .
                        '📂 <strong>Cliquez sur "Télécharger" ci-dessous</strong><br>' .
                        '📁 Nom du fichier: <em>%s</em>',
                        $this->startDate->format('d/m/Y'),
                        $this->endDate->format('d/m/Y'),
                        $this->filename
                    ))
                    ->success()
                    ->persistent()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('download')
                            ->label('📥 Télécharger maintenant')
                            ->url($downloadUrl)
                            ->openUrlInNewTab()
                    ])
                    ->sendToDatabase($user);
                    
                Log::info('Success notification sent to database', [
                    'user_id' => $this->userId,
                    'filename' => $this->filename
                ]);
                    
            } catch (\Exception $e) {
                Log::error('Failed to send success notification', [
                    'user_id' => $this->userId,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Send error notification to user
     */
    private function sendErrorNotification(string $error): void
    {
        $user = User::find($this->userId);
        
        if ($user) {
            try {
                // Send database notification for persistence
                Notification::make()
                    ->title('❌ Erreur lors de la génération')
                    ->body(sprintf(
                        '😞 Une erreur est survenue lors de la génération de votre fichier Excel.<br>' .
                        '🔄 Veuillez réessayer dans quelques minutes.<br>' .
                        '🛠️ Si le problème persiste, contactez l\'équipe technique.<br>' .
                        '<small>Code d\'erreur: %s</small>',
                        substr($error, 0, 100) . (strlen($error) > 100 ? '...' : '')
                    ))
                    ->danger()
                    ->persistent()
                    ->sendToDatabase($user);
                    
                Log::info('Error notification sent to database', [
                    'user_id' => $this->userId,
                    'error' => substr($error, 0, 100)
                ]);
                    
            } catch (\Exception $e) {
                Log::error('Failed to send error notification', [
                    'user_id' => $this->userId,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('All Reports Excel job failed permanently', [
            'user_id' => $this->userId,
            'company_id' => $this->companyAccountId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);

        $this->sendErrorNotification($exception->getMessage());
    }
}
