<?php

namespace App\Listeners;

use App\Events\AllReportsExportCompleted;
use App\Notifications\ExportCompletedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class StoreExportNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(AllReportsExportCompleted $event): void
    {
        try {
            Log::info('Storing export notification', [
                'user_id' => $event->user->id,
                'success' => $event->success,
                'data' => $event->data
            ]);

            // Send the notification to the user (stored in database)
            $event->user->notify(new ExportCompletedNotification($event->success, $event->data));

            Log::info('Export notification stored successfully', [
                'user_id' => $event->user->id
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to store export notification', [
                'user_id' => $event->user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Don't re-throw to avoid failing the event
        }
    }
}
