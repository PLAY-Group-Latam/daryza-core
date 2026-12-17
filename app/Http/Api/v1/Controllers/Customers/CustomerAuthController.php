<?php

namespace App\Http\Api\v1\Controllers\Customers;

use App\Http\Api\v1\Controllers\Controller;
use App\Http\Api\v1\Requests\Customers\ForgotPasswordRequest;
use App\Http\Api\v1\Requests\Customers\LoginCustomerRequest;
use App\Http\Api\v1\Requests\Customers\RegisterCustomerRequest;
use App\Http\Api\v1\Requests\Customers\ResetPasswordRequest;
use App\Http\Api\v1\Services\CustomerService;
use App\Http\Api\v1\Services\Notifications\NotificationService;
use App\Jobs\SendEmailJob;
use App\Mail\Login\SuccessLogin;
use App\Mail\Login\SuccessSignUp;
use App\Mail\ResetPassword\RecoveryPassword;
use App\Mail\ResetPassword\SuccessReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;


class CustomerAuthController extends Controller
{

  public function __construct(
    protected CustomerService $customerService,
    protected NotificationService $notificationService
  ) {}

  public function register(RegisterCustomerRequest $request)
  {
    $customer = $this->customerService->create($request->validated());

    $token = JWTAuth::fromUser($customer);

    $this->dispatchSuccessSignUpEmail($customer);

    return $this->successWithCookie(
      'Cliente registrado correctamente',
      ['user' => $customer],
      $token
    );
  }

  public function login(LoginCustomerRequest $request)
  {
    $credentials = $request->only('email', 'password');

    /** @var \Tymon\JWTAuth\JWTGuard $auth */
    $auth = auth('api');

    if (!$token = $auth->attempt($credentials)) {
      return $this->error('Credenciales incorrectas.', null, 401);
    }

    $customer = auth('api')->user();

    $this->syncVisitorNotifications($customer->id, $request);
    $this->dispatchSuccessLoginEmail($customer);

    return $this->successWithCookie(
      'Login exitoso',
      ['user' => $customer],
      $token
    );
  }

