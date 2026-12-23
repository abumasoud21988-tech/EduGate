<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * التطبيق العملي 4 — إشعار أمان عند تسجيل الدخول (Mail Channel):
 * إيميل تنبيه للمستخدم يخبره أنه تم تسجيل الدخول إلى حسابه مع الوقت.
 * الدرايفر الافتراضي log (MAIL_MAILER=log) فلا يُرسل بريد حقيقي إلا
 * بعد تهيئة SMTP في .env.
 */
class LoginAlertNotification extends Notification
{
    use Queueable;

    public function __construct(public string $ip = '') {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('تنبيه أمان: تسجيل دخول إلى حسابك في EduGate')
            ->greeting('مرحباً '.$notifiable->name)
            ->line('تم تسجيل الدخول إلى حسابك في منصة EduGate بتاريخ '.now()->format('Y-m-d H:i').'.')
            ->when($this->ip !== '', fn (MailMessage $m) => $m->line('عنوان IP: '.$this->ip))
            ->line('إذا لم تكن أنت من سجّل الدخول، غيّر كلمة المرور فوراً وتواصل مع إدارة المنصة.');
    }
}
