<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReminder extends Mailable
{
    use Queueable, SerializesModels;
    protected $name;

    /**
     * Create a new message instance.
     */
    public function __construct($name)
    {
        $this->name = $name;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Reminder',
        );
    }

    public function build()
    {
        return $this->subject('Payment Reminder')
                    ->view('emails.payment_reminder')
                    ->with([ 
                        'name' => $this->name, 
                        'date' => now()->format('Y-m-d'), // Example of formatting data
                    ]);
    }
}
