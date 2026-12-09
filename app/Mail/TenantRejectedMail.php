<?php

namespace App\Mail;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantRejectedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Tenant $tenant,
        public ?string $reason = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: config('mail.subjects.tenant_rejected'),
            from: new Address(
                config('mail.from.address'),
                config('mail.from.name'),
            ),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'email.tenant_rejected',
            text: 'email.tenant_rejected_text',
            with: [
                'user' => $this->user,
                'tenant' => $this->tenant,
                'reason' => $this->reason,
                'supportUrl' => $this->supportUrl(),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    private function supportUrl(): string
    {
        $address = config('mail.support.address');

        return filled($address) ? 'mailto:'.$address : url('/');
    }
}
