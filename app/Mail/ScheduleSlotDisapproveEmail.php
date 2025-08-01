<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScheduleSlotDisapproveEmail extends Mailable
{
    use Queueable, SerializesModels;

    protected $name;
    protected $schedule;

    /**
     * Create a new message instance.
     */
    public function __construct($name, $schedule)
    {
        $this->name = $name;
        $this->schedule = $schedule;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Schedule Has Been Disapproved!',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.schedule_disapprove',
            with: [
                'name' => $this->name,
                'schedule' => $this->schedule,
                'date' => now()->format('Y-m-d'), // Example of formatting data
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
