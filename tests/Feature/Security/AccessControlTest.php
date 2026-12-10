<?php

/**
 * REQ-02 · Control de accesos y autenticación (IAM).
 * Tests mínimos de docs/spec/control-accesos-auth-iam.md.
 * Turnstile y pwnedpasswords se simulan en tests/TestCase.php (no hay llamadas externas).
 */

use App\Http\Web\Middleware\Auth\EnsureMfaIsVerified;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

const TURNSTILE_OK = ['cf-turnstile-response' => 'test-token'];

/** Usuario con MFA configurado y un secreto TOTP real. */
function userWithTotp(array $recoveryCodes = ['recovery-aaaa', 'recovery-bbbb']): array
{
    $secret = (new Google2FA)->generateSecretKey();

    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return [$user, $secret];
}

function startLogin($test, User $user): void
{
    $test->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + TURNSTILE_OK)
        ->assertRedirect(route('two-factor.login'));
}

// IAM-01 · Ninguna ruta del panel responde sin sesión.
it('no expone ninguna ruta del panel sin sesión', function () {
    $public = [
        'home', 'login', 'login.store', 'logout', 'password.request', 'password.email', 'password.reset',
        'password.update', 'two-factor.login', 'two-factor.login.store', 'portal.jobs.index',
        'portal.jobs.show', 'portal.jobs.apply', 'index', 'storage.local', 'storage.local.upload',
    ];

    $checked = 0;

    foreach (Route::getRoutes() as $route) {
        if (str_starts_with($route->uri(), 'api/') || $route->uri() === 'up' || in_array($route->getName(), $public, true)) {
            continue;
        }

        $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());

        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $status = $this->call($method, '/'.ltrim($uri, '/'))->getStatusCode();

            expect(in_array($status, [302, 401, 403, 404, 405], true))
                ->toBeTrue("{$method} /{$uri} respondió {$status} sin sesión");

            if ($status === 302) {
                expect($this->call($method, '/'.ltrim($uri, '/'))->headers->get('Location'))
                    ->toBe(route('login'), "{$method} /{$uri} no redirige al login");
            }
            $checked++;
        }
    }

    expect($checked)->toBeGreaterThan(20);
});

// IAM-02 · Sin registro público.
it('no permite el registro público', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.com'])->assertNotFound();
});

// IAM-02 · Cuenta desactivada.
it('rechaza el login de una cuenta desactivada con el mismo mensaje genérico', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $user->forceFill(['is_active' => false])->save();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + TURNSTILE_OK)
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('cierra la sesión abierta de una cuenta que se desactiva', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('profile.edit'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user->fresh())->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('un administrador desactiva a otro y no puede desactivarse a sí mismo', function () {
    $admin = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($admin)->delete(route('users.destroy', $other))->assertRedirect();
    expect($other->fresh()->is_active)->toBeFalse()->and($other->fresh())->not->toBeNull();

    $this->actingAs($admin)->delete(route('users.destroy', $admin));
    expect($admin->fresh()->is_active)->toBeTrue();

    $this->actingAs($admin)->patch(route('users.activate', $other));
    expect($other->fresh()->is_active)->toBeTrue();
});

// IAM-03 · MFA obligatorio.
it('obliga a configurar el MFA a quien aún no lo tiene', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $this->actingAsWithoutMfa($user)->get(route('profile.edit'))
        ->assertRedirect(route('two-factor.show'));

    $this->actingAsWithoutMfa($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('two-factor.show'))
        ->assertSuccessful();
});

