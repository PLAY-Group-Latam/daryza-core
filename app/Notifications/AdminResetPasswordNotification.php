<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Enlace para crear/restablecer la contraseña del panel, con la plantilla de correos de Daryza
 * (resources/views/layouts/mail.blade.php) en vez de la genérica de Laravel.
 * Se usa en "olvidé mi contraseña" y al crear un usuario por consola.
 */
class AdminResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Restablecer contraseña del panel')
            ->view('mail.admin.reset-password', [
                'username' => $notifiable->name,
                'url' => $this->resetUrl($notifiable),
                'minutes' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
            ]);
    }
}
