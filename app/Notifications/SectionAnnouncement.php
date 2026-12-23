<?php

namespace App\Notifications;

use App\Support\SafeNotify;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

class SectionAnnouncement extends Notification implements ShouldBroadcast
{
    use Queueable;

    public function __construct(public string $title, public string $body, public ?int $sectionId = null) {}

    public function via(object $notifiable): array
    {
        // قاعدة بيانات دائماً (الجرس)، وبث لحظي فقط إن كان Reverb مهيأً
        return SafeNotify::broadcastEnabled() ? ['database', 'broadcast'] : ['database'];
    }

    /** القناة الخاصة users.{id} من User::routeNotificationForBroadcast() */
    public function broadcastOn(): array
    {
        return [];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'section_id' => $this->sectionId];
    }
}
