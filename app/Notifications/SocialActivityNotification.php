<?php

namespace App\Notifications;

use App\Enums\Notification\SocialActivityType;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SocialActivityNotification extends Notification
{
    use Queueable;

    public string $type;

    /**
     * @param  SocialActivityType|string  $type
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        SocialActivityType|string $type,
        public array $data = [],
    ) {
        $this->type = $type instanceof SocialActivityType ? $type->value : $type;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return array_merge([
            'type' => $this->type,
        ], $this->data);
    }
}
