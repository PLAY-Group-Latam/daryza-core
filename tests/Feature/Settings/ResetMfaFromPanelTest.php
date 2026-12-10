<?php

use App\Http\Web\Middleware\Auth\EnsureMfaIsVerified;
use App\Models\User;
use App\Notifications\TwoFactorResetNotification;
use Illuminate\Support\Facades\Notification;

// REQ-02 IAM-03: un administrador reinicia la 2FA de otro usuario desde el panel.

function withMfa(User $user): User
{
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code-one'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $user;
}

function actingAdmin($test, User $admin)
{
    return $test->actingAs($admin)->withSession([EnsureMfaIsVerified::SESSION_KEY => true]);
}

test('an admin can reset another user 2FA and the user is notified by email', function () {
    Notification::fake();
    $admin = withMfa(User::factory()->create());
    $other = withMfa(User::factory()->create());
    $passwordBefore = $other->password;

    actingAdmin($this, $admin)
        ->from(route('users.index'))
        ->patch(route('users.reset-mfa', $other))
        ->assertRedirect(route('users.index'))
        ->assertSessionHas('flash.type', 'success');

    $other->refresh();
    expect($other->two_factor_secret)->toBeNull()
        ->and($other->two_factor_recovery_codes)->toBeNull()
        ->and($other->two_factor_confirmed_at)->toBeNull()
        ->and($other->password)->toBe($passwordBefore); // la contraseña no cambia

    Notification::assertSentTo($other, TwoFactorResetNotification::class, function ($notification) use ($other) {
        $mail = $notification->toMail($other)->render();

        // El aviso lleva el enlace de "olvidé mi contraseña", nunca una contraseña.
        return str_contains($mail, route('password.request'));
    });
});

test('an admin cannot reset their own 2FA from the panel', function () {
    Notification::fake();
    $admin = withMfa(User::factory()->create());

    actingAdmin($this, $admin)
        ->from(route('users.index'))
        ->patch(route('users.reset-mfa', $admin))
        ->assertSessionHas('flash.type', 'error');

    expect($admin->fresh()->two_factor_confirmed_at)->not->toBeNull();
    Notification::assertNothingSent();
});

test('only a super admin can reset a super admin 2FA', function () {
    Notification::fake();
    $admin = withMfa(User::factory()->create());
    $super = withMfa(User::factory()->create(['is_super_admin' => true]));
    $otherSuper = withMfa(User::factory()->create(['is_super_admin' => true]));

    actingAdmin($this, $admin)
        ->from(route('users.index'))
        ->patch(route('users.reset-mfa', $super))
        ->assertSessionHas('flash.type', 'error');
    expect($super->fresh()->two_factor_confirmed_at)->not->toBeNull();

    $this->flushSession(); // otra sesión, de otro usuario
    actingAdmin($this, $otherSuper)
        ->from(route('users.index'))
        ->patch(route('users.reset-mfa', $super))
        ->assertSessionHas('flash.type', 'success');
    expect($super->fresh()->two_factor_confirmed_at)->toBeNull();
});

test('the console command also notifies the user', function () {
    Notification::fake();
    $user = withMfa(User::factory()->create());

    $this->artisan('admin:reset-mfa', ['email' => $user->email, '--by' => 'soporte@daryza.com'])
        ->assertSuccessful();

    expect($user->fresh()->two_factor_confirmed_at)->toBeNull();
    Notification::assertSentTo($user, TwoFactorResetNotification::class);
});
