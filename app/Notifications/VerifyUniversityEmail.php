<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyUniversityEmail extends Notification
{
    public function __construct(private readonly string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirma tu correo universitario')
            ->line('Confirma tu correo universitario desde tu sesión de Wasiok.')
            ->action('Confirmar correo', $this->url)
            ->line('El enlace vence en una hora.');
    }
}
