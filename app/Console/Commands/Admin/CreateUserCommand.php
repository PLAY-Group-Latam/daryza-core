<?php

namespace App\Console\Commands\Admin;

use App\Models\User;
use App\Support\Security\SecurityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * REQ-02 IAM-08: crea un usuario del admin sin contraseña utilizable y le envía un enlace
 * para definirla. Nunca se envía una contraseña por email.
 */
class CreateUserCommand extends Command
{
    protected $signature = 'admin:create-user {email} {name}';

    protected $description = 'Crea un usuario del admin y le envía un enlace para definir su contraseña';

    public function handle(): int
    {
        $data = ['email' => Str::lower($this->argument('email')), 'name' => $this->argument('name')];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = new User($data);
        $user->password = Str::password(64); // aleatoria y desconocida: no se puede usar para entrar
        $user->email_verified_at = now();
        $user->save();

        SecurityLog::event('user.created', ['user_id' => $user->id, 'by' => 'console']);

        $status = Password::broker()->sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            $this->warn("Usuario creado, pero no se pudo enviar el enlace ({$status}). Revisa la configuración de correo.");

            return self::SUCCESS;
        }

        $this->info("Usuario {$user->email} creado. Se envió un enlace para definir la contraseña.");
        $this->line('Al entrar por primera vez deberá configurar el MFA.');

        return self::SUCCESS;
    }
}
