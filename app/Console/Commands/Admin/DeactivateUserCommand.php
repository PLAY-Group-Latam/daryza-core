<?php

namespace App\Console\Commands\Admin;

use App\Models\User;
use App\Support\Security\SecurityLog;
use Illuminate\Console\Command;

/**
 * REQ-02 IAM-08: desactiva un usuario (no se borra). Su sesión se cierra en la siguiente
 * petición (middleware "active").
 */
class DeactivateUserCommand extends Command
{
    protected $signature = 'admin:deactivate {email} {--by= : Quién lo solicita (para auditoría)}';

    protected $description = 'Desactiva un usuario del admin';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No existe un usuario con ese email.');

            return self::FAILURE;
        }

        $user->forceFill(['is_active' => false])->save();

        SecurityLog::event('user.deactivated', ['user_id' => $user->id, 'by' => $this->option('by') ?: 'console']);

        $this->info("Usuario {$user->email} desactivado.");

        return self::SUCCESS;
    }
}
