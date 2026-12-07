<?php

// REQ-02 IAM-02: no hay registro público; las cuentas las crea un administrador.
test('registration screen is not available', function () {
    $this->get('/register')->assertNotFound();
});

test('users cannot self register', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'Clave-Segura-2026',
        'password_confirmation' => 'Clave-Segura-2026',
    ])->assertNotFound();

    $this->assertGuest();
});
