<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

class LoginCodeNotification extends Notification
{
    public function __construct(
        private readonly string $code
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre code de connexion AeroConnect')
            ->greeting('Bonjour !')
            ->line('Une connexion à votre compte AeroConnect a été demandée.')
            ->line('Votre code de vérification :')
            ->line(new HtmlString(
    '<strong style="color: #0a74f6; font-size: 30px; letter-spacing: 5px;">'
    . e($this->code)
    . '</strong>'
))
            ->line('Ce code expire dans 5 minutes. Ne le partagez avec personne.')
            ->line('Si vous n’avez pas demandé cette connexion, ignorez cet email.')
            ->salutation('L’équipe AeroConnect');
    }
}