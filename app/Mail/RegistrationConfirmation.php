<?php

namespace App\Mail;

use App\Utils\AvatarColor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $name,
        public string $email,
        public string $code,
        public int $expiresInMinutes = 15
    ) {}

    public function envelope(): Envelope
    {
        $settings = $this->getSettings();
        $appName = $settings['website_name'] ?? 'StataNex.Ai';

        return new Envelope(
            subject: "{$this->code} is your {$appName} verification code",
        );
    }

    public function content(): Content
    {
        $settings = $this->getSettings();
        $appName = $settings['website_name'] ?? 'StataNex.Ai';
        $logoUrl = $settings['logo_url'] ?? null;

        return new Content(
            view: 'emails.registration-confirmation',
            with: [
                'name' => $this->name,
                'email' => $this->email,
                'code' => $this->code,
                'expiresInMinutes' => $this->expiresInMinutes,
                'appName' => $appName,
                'logoUrl' => $logoUrl,
                'badgeInitial' => strtoupper($this->name[0] ?? '?'),
                'badgeColor' => AvatarColor::forName($this->name),
            ],
        );
    }

    private function getSettings(): array
    {
        try {
            if (\Storage::disk('local')->exists('settings.json')) {
                return json_decode(\Storage::disk('local')->get('settings.json'), true) ?? [];
            }
        } catch (\Exception $e) {
            \Log::error('Failed to read settings in email: ' . $e->getMessage());
        }
        return [];
    }

    public function attachments(): array
    {
        return [];
    }
}
