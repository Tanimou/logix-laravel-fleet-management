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

class SetupVehicleOwnerPasswordNotification extends Notification implements ShouldQueue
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
            Log::info('Generating password setup URL for Vehicle Owner', [
                'user_email' => $notifiable->email,
                'token' => $this->token,
                'user_id' => $notifiable->id,
                'app_url' => config('app.url'),
            ]);
            
            $url = rtrim(config('app.url'), '/') . '/vehicleowner/auth/register?' . http_build_query([
                'token' => $this->token,
                'email' => $notifiable->email,
            ]);

            Log::info('Password setup URL generated for Vehicle Owner', ['url' => $url]);

            return (new MailMessage)
                ->markdown('emails/reset-password', [
                    'url' => $url
                ])
                ->subject('Activation de votre compte LOGIX');
        } catch (\Exception $e) {
            Log::error('Failed to generate password setup email for Vehicle Owner', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return (new MailMessage)
                ->subject('Activation de votre compte LOGIX')
                ->greeting('Une erreur est survenue')
                ->line('Votre compte a été créé mais nous rencontrons des difficultés techniques.')
                ->line('Veuillez contacter l\'administrateur pour obtenir de l\'aide avec la configuration de votre mot de passe.');
        }
    }

    public function failed(\Exception $exception)
    {
        Log::error('Password setup notification failed for Vehicle Owner', [
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
