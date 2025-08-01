<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ForgotPassword extends Mailable
{
    use Queueable, SerializesModels;
    protected $name;
    protected $pw;



    /**
     * Create a new message instance.
     */
    public function __construct($name, $pw)
    {
        $this->name = $name;
        $this->pw = $pw;

    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Forgot Password',
        );
    }

    public function build()
    {
        return $this->subject('Payment Reminder')
                    ->view('emails.forgot_password')
                    ->with([ 
                        'name' => $this->name, 
                        'password' => $this->pw, 
                        'date' => now()->format('Y-m-d'),
                    ]);
    }
}
