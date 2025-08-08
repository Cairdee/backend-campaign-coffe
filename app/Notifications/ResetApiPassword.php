<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordBase;
use Illuminate\Notifications\Messages\MailMessage;

class ResetApiPassword extends ResetPasswordBase
{
    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Permintaan Reset Password')
            ->view('emails.reset-password', [
                'token' => $this->token
            ]);
    }
}
