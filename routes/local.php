<?php

/*
| Local sign-in routes. routes/web.php requires this file only in the `local` and
| `testing` environments, so these routes never exist anywhere else (ADR-0014).
*/

use App\Http\Controllers\Auth\LocalSignInController;
use Illuminate\Support\Facades\Route;

Route::post('local/sign-in-as/{user}', [LocalSignInController::class, 'signInAs'])
    ->middleware('guest')
    ->name('local.sign-in-as');

Route::post('local/switch-to/{user}', [LocalSignInController::class, 'switchTo'])
    ->middleware('auth')
    ->name('local.switch-to');