  public function loginWithGoogle(Request $request)
  {
    $request->validate([
      'access_token' => 'required|string',
    ]);

    $accessToken = $request->input('access_token');

    // Validamos que el token sea de Google y emitido para esta aplicación.
    $tokenInfo = Http::get(
      'https://oauth2.googleapis.com/tokeninfo',
      ['access_token' => $accessToken]
    );

    if (!$tokenInfo->ok()) {
      return $this->error('Token de Google inválido', null, 401);
    }

    if (($tokenInfo->json('aud') ?? null) !== config('services.google.client_id')) {
      return $this->error('Token no válido para esta aplicación', null, 401);
    }

    // Perfil del usuario (nombre, foto y email verificado).
    $profile = Http::withToken($accessToken)
      ->get('https://www.googleapis.com/oauth2/v3/userinfo');

    if (!$profile->ok()) {
      return $this->error('No se pudo obtener el perfil de Google.', null, 401);
    }

    $googleUser = $profile->json();

    if (!filter_var($googleUser['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
      return $this->error('El correo de Google no está verificado.', null, 401);
    }

    $nameParts = explode(' ', $googleUser['name'] ?? '', 2);

    $customer = $this->customerService->findOrCreateFromGoogle([
      'email'          => $googleUser['email'],
      'full_name'      => $nameParts[0] ?? $googleUser['email'],
      'full_last_name' => $nameParts[1] ?? '',
      'google_id'      => $googleUser['sub'],
      'photo'          => $googleUser['picture'] ?? null,
    ]);

    $token = JWTAuth::fromUser($customer);
    $this->syncVisitorNotifications($customer->id, $request);

    // Si la cuenta se acaba de crear con Google es su primer ingreso: correo de
    // bienvenida, no el de "bienvenido de vuelta".
    if ($customer->wasRecentlyCreated) {
      $this->dispatchSuccessSignUpEmail($customer);
    } else {
      $this->dispatchSuccessLoginEmail($customer);
    }

    return $this->successWithCookie(
      'Login con Google exitoso',
      ['user' => $customer],
      $token
    );
  }
 
public function refresh()
{
    try {
        $oldToken = JWTAuth::getToken();

        if (!$oldToken) {
            logger()->warning('[refresh] sin token', ['has_cookie' => request()->hasCookie(config('jwt.access_cookie_name'))]);

            return $this->error('Token no encontrado', null, 401)
                ->withCookie($this->forgetJwtCookie());
        }

        $newToken = JWTAuth::setToken($oldToken)->refresh();

        $payload = JWTAuth::setToken($newToken)->getPayload();
        $user = auth('api')->getProvider()->retrieveById($payload->get('sub'));

        if (!$user) {
            try {
                JWTAuth::setToken($newToken)->invalidate();
            } catch (\Throwable $e) {
                // noop
            }

            logger()->warning('[refresh] usuario no existe', ['sub' => $payload->get('sub')]);

            return $this->error('Sesión inválida, inicia sesión nuevamente', null, 401)
                ->withCookie($this->forgetJwtCookie());
        }

        return $this->successWithCookie(
            'Token renovado correctamente',
            [],
            $newToken
        );
    } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
        logger()->warning('[refresh] expirado', ['msg' => $e->getMessage()]);

        return $this->error('Sesión expirada, inicia sesión nuevamente', null, 401)
            ->withCookie($this->forgetJwtCookie());
    } catch (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
        logger()->warning('[refresh] inválido', ['class' => get_class($e), 'msg' => $e->getMessage()]);

        return $this->error('Token inválido', null, 401)
            ->withCookie($this->forgetJwtCookie());
    } catch (JWTException $e) {
        logger()->warning('[refresh] jwt exception', ['msg' => $e->getMessage()]);

        return $this->error('No se pudo renovar el token', null, 401)
            ->withCookie($this->forgetJwtCookie());
    }
}


  // Funciones de Recuperar contraseña
  public function forgotPassword(ForgotPasswordRequest $request)
  {
    Password::broker('customers')->sendResetLink(
      $request->only('email'),
      function ($customer, $token) {
        $url = config('app.frontend_url')
          . '/recuperar-contrasena?token=' . $token
          . '&email=' . urlencode($customer->email);

        SendEmailJob::dispatch(
          new RecoveryPassword($customer->email, $url),
          $customer->email
        );
      }
    );


    return $this->success('Si este correo está registrado, recibirás un enlace en breve.');
  }

  public function resetPassword(ResetPasswordRequest $request)
  {
    $status = Password::broker('customers')->reset(
      $request->only('email', 'password', 'password_confirmation', 'token'),
      function ($customer, $password) {
        $customer->forceFill([
          'password' => bcrypt($password),
        ])->save();

        SendEmailJob::dispatch(
          new SuccessReset($customer->full_name ?? 'Usuario'),
          $customer->email
        );
      }
    );

    if ($status !== Password::PASSWORD_RESET) {
      return $this->error('Token inválido o expirado.', null, 400);
    }

    return $this->success('Contraseña actualizada correctamente.');
  }



  public function logout()
  {
    try {
      if ($token = JWTAuth::getToken()) {
        JWTAuth::invalidate($token);
      }
    } catch (JWTException $e) {
      // no hacemos nada, logout debe continuar
    }

    return $this->success('Cerró sesión exitosamente')
      ->withCookie($this->forgetJwtCookie());
  }



  public function me()
  {
    $user = auth('api')->user();

    if (!$user) {
      return $this->error(
        'Usuario no autenticado',
        null,
        401
      );
    }

    $user->load('billingProfile');

    return $this->success(
      'Usuario autenticado correctamente',
      ['user' => $user]
    );
  }

  private function dispatchSuccessSignUpEmail($customer): void
  {
    if (!$customer || empty($customer->email)) {
      return;
    }

    SendEmailJob::dispatch(
      new SuccessSignUp($customer->full_name ?? 'Usuario'),
      $customer->email
    );
  }

  private function dispatchSuccessLoginEmail($customer): void
  {
    if (!$customer || empty($customer->email)) {
      return;
    }

    SendEmailJob::dispatch(
      new SuccessLogin($customer->full_name ?? 'Usuario'),
      $customer->email
    );
  }

  private function syncVisitorNotifications(string $customerId, Request $request): void
  {
    $visitorId = $request->header('X-Device-ID');

    if (!$visitorId) {
      return;
    }

    try {
      $this->notificationService->syncVisitorToCustomer($customerId, $visitorId);
    } catch (\Throwable $e) {
      // La sincronización no debe bloquear el login.
      report($e);
    }
  }
}
