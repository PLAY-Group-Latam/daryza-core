<?php

use App\Http\Web\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
  Route::patch('usuarios/{user}/activar', [UserController::class, 'activate'])->name('users.activate');
  Route::patch('usuarios/{user}/reiniciar-2fa', [UserController::class, 'resetMfa'])->name('users.reset-mfa');

  Route::resource('usuarios', UserController::class)
    ->names('users')
    ->parameters([
      'usuarios' => 'user',
    ]);
});
