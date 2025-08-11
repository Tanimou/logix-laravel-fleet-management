<?php

namespace App\Jobs;

use App\Events\AllReportsExportCompleted;
use App\Exports\AllReportsExport;
use App\Models\User;
use App\Services\AdvancedReportsService;
use Carbon\Carbon;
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
        $user = User::find($this->userId);
        if (!$user) {
            Log::error('User not found for export job', ['user_id' => $this->userId]);
            return;
        }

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

            // Fire success event
            AllReportsExportCompleted::dispatch($user, true, [
                'filename' => $this->filename,
                'download_url' => $downloadUrl,
                'period' => $this->startDate->format('d/m/Y') . ' au ' . $this->endDate->format('d/m/Y')
            ]);

        } catch (\Exception $e) {
            Log::error('All Reports Excel generation failed', [
                'user_id' => $this->userId,
                'company_id' => $this->companyAccountId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Fire error event
            AllReportsExportCompleted::dispatch($user, false, [
                'error' => $e->getMessage()
            ]);
            
            // Re-throw to mark job as failed
            throw $e;
        }
    }

    /**
     * Handle job failure
     */
    public function failed(\Throwable $exception): void
    {
        $user = User::find($this->userId);
        if (!$user) {
            Log::error('User not found for failed job notification', ['user_id' => $this->userId]);
            return;
        }

        Log::error('All Reports Excel job failed permanently', [
            'user_id' => $this->userId,
            'company_id' => $this->companyAccountId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);

        // Fire error event for permanent failure
        AllReportsExportCompleted::dispatch($user, false, [
            'error' => 'Job failed permanently: ' . $exception->getMessage()
        ]);
    }
}
