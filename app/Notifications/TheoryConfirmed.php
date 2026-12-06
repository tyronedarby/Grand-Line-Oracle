<?php

namespace App\Notifications;

use App\Models\Entry;
use Illuminate\Notifications\Notification;

class TheoryConfirmed extends Notification
{
    public function __construct(private Entry $theory, private int $award) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'entry_id' => $this->theory->id,
            'message' => 'Your theory “'.$this->theory->title.'” was confirmed. You earned '.number_format($this->award).' bounty.',
        ];
    }
}
