<?php

namespace App\Console\Commands\Admin;

use App\Models\User;
use App\Support\Security\SecurityLog;
use Illuminate\Console\Command;

/**
 * REQ-02 IAM-03: resetea el MFA de un usuario (p. ej. perdió el teléfono).
 * En su siguiente login deberá configurarlo de nuevo.
 */
class ResetMfaCommand extends Command
{
    protected $signature = 'admin:reset-mfa {email} {--by= : Quién solicita/autoriza el reset (para auditoría)}';

    protected $description = 'Resetea el MFA de un usuario del admin';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No existe un usuario con ese email.');

            return self::FAILURE;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        SecurityLog::event('mfa.reset', ['user_id' => $user->id, 'by' => $this->option('by') ?: 'console']);

        $this->info("MFA reseteado para {$user->email}. Deberá configurarlo en su siguiente login.");

        return self::SUCCESS;
    }
}
