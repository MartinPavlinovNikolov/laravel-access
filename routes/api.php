<?php

use Illuminate\Support\Facades\Route;
use LaravelAccess\Http\Controllers\ActionController;
use LaravelAccess\Http\Controllers\PermissionController;
use LaravelAccess\Http\Controllers\RoleController;
use LaravelAccess\Http\Controllers\UserRoleController;

Route::prefix(config('access.api.prefix', 'api/access'))
    ->middleware(array_merge(config('access.api.middleware', ['api', 'auth']), ['access.manage']))
    ->group(function () {
        Route::get('permissions', [PermissionController::class, 'index'])->name('access.permissions.index');
        Route::post('permissions', [PermissionController::class, 'store'])->name('access.permissions.store');
        Route::get('permissions/{permission}', [PermissionController::class, 'show'])->name('access.permissions.show');
        Route::put('permissions/{permission}', [PermissionController::class, 'update'])->name('access.permissions.update');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('access.permissions.destroy');
        Route::put('permissions/{permission}/actions', [PermissionController::class, 'syncActions'])->name('access.permissions.actions');

        Route::get('actions', [ActionController::class, 'index'])->name('access.actions.index');
        Route::post('actions', [ActionController::class, 'store'])->name('access.actions.store');
        Route::get('actions/{action}', [ActionController::class, 'show'])->name('access.actions.show');
        Route::put('actions/{action}', [ActionController::class, 'update'])->name('access.actions.update');
        Route::delete('actions/{action}', [ActionController::class, 'destroy'])->name('access.actions.destroy');

        Route::get('roles', [RoleController::class, 'index'])->name('access.roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('access.roles.store');
        Route::get('roles/{role}', [RoleController::class, 'show'])->name('access.roles.show');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('access.roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('access.roles.destroy');
        Route::put('roles/{role}/grants', [RoleController::class, 'syncGrants'])->name('access.roles.grants');

        Route::get('users/{user}/roles', [UserRoleController::class, 'show'])->name('access.users.roles.show');
        Route::put('users/{user}/roles', [UserRoleController::class, 'update'])->name('access.users.roles.update');
    });