it('un admin sin MFA lo configura de punta a punta desde su primer login', function () {
    $user = User::factory()->withoutTwoFactor()->create();
    $inertia = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'];

    // 1. Login normal: entra y lo mandan a configurar el MFA (que pide confirmar la contraseña).
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'] + TURNSTILE_OK);
    $this->get(route('profile.edit'))->assertRedirect(route('two-factor.show'));
    $this->get(route('two-factor.show'))->assertRedirect(route('password.confirm'));

    // 2. Confirmar la contraseña vuelve a la pantalla del MFA (sin bucle).
    $this->withHeaders($inertia)->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect(route('two-factor.show'));
    $this->get(route('two-factor.show'))->assertOk();

    // 3. Activar, ver el QR y confirmar con un código de la app.
    $this->post(route('two-factor.enable'))->assertRedirect();
    $this->getJson(route('two-factor.qr-code'))->assertOk()->assertJsonStructure(['svg']);

    $secret = decrypt($user->fresh()->two_factor_secret);
    $this->post(route('two-factor.confirm'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertSessionHasNoErrors();

    // 4. MFA activo y acceso completo al panel en esta misma sesión.
    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->get(route('profile.edit'))->assertOk();
});

it('exige el desafío MFA a una sesión que no lo superó', function () {
    [$user] = userWithTotp();

    $this->actingAsWithoutMfa($user)->get(route('profile.edit'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('no permite desactivar el MFA', function () {
    [$user] = userWithTotp();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('two-factor.disable'))
        ->assertForbidden();

    expect($user->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

it('entra con un código TOTP válido y marca la sesión', function () {
    [$user, $secret] = userWithTotp();

    startLogin($this, $user);

    $this->post(route('two-factor.login.store'), ['code' => (new Google2FA)->getCurrentOtp($secret)])
        ->assertRedirect();

    $this->assertAuthenticatedAs($user);
    expect(session(EnsureMfaIsVerified::SESSION_KEY))->toBeTrue();
    $this->get(route('profile.edit'))->assertOk();
});

it('rechaza un código TOTP inválido', function () {
    [$user] = userWithTotp();

    startLogin($this, $user);

    $this->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
});

it('rechaza reutilizar el mismo código TOTP', function () {
    [$user, $secret] = userWithTotp();
    $code = (new Google2FA)->getCurrentOtp($secret);

    startLogin($this, $user);
    $this->post(route('two-factor.login.store'), ['code' => $code]);
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'));
    $this->assertGuest();

    startLogin($this, $user);
    $this->post(route('two-factor.login.store'), ['code' => $code]);
    $this->assertGuest();
});

it('un código de recuperación sirve una sola vez', function () {
    [$user] = userWithTotp(['recovery-aaaa', 'recovery-bbbb']);

    startLogin($this, $user);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-aaaa']);
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'));

    startLogin($this, $user);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-aaaa']);
    $this->assertGuest();
});

// IAM-04 · Fuerza bruta.
it('bloquea el login tras 5 intentos fallidos', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'mala-'.$i] + TURNSTILE_OK)
            ->assertStatus(422);
    }

    $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'password'] + TURNSTILE_OK)
        ->assertTooManyRequests();

    $this->assertGuest();
});

it('bloquea el desafío MFA tras 5 códigos erróneos', function () {
    [$user] = userWithTotp();

    startLogin($this, $user);

    foreach (range(1, 5) as $i) {
        $this->post(route('two-factor.login.store'), ['code' => '00000'.$i])->assertRedirect();
    }

    // Sigue bloqueado, pero vuelve al desafío con el aviso en vez de la página 429.
    $this->post(route('two-factor.login.store'), ['code' => '000006'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors(['code' => 'Demasiados intentos. Podrás volver a intentarlo en 15 minuto(s).']);
});

it('el login del panel no exige Turnstile (lo protegen el bloqueo por intentos y la 2FA)', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    $this->failTurnstile()
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

it('responde igual al pedir el reset de un correo que existe y de uno que no', function () {
    $user = User::factory()->create();

    $existing = $this->post(route('password.email'), ['email' => $user->email]);
    $missing = $this->post(route('password.email'), ['email' => 'nadie@example.com']);

    expect($missing->getStatusCode())->toBe($existing->getStatusCode());
    $existing->assertSessionHasNoErrors();
    $missing->assertSessionHasNoErrors();
    expect(session('status'))->toBe($this->post(route('password.email'), ['email' => 'otro@example.com'])->getSession()->get('status'));
});

// IAM-05 · Política de contraseñas.
it('rechaza una contraseña débil al crear un usuario', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('users.store'), [
            'name' => 'Nuevo', 'email' => 'nuevo@example.com',
            'password' => 'password1234', 'password_confirmation' => 'password1234',
        ])
        ->assertSessionHasErrors('password');

    expect(User::where('email', 'nuevo@example.com')->exists())->toBeFalse();
});

it('acepta una contraseña robusta al crear un usuario', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('users.store'), [
            'name' => 'Nuevo', 'email' => 'nuevo@example.com',
            'password' => 'Clave-Segura-2026', 'password_confirmation' => 'Clave-Segura-2026',
        ])
        ->assertSessionHasNoErrors();

    expect(User::where('email', 'nuevo@example.com')->first()->is_active)->toBeTrue();
});

// IAM-06 · Cambiar la contraseña cierra las demás sesiones.
it('invalida las sesiones abiertas antes de un cambio de contraseña', function () {
    $user = User::factory()->create();

    // Sesión iniciada con el hash anterior de la contraseña.
    $this->actingAs($user)
        ->withSession(['password_hash_web' => 'hash-de-la-contraseña-anterior'])
        ->get(route('profile.edit'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

// IAM-07 · Logout solo por POST.
it('no permite cerrar sesión con GET', function () {
    $this->actingAs(User::factory()->create())->get('/logout')->assertStatus(405);
});

// IAM-08 · Cookie de sesión.
it('configura la cookie de sesión como HttpOnly, SameSite y de 30 minutos en producción', function () {
    expect(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax');

    // Valores que recibe el contenedor de producción (docker-compose.yml).
    $compose = file_get_contents(base_path('docker-compose.yml'));
    expect($compose)->toContain("SESSION_LIFETIME: '30'")
        ->toContain("SESSION_SECURE_COOKIE: 'true'")
        ->toContain("SESSION_HTTP_ONLY: 'true'");
});

// IAM-11 · Formularios públicos.
it('rechaza un formulario público sin token de Turnstile', function () {
    $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'ana@example.com'])
        ->assertStatus(400);

    $this->failTurnstile()
        ->withHeader('X-Turnstile-Token', 'token-invalido')
        ->postJson('/api/v1/newsletter/subscribe', ['email' => 'ana@example.com'])
        ->assertStatus(400);
});

it('limita los envíos de formularios públicos a 5 por minuto', function () {
    foreach (range(1, 5) as $i) {
        $status = $this->withHeader('X-Turnstile-Token', 'test-token')
            ->postJson('/api/v1/newsletter/subscribe', ['email' => "ana{$i}@example.com"])
            ->getStatusCode();

        expect($status)->not->toBe(429);
    }

    $this->withHeader('X-Turnstile-Token', 'test-token')
        ->postJson('/api/v1/newsletter/subscribe', ['email' => 'ana6@example.com'])
        ->assertTooManyRequests();
});

// IAM-09 · Auditoría.
it('registra el login fallido en el log de seguridad sin la contraseña', function () {
    $log = tempnam(sys_get_temp_dir(), 'security');
    config(['logging.channels.security.with.stream' => $log]);

    $user = User::factory()->create();
    $secretPassword = 'NoDebeAparecer-'.Str::random(8);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => $secretPassword] + TURNSTILE_OK);

    $contents = file_get_contents($log);
    expect($contents)->toContain('auth.failed')
        ->toContain($user->email)
        ->not->toContain($secretPassword);

    unlink($log);
});
