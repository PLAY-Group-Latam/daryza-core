<?php

use App\Http\Web\Controllers\Settings\PasswordController;
use App\Http\Web\Controllers\Settings\ProfileController;
use App\Http\Web\Controllers\Settings\TwoFactorAppChangeController;
use App\Http\Web\Controllers\Settings\TwoFactorAuthenticationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('user-password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/appearance');
    })->name('appearance.edit');

    Route::get('settings/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    // REQ-02 IAM-03: cambiar la app autenticadora (verificando antes el MFA actual).
    Route::middleware('password.confirm')->group(function () {
        Route::post('settings/two-factor/change', [TwoFactorAppChangeController::class, 'start'])
            ->name('two-factor.change.start');
        Route::get('settings/two-factor/change/setup', [TwoFactorAppChangeController::class, 'setup'])
            ->name('two-factor.change.setup');
        Route::post('settings/two-factor/change/confirm', [TwoFactorAppChangeController::class, 'confirm'])
            ->name('two-factor.change.confirm');
    });
});
