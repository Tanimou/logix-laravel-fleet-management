<?php

namespace App\Providers;

use Illuminate\Mail\MailServiceProvider as BaseMailServiceProvider;
use App\Mail\Transport\BrevoTransport;
use Illuminate\Support\Facades\Mail;

class MailServiceProvider extends BaseMailServiceProvider
{
    public function register(): void
    {
        parent::register();

        Mail::extend('brevo', function ($config) {
            return new BrevoTransport(
                $config['key'] ?? config('services.brevo.key')
            );
        });
    }
}
