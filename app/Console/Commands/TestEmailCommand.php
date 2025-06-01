<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;

class TestEmailCommand extends Command
{
    protected $signature = 'mail:test {email : The email address to send the test to}';
    protected $description = 'Send a test email to verify mail configuration';

    public function handle()
    {
        $email = $this->argument('email');
        $this->info("Sending test email to: $email");
        
        try {
            // Output mail configuration
            $this->info("Mail driver: " . config('mail.default'));
            $this->info("Mail host: " . config('mail.mailers.smtp.host'));
            $this->info("Mail port: " . config('mail.mailers.smtp.port'));
            $this->info("Mail username: " . config('mail.mailers.smtp.username'));
            $this->info("Mail encryption: " . config('mail.mailers.smtp.encryption'));
            
            // Send test email
            Mail::raw('This is a test email from Logix Laravel app at ' . now(), function (Message $message) use ($email) {
                $message->to($email)
                    ->subject('Test Email from Logix Laravel');
            });
            
            $this->info('Email sent successfully! Check your inbox.');
            
            // Log success
            Log::info('Test email sent successfully', ['email' => $email]);
            
        } catch (\Exception $e) {
            $this->error('Failed to send email: ' . $e->getMessage());
            
            // Log error in detail
            Log::error('Test email failed', [
                'email' => $email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        
        return 0;
    }
}