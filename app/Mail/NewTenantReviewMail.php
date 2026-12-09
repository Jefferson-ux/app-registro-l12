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

class NewTenantReviewMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Tenant $tenant,
        public User $requester,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: config('mail.subjects.tenant_review'),
            from: new Address(
                config('mail.from.address'),
                config('mail.from.name'),
            ),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'email.tenant_review',
            text: 'email.tenant_review_text',
            with: [
                'tenant' => $this->tenant,
                'requester' => $this->requester,
                'reviewUrl' => route('filament.admin.resources.tenants.index'),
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
}
