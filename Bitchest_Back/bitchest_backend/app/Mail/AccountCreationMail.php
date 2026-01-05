<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AccountCreationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $email;
    public $password;
    public $firstName;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(string $email, string $password, string $firstName = '')
    {
        $this->email = $email;
        $this->password = $password;
        $this->firstName = $firstName;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $name = $this->firstName ?: explode('@', $this->email)[0];
        
        return $this->subject('🎉 Bienvenue sur BitChest! Vos identifiants de connexion')
                    ->view('emails.account-creation', [
                        'email' => $this->email,
                        'password' => $this->password,
                        'name' => $name,
                    ]);
    }
}
