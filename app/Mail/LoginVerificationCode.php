<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoginVerificationCode extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $code, public readonly string $recipientName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your '.config('app.name').' sign-in code');
    }

    public function content(): Content
    {
        return new Content(view: 'admin.auth.otp-email', text: 'admin.auth.otp-email-text');
    }
}
