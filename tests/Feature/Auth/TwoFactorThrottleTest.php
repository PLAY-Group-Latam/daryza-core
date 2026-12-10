<?php

use App\Models\User;

// REQ-02 IAM-03: tras 5 códigos fallidos el desafío MFA avisa cuánto falta para reintentar.
test('two factor challenge shows retry message when throttled', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
        'cf-turnstile-response' => 'test-token',
    ]);

    foreach (range(1, 5) as $i) {
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'wrong']);
    }

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'wrong'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors([
            'recovery_code' => 'Demasiados intentos. Podrás volver a intentarlo en 15 minuto(s).',
        ]);
});
