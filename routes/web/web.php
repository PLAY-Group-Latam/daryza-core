<?php

use Illuminate\Support\Facades\Route;
use App\Http\Web\Controllers\Dashboard\DashBoardController;
use App\Http\Web\Controllers\Feeds\MetaFeedController;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function (Request $request) {
    if ($request->user()) {
        return to_route('dashboard');
    }

    return Inertia::render('auth/login', [
        'canResetPassword' => Features::enabled(Features::resetPasswords()),
        'status' => $request->session()->get('status'),
        'turnstileSiteKey' => \App\Support\Security\Turnstile::siteKey(),
    ]);
})->name('home');

Route::get('/meta-feed.xml', MetaFeedController::class)->name('index');

/*
| REQ-02 IAM-01: todas las rutas del admin exigen sesión, usuario activo, MFA superado
| y el Gate único "admin.access". Las únicas rutas públicas son las de autenticación de
| Fortify (login, desafío MFA, olvidé/restablecer contraseña), "/", /up, el feed de Meta y
| el portal público de empleos (ver jobs_portal.php).
*/
Route::middleware(['auth', 'active', 'mfa', 'can:admin.access'])->group(function () {
    Route::middleware('verified')->group(function () {
        Route::get('dashboard', [DashBoardController::class, 'index'])->name('dashboard');
    });

    require __DIR__ . '/settings.php';
    require __DIR__ . '/users.php';
    require __DIR__ . '/customers.php';
    require __DIR__ . '/delivery.php';
    require __DIR__ . '/scripts.php';
    require __DIR__ . '/destination_emails.php';
    require __DIR__ . '/products.php';
    require __DIR__ . '/blogs.php';
    require __DIR__ . '/leads.php';
    require __DIR__ . '/content.php';
    require __DIR__ . '/landings.php';
    require __DIR__ . '/paymentmethods.php';
    require __DIR__ . '/whatsapp.php';
    require __DIR__ . '/seo.php';
    require __DIR__ . '/orders.php';
    require __DIR__ . '/distributors.php';
    require __DIR__ . '/coupon.php';
    require __DIR__ . '/intention.php';
});

// Mezcla rutas del admin (protegidas dentro del archivo) y el portal público de empleos.
require __DIR__ . '/jobs_portal.php';
