<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * REQ-02 IAM-03: aviso al usuario de que su 2FA fue reiniciada.
 * Nunca incluye la contraseña: si no la recuerda, se le da el enlace de "olvidé mi contraseña".
 */
class TwoFactorResetNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Misma plantilla que el resto de correos (resources/views/layouts/mail.blade.php).
        return (new MailMessage)
            ->subject('Tu verificación en dos pasos fue reiniciada')
            ->view('mail.admin.two-factor-reset', [
                'username' => $notifiable->name,
                'loginUrl' => route('login'),
                'forgotPasswordUrl' => route('password.request'),
            ]);
    }
}
