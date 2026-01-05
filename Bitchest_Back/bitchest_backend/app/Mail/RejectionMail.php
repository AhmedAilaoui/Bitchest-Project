<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RejectionMail extends Mailable
{
    use Queueable, SerializesModels;

    public $email;
    public $firstName;
    public $reason;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(string $email, string $firstName = '', string $reason = '')
    {
        $this->email = $email;
        $this->firstName = $firstName;
        $this->reason = $reason;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $name = $this->firstName ?: explode('@', $this->email)[0];
        
        return $this->subject('❌ Votre demande d\'inscription a été rejetée')
                    ->view('emails.rejection', [
                        'email' => $this->email,
                        'name' => $name,
                        'reason' => $this->reason,
                    ]);
    }
}
