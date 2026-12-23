<?php

namespace App\Support;

use App\Models\CourseSection;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * إرسال الإشعارات بأمان (التطبيقان 4 و5):
 * الإشعار يُحفظ في قاعدة البيانات ليظهر في الجرس، ويُبث لحظياً عبر
 * Reverb إن كان مهيأً. أي فشل في البث (مثل غياب خادم WebSocket على
 * الاستضافة المشتركة) يُسجَّل في الـ Logs ولا يوقف الموقع أبداً.
 */
class SafeNotify
{
    public static function send(User $user, Notification $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $e) {
            Log::error('Notification delivery failed (broadcast or mail)', [
                'user_id' => $user->id,
                'notification' => get_class($notification),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** إشعار كل الطلاب المسجلين فعلياً في شعبة. */
    public static function sectionStudents(CourseSection $section, Notification $notification): void
    {
        $students = $section->students()
            ->wherePivot('status', 'active')
            ->where('users.status', 'active')
            ->get();

        foreach ($students as $student) {
            self::send($student, clone $notification);
        }
    }

    /** هل البث اللحظي مهيأ فعلاً (Reverb/Pusher بمفاتيح)؟ */
    public static function broadcastEnabled(): bool
    {
        $driver = config('broadcasting.default');
        if (! in_array($driver, ['reverb', 'pusher'], true)) {
            return false;
        }

        return filled(config("broadcasting.connections.{$driver}.key"));
    }
}
