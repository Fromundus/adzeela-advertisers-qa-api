<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentConfirmationEmail extends Mailable
{
    use Queueable, SerializesModels;

    protected $name;
    protected $amount;
    protected $status;


    /**
     * Create a new message instance.
     */
    public function __construct($name, $amount, $status)
    {
        $this->name = $name;
        $this->amount = $amount;
        $this->status = $status;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Confirmation Email',
        );
    }


    public function build()
    {
        return $this->subject('Payment Confirmation')
                    ->view('emails.payment_confirmation')
                    ->with([ 
                        'amount' => $this->amount,
                        'name' => $this->name, 
                        'status' => $this->status, 
                        'date' => now()->format('Y-m-d'), // Example of formatting data
                    ]);;
    }
}
