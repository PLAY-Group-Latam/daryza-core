<?php

namespace App\Http\Web\Services;

use App\Models\User;
use App\Notifications\TwoFactorResetNotification;
use App\Support\Security\SecurityLog;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function create(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        SecurityLog::event('user.created', ['user_id' => $user->id, 'by' => auth()->id()]);

        return $user;
    }

    public function update(User $user, array $data): User
    {
        $passwordChanged = ! empty($data['password']);

        if ($passwordChanged) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if (empty(array_diff_assoc($data, $user->only(array_keys($data))))) {
            return $user;
        }

        $user->update($data);

        if ($passwordChanged) {
            // IAM-05: al cambiar el hash, AuthenticateSession cierra las sesiones abiertas de ese usuario.
            SecurityLog::event('auth.password_changed', ['user_id' => $user->id, 'by' => auth()->id()]);
        }

        return $user;
    }

    /**
     * REQ-02 IAM-08: los usuarios no se borran, se desactivan (conserva la auditoría).
     * Su sesión se cierra en la siguiente petición (middleware "active").
     */
    public function deactivate(User $user, ?User $by = null): User
    {
        if ($by && $by->is($user)) {
            throw new \DomainException('No puedes desactivar tu propio usuario.');
        }

        if ($user->isSuperAdmin()) {
            throw new \DomainException('No se puede desactivar al super administrador.');
        }

        $user->forceFill(['is_active' => false])->save();

        SecurityLog::event('user.deactivated', ['user_id' => $user->id, 'by' => $by?->id]);

        return $user;
    }

    /**
     * REQ-02 IAM-03: reinicia la 2FA (p. ej. perdió el teléfono y los códigos de recuperación).
     * En su siguiente login deberá configurarla de nuevo. No toca la contraseña.
     *
     * @param  string|null  $byLabel  quién lo autoriza cuando no hay usuario (consola)
     */
    public function resetMfa(User $user, ?User $by = null, ?string $byLabel = null): User
    {
        if ($by && $by->is($user)) {
            throw new \DomainException('No puedes reiniciar tu propia verificación en dos pasos.');
        }

        if ($by && $user->isSuperAdmin() && ! $by->isSuperAdmin()) {
            throw new \DomainException('Solo un super administrador puede reiniciar la verificación de otro super administrador.');
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        SecurityLog::event('mfa.reset', ['user_id' => $user->id, 'by' => $by?->id ?? $byLabel ?? 'console']);

        $user->notify(new TwoFactorResetNotification);

        return $user;
    }

    public function activate(User $user, ?User $by = null): User
    {
        $user->forceFill(['is_active' => true])->save();

        SecurityLog::event('user.activated', ['user_id' => $user->id, 'by' => $by?->id]);

        return $user;
    }
}
