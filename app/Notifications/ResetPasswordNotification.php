<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends BaseResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('إعادة تعيين كلمة المرور')
            ->greeting('مرحباً ' . $notifiable->name . '،')
            ->line('وصلنا طلباً لإعادة تعيين كلمة المرور الخاصة بحسابك.')
            ->action('إعادة تعيين كلمة المرور', $this->resetUrl($notifiable))
            ->line('ينتهي صلاحية هذا الرابط خلال :minutes دقيقة.', ['minutes' => config('auth.passwords.' . config('auth.defaults.passwords') . '.expire')])
            ->line('إذا لم تطلب ذلك، يمكنك تجاهل هذه الرسالة؛ لن تتغير كلمتك.');
    }
}
