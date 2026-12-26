<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WasiokEvent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $event,
        private readonly string $message,
        private readonly ?int $resourceId = null,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Aviso de Wasiok')->line($this->message);
    }

    /** @return array{event: string, message: string, resource_id: ?int} */
    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event, 'message' => $this->message, 'resource_id' => $this->resourceId];
    }
}
