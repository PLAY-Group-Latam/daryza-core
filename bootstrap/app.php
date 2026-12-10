<?php

use App\Http\Api\v1\Middleware\JwtFromCookie;
use App\Http\Api\v1\Middleware\TrackApiEvents;
use App\Http\Web\Middleware\Auth\EnsureMfaIsVerified;
use App\Http\Web\Middleware\Auth\EnsureUserIsActive;
use App\Http\Web\Middleware\Auth\ThrottlePasswordResetLinks;
use App\Http\Web\Middleware\HandleAppearance;
use App\Http\Web\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use App\Support\Security\PanelSessionHint;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        api: __DIR__.'/../routes/api/api.php',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        // REQ-02 (IP real): solo se confía en proxies de la red interna (nginx / proxy del host),
        // nunca en '*'. El nginx del contenedor ya entrega la IP del visitante en REMOTE_ADDR.
        $middleware->trustProxies(
            at: ['127.0.0.1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // REQ-02: alias de los middlewares de acceso al admin.
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'mfa' => EnsureMfaIsVerified::class,
            'turnstile' => \App\Http\Api\v1\Middleware\VerifyTurnstile::class,
        ]);

        // Sesión caducada por inactividad (IAM-06): al mandar al login se explica el motivo.
        $middleware->redirectGuestsTo(function (Request $request) {
            if (PanelSessionHint::pullExpired($request)) {
                $request->session()->flash('status', PanelSessionHint::EXPIRED_MESSAGE);
            }

            return route('login');
        });

        $middleware->web(append: [
            AuthenticateSession::class,   // IAM-05: cierra otras sesiones al cambiar la contraseña
            EnsureUserIsActive::class,    // IAM-02: también protege las rutas propias de Fortify
            EnsureMfaIsVerified::class,   // IAM-03: también protege las rutas propias de Fortify
            ThrottlePasswordResetLinks::class, // IAM-04: 3 solicitudes por hora por email
            HandleAppearance::class,
            HandleInertiaRequests::class,
            // AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->api(prepend: [
            JwtFromCookie::class,
        ]);
        $middleware->api(append: [
            TrackApiEvents::class,
        ]);

        $middleware->api(append: [
            // otros middleware si los necesitas
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // 419 (página expirada / token CSRF caducado) en el panel: la sesión dura 30 min de
        // inactividad (IAM-06), así que una pestaña abierta mucho tiempo lo provoca. En vez de la
        // pantalla de error, se lleva al usuario a donde corresponde con un mensaje en español.
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            if ($response->getStatusCode() !== 419 || $request->is('api/*') || ($request->expectsJson() && ! $request->header('X-Inertia'))) {
                return $response;
            }

            // 303: el error ocurre antes del middleware de Inertia, que es quien suele convertir
            // las redirecciones; con 302 el navegador repetiría el PATCH/PUT/DELETE contra /login.
            if (! $request->user()) {
                $message = PanelSessionHint::pullExpired($request)
                    ? PanelSessionHint::EXPIRED_MESSAGE
                    : 'La página estuvo inactiva mucho tiempo. Vuelve a intentarlo.';

                return redirect()->route('login', status: 303)->with('status', $message);
            }

            return back(303)->with('error', 'La página estuvo inactiva mucho tiempo. Vuelve a intentarlo.');
        });

        $exceptions->renderable(function (\Illuminate\Validation\ValidationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $e->errors(),
                ], 422);
            }
        });
        $exceptions->renderable(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }
        });
        $exceptions->renderable(function (\Tymon\JWTAuth\Exceptions\JWTException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesión inválida.',
                ], 401);
            }
        });
        $exceptions->renderable(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Recurso no encontrado.',
                ], 404);
            }
        });
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Recurso no encontrado.',
                ], 404);
            }
        });
        $exceptions->renderable(function (\Illuminate\Auth\Access\AuthorizationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado.',
                ], 403);
            }
        });
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado.',
                ], 403);
            }
        });
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Error en la petición.',
                ], $e->getStatusCode());
            }
        });
        // Respuestas ya construidas (p. ej. el 429 de los formularios públicos): se devuelven tal cual.
        $exceptions->renderable(function (\Illuminate\Http\Exceptions\HttpResponseException $e, $request) {
            if ($request->is('api/*')) {
                return $e->getResponse();
            }
        });
        $exceptions->renderable(function (\Throwable $e, $request) {
            if ($request->is('api/*')) {
                report($e);

                return response()->json([
                    'success' => false,
                    'message' => 'Error interno del servidor',
                ], 500);
            }
        });
    })->create();
