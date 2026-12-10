<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\LoginRateLimiter;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Web\Responses\GenericPasswordResetLinkResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // REQ-02 IAM-04: bloqueo de 15 minutos tras 5 intentos fallidos (email + IP).
        $this->app->singleton(FortifyLoginRateLimiter::class, LoginRateLimiter::class);

        // REQ-02 IAM-04: "olvidé mi contraseña" responde siempre igual.
        $this->app->singleton(FailedPasswordResetLinkRequestResponse::class, GenericPasswordResetLinkResponse::class);
        $this->app->singleton(SuccessfulPasswordResetLinkRequestResponse::class, GenericPasswordResetLinkResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * REQ-02 IAM-02 / IAM-04: login.
     */
    private function configureAuthentication(): void
    {
        // Mismo resultado (null → "Credenciales incorrectas.") si el usuario no existe,
        // la contraseña es incorrecta o el usuario está desactivado.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input(Fortify::username()))->first();

            // Siempre se comprueba un hash (aunque el correo no exista) para que el tiempo de
            // respuesta no revele qué correos están registrados.
            $passwordOk = Hash::check(
                (string) $request->input('password'),
                $user?->password ?? '$2y$12$'.str_repeat('a', 53)
            );

            return $user && $user->is_active && $passwordOk ? $user : null;
        });

        // El bloqueo por intentos fallidos (EnsureLoginIsNotThrottled + LoginRateLimiter) va primero.
        // Sin Turnstile en el login del panel: lo protegen el bloqueo por intentos y la 2FA obligatoria.
        Fortify::authenticateThrough(fn (Request $request) => array_filter([
            EnsureLoginIsNotThrottled::class,
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectIfTwoFactorAuthenticatable::class : null,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]));
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(function (Request $request) {
            // El enlace es de un solo uso y caduca: se comprueba al abrirlo para no mostrar
            // un formulario que luego fallará. Mismo resultado si el correo no existe.
            $user = User::where('email', (string) $request->email)->first();
            $tokenValid = $user !== null
                && Password::broker()->tokenExists($user, (string) $request->route('token'));

            return Inertia::render('auth/reset-password', [
                'email' => $request->email,
                'token' => $request->route('token'),
                'tokenValid' => $tokenValid,
            ]);
        });

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        // REQ-02 IAM-03: 5 códigos MFA por sesión de login + IP cada 15 minutos.
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinutes(15, 5)
                ->by($request->session()->get('login.id').'|'.$request->ip())
                // En vez de la página genérica "429 Too Many Requests", se vuelve al desafío
                // con el aviso bajo el campo (sirve tanto para el código como para el de recuperación).
                ->response(function (Request $request, array $headers) {
                    $minutes = (int) max(1, ceil(((int) ($headers['Retry-After'] ?? 900)) / 60));
                    $message = "Demasiados intentos. Podrás volver a intentarlo en {$minutes} minuto(s).";

                    return redirect()->route('two-factor.login')
                        ->withErrors(['code' => $message, 'recovery_code' => $message]);
                });
        });

        // REQ-02 IAM-04: límite adicional por IP (frena ataques contra muchos emails).
        // El límite por email + IP de intentos fallidos está en LoginRateLimiter.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });
    }
}
