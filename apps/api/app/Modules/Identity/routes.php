<?php

use App\Modules\Identity\Http\Controllers\Admin\CustomerController;
use App\Modules\Identity\Http\Controllers\Admin\CustomerSuspensionController;
use App\Modules\Identity\Http\Controllers\ChangePasswordController;
use App\Modules\Identity\Http\Controllers\ForgotPasswordController;
use App\Modules\Identity\Http\Controllers\LoginController;
use App\Modules\Identity\Http\Controllers\LogoutController;
use App\Modules\Identity\Http\Controllers\Me\EmailChangeController;
use App\Modules\Identity\Http\Controllers\Me\ProfilePhotoController;
use App\Modules\Identity\Http\Controllers\Mobile\TokenController;
use App\Modules\Identity\Http\Controllers\OtpController;
use App\Modules\Identity\Http\Controllers\PhoneVerificationController;
use App\Modules\Identity\Http\Controllers\ProfileController;
use App\Modules\Identity\Http\Controllers\RegisterController;
use App\Modules\Identity\Http\Controllers\ResendVerificationController;
use App\Modules\Identity\Http\Controllers\ResetPasswordController;
use App\Modules\Identity\Http\Controllers\VerifyEmailController;
use App\Shared\Http\Controllers\CsrfCookieController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

/*
 * Customer authentication and account, plus admin management of customers.
 * Served under /api/v1. See RouteGroups for what each middleware stack means.
 */

// --- Customer authentication (customer session, customer guard) -----------------
Route::prefix('auth')->group(function (): void {
    Route::middleware(RouteGroups::CUSTOMER_SESSION)->group(function (): void {
        Route::get('csrf', CsrfCookieController::class)->name('customer.csrf');
        Route::post('register', RegisterController::class)->middleware('throttle:auth-register')->name('customer.register');
        Route::post('login', LoginController::class)->middleware('throttle:auth-login')->name('customer.login');
        Route::post('otp/request', [OtpController::class, 'request'])->middleware('throttle:auth-otp-request')->name('customer.otp.request');
        Route::post('otp/verify', [OtpController::class, 'verify'])->middleware('throttle:auth-otp-verify')->name('customer.otp.verify');
        // Confirm a number before registering (the account does not exist yet).
        Route::post('phone/request', [PhoneVerificationController::class, 'request'])->middleware('throttle:auth-otp-request')->name('customer.phone.request');
        Route::post('phone/verify', [PhoneVerificationController::class, 'verify'])->middleware('throttle:auth-otp-verify')->name('customer.phone.verify');
        Route::post('forgot-password', ForgotPasswordController::class)->middleware('throttle:auth-password')->name('customer.password.forgot');
        Route::post('reset-password', ResetPasswordController::class)->middleware('throttle:auth-password')->name('customer.password.reset');

        Route::middleware('auth:customer')->group(function (): void {
            Route::post('logout', LogoutController::class)->name('customer.logout');
            Route::post('email/verification-notification', ResendVerificationController::class)
                ->middleware('throttle:auth-verification')->name('customer.verification.send');
        });
    });

    // Opened from an email: public, signed, no session or cookie involved.
    Route::get('email/verify/{user}/{hash}', VerifyEmailController::class)
        ->middleware(['throttle:api', 'throttle:auth-verification', 'signed'])
        ->name('customer.verification.verify');
});

// --- Customer mobile app: bearer-token sign-in (no session, no cookie, no registration) ----
Route::prefix('auth/tokens')->group(function (): void {
    Route::middleware(RouteGroups::TOKEN_AUTH)->group(function (): void {
        Route::post('/', [TokenController::class, 'store'])->middleware('throttle:auth-login')->name('customer.tokens.store');
        Route::post('otp/request', [OtpController::class, 'request'])->middleware('throttle:auth-otp-request')->name('customer.tokens.otp.request');
        Route::post('otp', [TokenController::class, 'otp'])->middleware('throttle:auth-otp-verify')->name('customer.tokens.otp');
        Route::post('forgot-password', ForgotPasswordController::class)->middleware('throttle:auth-password')->name('customer.tokens.password.forgot');
    });
    Route::delete('current', [TokenController::class, 'destroy'])->middleware(RouteGroups::CUSTOMER)->name('customer.tokens.destroy');
});

// --- The signed-in customer's own account (no ids in the URL) --------------------
Route::prefix('me')->middleware(RouteGroups::CUSTOMER)->group(function (): void {
    Route::get('/', [ProfileController::class, 'show'])->name('customer.me');
    Route::patch('/', [ProfileController::class, 'update'])->middleware('throttle:sensitive')->name('customer.me.update');
    Route::put('password', ChangePasswordController::class)->middleware('throttle:sensitive')->name('customer.password.change');

    // Profile photo: private, only ever the caller's own.
    Route::get('photo', [ProfilePhotoController::class, 'show'])->name('customer.photo.show');
    Route::post('photo', [ProfilePhotoController::class, 'store'])->middleware('throttle:sensitive')->name('customer.photo.store');
    Route::delete('photo', [ProfilePhotoController::class, 'destroy'])->middleware('throttle:sensitive')->name('customer.photo.destroy');

    // Email change: password re-entry now, mailbox proof (signed link below) to complete.
    Route::post('email', [EmailChangeController::class, 'request'])->middleware('throttle:sensitive')->name('customer.email-change.request');
});

// Opened from an email sent to the NEW address: public, signed, no session involved.
Route::get('auth/email/change/{user}/{hash}', [EmailChangeController::class, 'confirm'])
    ->middleware(['throttle:api', 'throttle:auth-verification', 'signed'])
    ->name('customer.email-change.confirm');

// --- Admin: customer management ---------------------------------------------------
Route::prefix('admin/customers')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('/', [CustomerController::class, 'index'])->middleware('can:customers.view')->name('admin.customers.index');
    Route::post('/', [CustomerController::class, 'store'])->middleware(['can:customers.create', 'throttle:sensitive'])->name('admin.customers.store');
    Route::get('{customer}', [CustomerController::class, 'show'])->middleware('can:customers.view')->name('admin.customers.show');
    Route::post('{customer}/suspension', [CustomerSuspensionController::class, 'store'])->middleware(['can:customers.suspend', 'throttle:sensitive'])->name('admin.customers.suspend');
    Route::delete('{customer}/suspension', [CustomerSuspensionController::class, 'destroy'])->middleware(['can:customers.suspend', 'throttle:sensitive'])->name('admin.customers.reinstate');
});
