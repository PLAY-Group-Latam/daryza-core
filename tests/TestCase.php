<?php

namespace Tests;

use App\Http\Web\Middleware\Auth\EnsureMfaIsVerified;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    /** Respuesta simulada de Cloudflare Turnstile (siteverify). */
    protected bool $turnstilePasses = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Nunca llamar a servicios externos desde los tests.
        config(['services.turnstile.secret_key' => 'test-secret', 'services.turnstile.site_key' => 'test-site']);

        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'challenges.cloudflare.com')) {
                return Http::response(['success' => $this->turnstilePasses]);
            }

            if (str_contains($request->url(), 'api.pwnedpasswords.com')) {
                // Respuesta k-anonymity: sufijo SHA-1 de "password1234" en mayúsculas → filtrada.
                $sha1 = strtoupper(sha1('password1234'));

                return Http::response(substr($sha1, 5).':1000');
            }

            return null;
        });
    }

    /**
     * Sesión de administrador que ya superó el desafío MFA (como tras un login real).
     * Para probar la exigencia del MFA usar actingAsWithoutMfa().
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        return parent::actingAs($user, $guard)->withSession([EnsureMfaIsVerified::SESSION_KEY => true]);
    }

    public function actingAsWithoutMfa(Authenticatable $user): static
    {
        return parent::actingAs($user);
    }

    protected function failTurnstile(): static
    {
        $this->turnstilePasses = false;

        return $this;
    }
}
