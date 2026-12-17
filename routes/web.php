<?php

use App\Http\Controllers\Auth\SignOutController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::inertia('login', 'auth/Login')->name('login');
    Route::inertia('signed-out', 'auth/SignedOut')->name('signed-out');
});

Route::post('logout', SignOutController::class)->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::patch('locale', [LocaleController::class, 'update'])->name('locale.update');

require __DIR__.'/settings.php';

if (app()->environment('local', 'testing')) {
    require __DIR__.'/local.php';
}
