<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PlaylistApproveEmail extends Mailable
{
    use Queueable, SerializesModels;

    protected $name;
    protected $playlist;

    /**
     * Create a new message instance.
     */
    public function __construct($name, $playlist)
    {
        $this->name = $name;
        $this->playlist = $playlist;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Playlist Has Been Approved and Is Now Live!',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.playlist_approve',
            with: [
                'name' => $this->name,
                'playlist' => $this->playlist,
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
