<?php

namespace App\Mail\Transport;

use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;
use Symfony\Component\Mime\Email;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoTransport extends AbstractTransport
{
    protected $key;
    protected $endpoint = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(string $key)
    {
        parent::__construct();
        $this->key = $key;
    }

    protected function getRecipientName(Email $email): string
    {
        $to = $email->getTo();
        if (empty($to)) {
            return 'User';
        }
        
        $recipient = $to[0];
        if ($name = $recipient->getName()) {
            return $name;
        }
        
        // Extract name from email address as fallback
        return ucfirst(explode('@', $recipient->getAddress())[0]);
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        
        try {
            Log::info('Preparing to send email via Brevo API', [
                'to' => $email->getTo(),
                'subject' => $email->getSubject()
            ]);

            $recipientEmail = $email->getTo()[0]->getAddress();
            $recipientName = $this->getRecipientName($email);

            $payload = [
                'sender' => [
                    'email' => $email->getFrom()[0]->getAddress(),
                    'name' => $email->getFrom()[0]->getName() ?? config('app.name'),
                ],
                'to' => [
                    [
                        'email' => $recipientEmail,
                        'name' => $recipientName,
                    ]
                ],
                'subject' => $email->getSubject(),
                'htmlContent' => $email->getHtmlBody() ?? nl2br($email->getTextBody()),
            ];

            Log::info('Sending email with payload', ['payload' => $payload]);

            $response = Http::withHeaders([
                'api-key' => $this->key,
                'accept' => 'application/json',
                'content-type' => 'application/json',
            ])->post($this->endpoint, $payload);

            if (!$response->successful()) {
                Log::error('Brevo API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'payload' => $payload,
                ]);
                throw new \Exception('Failed to send email: ' . $response->body());
            }

            Log::info('Email sent successfully via Brevo API', [
                'messageId' => $response->json('messageId')
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send email via Brevo API', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}