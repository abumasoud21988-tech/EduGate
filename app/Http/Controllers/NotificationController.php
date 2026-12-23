<?php

namespace App\Http\Controllers;

/**
 * التطبيق العملي 4 — إدارة الإشعارات:
 * قائمة الإشعارات، وتحديد إشعار كمقروء (markAsRead)، وتحديد الكل كمقروء.
 * عدّاد غير المقروء يظهر على جرس التنبيهات في التخطيط الرئيسي.
 */
class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return view('student.notifications', [
            'notifications' => $user->notifications()->latest()->paginate(15),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markRead(string $id)
    {
        $notification = auth()->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return back()->with('success', 'تم تحديد الإشعار كمقروء.');
    }

    public function markAllRead()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'تم تحديد كل الإشعارات كمقروءة.');
    }
}
