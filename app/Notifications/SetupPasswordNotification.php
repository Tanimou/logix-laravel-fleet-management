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
            
            // // Use the direct route instead of Filament's internal routing
            // $url = route('password.setup', [
            //     'token' => $this->token,
            //     'email' => $notifiable->email,
            //     'signature' => hash_hmac('sha256', $notifiable->email . $this->token, config('app.key')),
            //     'expires' => now()->addHours(1)->timestamp,
            // ]);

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
                ->subject('Activation de votre compte LOGIX')
                ->greeting('Bienvenue à LOGIX')
                ->line('Pour réinitialiser votre mot de passe, cliquez sur le lien ci-dessous :')
                ->action('Réinitialisation de mot de passe', $url)
                ->line('Nous avons hâte de vous accueillir et de vous offrir une expérience exceptionnelle.')
                ->line('Si vous avez des questions ou des préoccupations, n\'hésitez pas à nous contacter.')
                ->line('Merci encore et à très bientôt sur LOGIX !')
                ->salutation('Cordialement,')
                ->line('L\'équipe LOGIX')
                ->markdown('vendor.notifications.email', [
                    'subcopy' => 'Si vous ne parvenez pas à cliquer sur le bouton "Réinitialisation de mot de passe", copiez et collez l\'URL suivante dans votre navigateur web : ' . $url,
                ]);
        } catch (\Exception $e) {
            Log::error('Failed to generate password setup email', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Return a basic email without the URL if we encountered an error
            return (new MailMessage)
                ->subject('Account Created')
                ->greeting('Hello ' . $notifiable->full_name)
                ->line('Your account has been created.')
                ->line('Please contact the administrator for assistance with setting up your password.');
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