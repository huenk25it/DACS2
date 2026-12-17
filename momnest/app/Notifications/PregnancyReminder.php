<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class PregnancyReminder extends Notification
{
    public function __construct(private string $message, private ?string $path = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'path' => $this->path];
    }
}
