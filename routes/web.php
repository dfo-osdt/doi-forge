<?php

use App\Http\Controllers\Auth\EntraSignInController;
use App\Http\Controllers\Auth\SignOutController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::inertia('login', 'auth/Login')->name('login');
    Route::inertia('signed-out', 'auth/SignedOut')->name('signed-out');
});

Route::middleware('throttle:sign-in')->prefix('auth/entra')->name('entra.')->group(function () {
    Route::get('redirect', [EntraSignInController::class, 'redirect'])->middleware('guest')->name('redirect');
    Route::get('callback', [EntraSignInController::class, 'callback'])->name('callback');
});

Route::post('logout', SignOutController::class)->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::patch('locale', [LocaleController::class, 'update'])->name('locale.update');

require __DIR__.'/settings.php';
require __DIR__.'/administration.php';

if (app()->environment('local', 'testing')) {
    require __DIR__.'/local.php';
}
