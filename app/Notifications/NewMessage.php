<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\User;
use App\Support\SafeNotify;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

class NewMessage extends Notification implements ShouldBroadcast
{
    use Queueable;

    public function __construct(public User $sender, public Conversation $conversation, public string $snippet) {}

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
        return [
            'title' => 'رسالة جديدة من ' . $this->sender->name,
            'body' => $this->snippet,
            'conversation_id' => $this->conversation->id,
        ];
    }
}
