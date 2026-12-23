<?php

namespace App\Notifications;

use App\Support\SafeNotify;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Notifications\Notification;

/**
 * إشعار عام داخل الموقع (التطبيق 4) يُبث لحظياً (التطبيق 5):
 * - Database Channel: يظهر في جرس التنبيهات.
 * - Broadcast Channel: قناة خاصة لكل مستخدم (users.{id}) تصل فوراً
 *   عبر Reverb/Echo إن كان البث مهيأً، وإلا يبقى إشعار الجرس فقط
 *   (هذا حال الاستضافة المشتركة التي لا تشغّل WebSocket دائماً).
 */
class UserNotification extends Notification implements ShouldBroadcast
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (SafeNotify::broadcastEnabled()) {
            $channels[] = 'broadcast';
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    /**
     * القناة الخاصة بالمستخدم المعني فقط (users.{id}) تُحدَّد من
     * User::routeNotificationForBroadcast()، وتُحمى بصلاحية في
     * routes/channels.php فلا يصل الإشعار لغير صاحبه.
     */
    public function broadcastOn(): array
    {
        return [];
    }

    public function broadcastWith(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
