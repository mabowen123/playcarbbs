<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegisterVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public int $ttlSeconds = 600,
    ) {}

    public function envelope(): Envelope
    {
        $brand = config('app.name', 'BBS');

        return new Envelope(
            subject: "注册验证码 - {$brand}",
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.register-verification-code-text',
            html: 'emails.register-verification-code',
            with: [
                'brand' => config('app.name', 'BBS'),
            ],
        );
    }
}
