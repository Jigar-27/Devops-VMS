<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewVisitRequest extends Notification
{
    use Queueable;

    public $visit;

    public function __construct($visit)
    {
        $this->visit = $visit;
    }

    public function via($notifiable)
    {
        return ['database']; // Stores notification in the DB
    }

    public function toArray($notifiable)
    {
        return [
            'visit_id' => $this->visit->id,
            'visitor_name' => $this->visit->visitor->name ?? 'A Visitor',
            'message' => 'Visit has been updated. Please review.',
            'url' => route('visits.today', ['highlight' => $this->visit->id]),
        ];
    }
}