<?php

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

// El enlace de restablecer contraseña es de un solo uso: la página avisa si ya se usó o caducó.

test('a fresh reset link shows the form', function () {
    $user = User::factory()->create();
    $token = Password::broker()->createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/reset-password')
            ->where('tokenValid', true));
});

test('a used reset link is reported as invalid and cannot be reused', function () {
    $user = User::factory()->create();
    $token = Password::broker()->createToken($user);
    $data = [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NuevaClave2026xyz',
        'password_confirmation' => 'NuevaClave2026xyz',
    ];

    $this->post(route('password.update'), $data)->assertSessionHasNoErrors();

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertInertia(fn (Assert $page) => $page->where('tokenValid', false));

    $this->post(route('password.update'), ['password' => 'OtraClave2026abc', 'password_confirmation' => 'OtraClave2026abc'] + $data)
        ->assertSessionHasErrors('email');
});

test('an unknown email is reported the same as an invalid link', function () {
    $this->get(route('password.reset', ['token' => 'cualquiera', 'email' => 'nadie@example.com']))
        ->assertInertia(fn (Assert $page) => $page->where('tokenValid', false));
});
