<?php

use App\Http\Web\Middleware\Auth\EnsureMfaIsVerified;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

// REQ-02 IAM-03: cambiar la app autenticadora verificando antes el MFA actual.

const OLD_SECRET = 'JBSWY3DPEHPK3PXP';

function mfaUser(): User
{
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt(OLD_SECRET),
        'two_factor_recovery_codes' => encrypt(json_encode(['recovery-one', 'recovery-two'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $user;
}

function mfaSession(): array
{
    return [
        EnsureMfaIsVerified::SESSION_KEY => true,
        'auth.password_confirmed_at' => time(),
    ];
}

test('user can change authenticator app after verifying the current one', function () {
    $user = mfaUser();
    $otp = new Google2FA;

    $this->actingAs($user)->withSession(mfaSession())
        ->from(route('two-factor.show'))
        ->post(route('two-factor.change.start'), ['code' => $otp->getCurrentOtp(OLD_SECRET)])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('two-factor.show'));

    $setup = $this->getJson(route('two-factor.change.setup'))
        ->assertOk()
        ->assertJsonStructure(['svg', 'secretKey'])
        ->json();

    // Hasta confirmar, el secreto anterior sigue siendo el válido.
    expect(decrypt($user->fresh()->two_factor_secret))->toBe(OLD_SECRET);

    $this->from(route('two-factor.show'))
        ->post(route('two-factor.change.confirm'), ['new_code' => $otp->getCurrentOtp($setup['secretKey'])])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'two-factor-app-changed');

    expect(decrypt($user->fresh()->two_factor_secret))->toBe($setup['secretKey']);
    $this->getJson(route('two-factor.change.setup'))->assertNotFound();
});

test('a recovery code can be used to verify, and it is consumed', function () {
    $user = mfaUser();

    $this->actingAs($user)->withSession(mfaSession())
        ->from(route('two-factor.show'))
        ->post(route('two-factor.change.start'), ['recovery_code' => 'recovery-one'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->recoveryCodes())->not->toContain('recovery-one')
        ->and($user->fresh()->recoveryCodes())->toContain('recovery-two');
});

test('a wrong current code does not start the change', function () {
    $user = mfaUser();

    $this->actingAs($user)->withSession(mfaSession())
        ->from(route('two-factor.show'))
        ->post(route('two-factor.change.start'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->getJson(route('two-factor.change.setup'))->assertNotFound();
});

test('a code from the new app is required to confirm', function () {
    $user = mfaUser();

    $this->actingAs($user)->withSession(mfaSession())
        ->from(route('two-factor.show'))
        ->post(route('two-factor.change.start'), ['recovery_code' => 'recovery-one']);

    $this->from(route('two-factor.show'))
        ->post(route('two-factor.change.confirm'), ['new_code' => (new Google2FA)->getCurrentOtp(OLD_SECRET)])
        ->assertSessionHasErrors('new_code');

    expect(decrypt($user->fresh()->two_factor_secret))->toBe(OLD_SECRET);
});

test('verification is throttled after five failures', function () {
    $user = mfaUser();

    foreach (range(1, 5) as $i) {
        $this->actingAs($user)->withSession(mfaSession())
            ->post(route('two-factor.change.start'), ['code' => '000000']);
    }

    $this->from(route('two-factor.show'))
        ->post(route('two-factor.change.start'), ['code' => (new Google2FA)->getCurrentOtp(OLD_SECRET)])
        ->assertSessionHasErrors(['code' => 'Demasiados intentos. Podrás volver a intentarlo en 15 minuto(s).']);
});

test('changing the app requires a recent password confirmation', function () {
    $user = mfaUser();

    $this->actingAs($user)->withSession([EnsureMfaIsVerified::SESSION_KEY => true])
        ->post(route('two-factor.change.start'), ['code' => '000000'])
        ->assertRedirect(route('password.confirm'));
});
