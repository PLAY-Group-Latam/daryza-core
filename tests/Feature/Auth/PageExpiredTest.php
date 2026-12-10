<?php

use App\Models\User;
use App\Support\Security\PanelSessionHint;
use Illuminate\Support\Facades\Route;

// Sesión caducada por inactividad / 419: nunca se muestra una pantalla de error en el panel.
beforeEach(function () {
    Route::middleware('web')->patch('/_test/expired', fn () => abort(419));
});

test('un 419 sin sesión previa vuelve al login con 303 y un aviso', function () {
    $this->withHeader('X-Inertia', 'true')
        ->patch('/_test/expired')
        ->assertStatus(303)
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'La página estuvo inactiva mucho tiempo. Vuelve a intentarlo.');
});

test('un 419 tras caducar la sesión explica que se cerró por inactividad', function () {
    $this->withCookie(PanelSessionHint::COOKIE, '1')
        ->withHeader('X-Inertia', 'true')
        ->patch('/_test/expired')
        ->assertStatus(303)
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', PanelSessionHint::EXPIRED_MESSAGE);
});

test('un 419 con sesión vuelve a la misma página con 303 y un aviso', function () {
    $this->actingAs(User::factory()->create())
        ->from('/usuarios')
        ->withHeader('X-Inertia', 'true')
        ->patch('/_test/expired')
        ->assertStatus(303)
        ->assertRedirect('/usuarios')
        ->assertSessionHas('error', 'La página estuvo inactiva mucho tiempo. Vuelve a intentarlo.');
});

test('las peticiones JSON siguen recibiendo 419', function () {
    $this->patchJson('/_test/expired')->assertStatus(419);
});

test('al abrir el panel con la sesión caducada se avisa en el login', function () {
    $this->withCookie(PanelSessionHint::COOKIE, '1')
        ->get('/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', PanelSessionHint::EXPIRED_MESSAGE);
});

test('quien nunca inició sesión llega al login sin aviso', function () {
    $this->get('/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionMissing('status');
});

test('cerrar sesión quita la marca para no avisar de inactividad', function () {
    $this->actingAs(User::factory()->create())
        ->withCookie(PanelSessionHint::COOKIE, '1')
        ->post(route('logout'))
        ->assertCookieExpired(PanelSessionHint::COOKIE);
});
