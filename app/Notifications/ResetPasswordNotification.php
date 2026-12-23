<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('استعادة كلمة المرور — منصة EduGate')
            ->greeting('مرحبًا ' . $notifiable->name . '،')
            ->line('تلقينا طلبًا لاستعادة كلمة المرور الخاصة بحسابك في منصة EduGate.')
            ->action('استعادة كلمة المرور', $url)
            ->line('هذا الرابط صالح لمدة 60 دقيقة، ويُستخدم مرة واحدة فقط.')
            ->line('إذا لم تطلب استعادة كلمة المرور، فتجاهل هذه الرسالة — لن يتغير حسابك.');
    }
}
