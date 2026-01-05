<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public $email;
    public $firstName;
    public $password;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(string $email, string $firstName = '', string $password = '')
    {
        $this->email = $email;
        $this->firstName = $firstName;
        $this->password = $password;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $name = $this->firstName ?: explode('@', $this->email)[0];
        
        return $this->subject('✅ Votre demande d\'inscription a été approuvée!')
                    ->view('emails.approval', [
                        'email' => $this->email,
                        'name' => $name,
                        'password' => $this->password,
                    ]);
    }
}
