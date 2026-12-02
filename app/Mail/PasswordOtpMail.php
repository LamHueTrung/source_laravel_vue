<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $appName;

    public function __construct(
        public readonly string $otp,
        public readonly string $recipientName,
        public readonly int $expiresMinutes = 10
    ) {
        $this->appName = (string) (config('mail.from.name') ?: 'LHTDev');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), $this->appName),
            subject: "[{$this->appName}] Mã xác thực OTP đặt lại mật khẩu",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-otp',
        );
    }
}
