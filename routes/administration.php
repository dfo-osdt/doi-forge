<?php

/*
| The Administration section, gated to Administrators. Administrator gives no
| approving rights: those come only from the Approver Role.
*/

use App\Http\Controllers\Administration\AccountReviewExportController;
use App\Http\Controllers\Administration\AdministratorController;
use App\Http\Controllers\Administration\DeactivationController;
use App\Http\Controllers\Administration\DirectoryPersonController;
use App\Http\Controllers\Administration\RepositoryController;
use App\Http\Controllers\Administration\RepositoryNameController;
use App\Http\Controllers\Administration\RepositoryPasswordController;
use App\Http\Controllers\Administration\RepositoryRolesController;
use App\Http\Controllers\Administration\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:administer'])->prefix('administration')->group(function () {
    Route::get('/', fn () => to_route('administration.users.index'))->name('administration');

    Route::name('administration.')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/export', AccountReviewExportController::class)->name('users.export');

        Route::get('directory/people', [DirectoryPersonController::class, 'index'])->name('directory.people.index');
        Route::post('directory/people', [DirectoryPersonController::class, 'store'])->name('directory.people.store');

        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');

        Route::post('users/{user}/administrator', [AdministratorController::class, 'store'])->name('users.administrator.store');
        Route::delete('users/{user}/administrator', [AdministratorController::class, 'destroy'])->name('users.administrator.destroy');

        Route::post('users/{user}/deactivation', [DeactivationController::class, 'store'])->name('users.deactivation.store');
        Route::delete('users/{user}/deactivation', [DeactivationController::class, 'destroy'])->name('users.deactivation.destroy');

        Route::put('users/{user}/roles', [RepositoryRolesController::class, 'update'])->name('users.roles.update');

        Route::get('repositories', [RepositoryController::class, 'index'])->name('repositories.index');
        Route::get('repositories/create', [RepositoryController::class, 'create'])->name('repositories.create');
        Route::post('repositories', [RepositoryController::class, 'store'])->name('repositories.store');
        Route::get('repositories/{repository:datacite_repository_id}', [RepositoryController::class, 'show'])->name('repositories.show');
        Route::get('repositories/{repository:datacite_repository_id}/edit', [RepositoryController::class, 'edit'])->name('repositories.edit');
        Route::put('repositories/{repository:datacite_repository_id}/names', [RepositoryNameController::class, 'update'])->name('repositories.names.update');
        Route::put('repositories/{repository:datacite_repository_id}/password', [RepositoryPasswordController::class, 'update'])->name('repositories.password.update');
    });
});
