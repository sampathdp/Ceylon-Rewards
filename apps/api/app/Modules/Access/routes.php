<?php

use App\Modules\Access\Http\Controllers\AdminMeController;
use App\Modules\Access\Http\Controllers\AdminMfaController;
use App\Modules\Access\Http\Controllers\AdminMfaResetController;
use App\Modules\Access\Http\Controllers\AdminUserController;
use App\Modules\Access\Http\Controllers\AdminUserPasswordController;
use App\Modules\Access\Http\Controllers\AdminUserRoleController;
use App\Modules\Access\Http\Controllers\RoleController;
use App\Modules\Identity\Http\Controllers\ChangePasswordController;
use App\Modules\Identity\Http\Controllers\LoginController;
use App\Modules\Identity\Http\Controllers\LogoutController;
use App\Shared\Http\Controllers\CsrfCookieController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

/*
 * Admin authentication and RBAC management. Everything is under /api/v1/admin, which
 * the SurfaceSession middleware maps to the admin cookie, session and guard.
 */
Route::prefix('admin')->group(function (): void {
    Route::prefix('auth')->middleware(RouteGroups::ADMIN_SESSION)->group(function (): void {
        Route::get('csrf', CsrfCookieController::class)->name('admin.csrf');
        Route::post('login', LoginController::class)->middleware('throttle:admin-login')->name('admin.login');

        Route::middleware(['auth:admin', 'admin.session'])->group(function (): void {
            Route::post('logout', LogoutController::class)->name('admin.logout');
            Route::get('mfa', [AdminMfaController::class, 'status'])->name('admin.mfa.status');
            Route::post('mfa/enroll', [AdminMfaController::class, 'enroll'])->middleware('throttle:admin-mfa')->name('admin.mfa.enroll');
            Route::post('mfa/confirm', [AdminMfaController::class, 'confirm'])->middleware('throttle:admin-mfa')->name('admin.mfa.confirm');
            Route::post('mfa/verify', [AdminMfaController::class, 'verify'])->middleware('throttle:admin-mfa')->name('admin.mfa.verify');
            Route::post('mfa/recover', [AdminMfaController::class, 'recover'])->middleware('throttle:admin-mfa')->name('admin.mfa.recover');
            Route::middleware('admin.mfa')->group(function (): void {
                Route::get('me', AdminMeController::class)->name('admin.me');
                Route::put('password', ChangePasswordController::class)->middleware('throttle:sensitive')->name('admin.password.change');
            });
        });
    });

    Route::middleware(RouteGroups::ADMIN)->group(function (): void {
        Route::get('users', [AdminUserController::class, 'index'])->middleware('can:users.view')->name('admin.users.index');
        Route::post('users', [AdminUserController::class, 'store'])->middleware(['can:users.manage', 'throttle:sensitive'])->name('admin.users.store');
        Route::put('users/{adminUser}/roles', [AdminUserRoleController::class, 'update'])->middleware(['can:users.manage', 'throttle:sensitive'])->name('admin.users.roles');
        Route::put('users/{adminUser}/password', [AdminUserPasswordController::class, 'update'])->middleware(['can:users.manage', 'throttle:sensitive'])->name('admin.users.password');
        Route::delete('users/{adminUser}/mfa', AdminMfaResetController::class)->middleware(['can:users.manage', 'throttle:sensitive'])->name('admin.users.mfa.reset');
        Route::get('roles', [RoleController::class, 'index'])->middleware('can:users.view')->name('admin.roles.index');
    });
});
