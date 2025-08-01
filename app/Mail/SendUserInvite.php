<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SendUserInvite extends Mailable
{
    use Queueable, SerializesModels;
    protected $email;
    protected $invite_code;


    /**
     * Create a new message instance.
     */
    public function __construct($email, $invite_code)
    {
        $this->email = $email;
        $this->invite_code = $invite_code;

    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Adzeela Invite',
        );
    }

    public function build()
    {

        $encodedInviteCode = urlencode($this->invite_code);
        $encodedEmail = urlencode($this->email);
        return $this->subject('Adzeela Invite')
                    ->view('emails.send_user_invite')
                    ->with([ 
                        'invite_code' => $encodedInviteCode, 
                        'email' => $encodedEmail, 
                        'date' => now()->format('Y-m-d'),
                    ]);
    }
}
