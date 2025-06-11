<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;

class SetupPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(
        public string $token
    ) {
        $this->queue = 'emails';
        $this->connection = 'database';
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        try {
            Log::info('Generating password setup URL', [
                'user_email' => $notifiable->email,
                'token' => $this->token,
                'user_id' => $notifiable->id,
                'app_url' => config('app.url'),
            ]);
            
            // // Use the direct route instead of Filament's internal routin
            // Log::info('Password setup URL generated', ['url' => $url]);
                        // Check if route exists
            if (!Route::has('filament.user.auth.register')) {
                Log::error('Route filament.user.auth.register does not exist');
                
                // Fallback to a regular URL if route doesn't exist
                $url = rtrim(config('app.url'), '/') . '/user/auth/register?' . http_build_query([
                    'token' => $this->token,
                    'email' => $notifiable->email,
                ]);
            } 
            else {
                // Generate signed route for the user authentication register page
                // Ensure we use the correct domain from app.url config
                $baseUrl = config('app.url');
                
                // Log the base URL to help with debugging
                Log::info('Using base URL for password reset', ['base_url' => $baseUrl]);
                
                $url = rtrim($baseUrl, '/') . '/user/auth/register?' . http_build_query([
                    'token' => $this->token,
                    'email' => $notifiable->email,
                ]);
            }

            Log::info('Password setup URL generated', ['url' => $url]);

            return (new MailMessage)
                ->markdown('emails/reset-password', [
                    'url' => $url
                ])
                ->subject('Activation de votre compte LOGIX');
        } catch (\Exception $e) {
            Log::error('Failed to generate password setup email', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Return a basic email without the URL if we encountered an error
            return (new MailMessage)
                ->subject('Activation de votre compte LOGIX')
                ->greeting('Une erreur est survenue')
                ->line('Votre compte a été créé mais nous rencontrons des difficultés techniques.')
                ->line('Veuillez contacter l\'administrateur pour obtenir de l\'aide avec la configuration de votre mot de passe.');
        }
    }

    /**
     * Handle a failed notification.
     *
     * @param \Exception $exception
     * @return void
     */
    public function failed(\Exception $exception)
    {
        Log::error('Password setup notification failed', [
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}