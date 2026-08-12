<?php

namespace App\Mail;

use App\Models\Review;
use App\Models\User;
use App\Utils\AvatarColor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReviewInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Review $review,
        public User $inviter,
        public ?User $invitee = null,
        public ?string $customMessage = null,
        public string $role = 'reviewer'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->inviter->name} invited you to join a review: {$this->review->title}",
        );
    }

    public function content(): Content
    {
        // Get website settings
        $settings = $this->getSettings();

        // Use frontend URL so the link opens the Next.js app, not the Laravel backend
        $frontendUrl = rtrim(explode(',', config('app.frontend_url', 'https://statanex.com'))[0], '/');

        return new Content(
            view: 'emails.review-invitation',
            with: [
                'review' => $this->review,
                'inviter' => $this->inviter,
                'invitee' => $this->invitee,
                'customMessage' => $this->customMessage ? (string)$this->customMessage : null,
                'role' => (string)$this->role,
                'acceptUrl' => $this->invitee
                    ? "{$frontendUrl}/reviews/{$this->review->id}/overview"
                    : "{$frontendUrl}/signup?redirect=/reviews/{$this->review->id}/overview",
                'isRegistered' => $this->invitee !== null,
                'websiteName' => $settings['website_name'] ?? 'StataNex.Ai',
                'appName' => $settings['website_name'] ?? 'StataNex.Ai',
                'logoUrl' => $settings['logo_url'] ?? null,
                'badgeInitial' => strtoupper($this->inviter->name[0] ?? '?'),
                'badgeColor' => AvatarColor::forName($this->inviter->name),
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
