<?php

namespace App\Mail;

use App\Models\Company;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Company $company
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->user->status === 'pending'
            ? "Account Pending Approval — {$this->company->name}"
            : "Welcome to ProcureFlow — {$this->company->name} Workspace Ready";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.registration_status',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
