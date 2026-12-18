<?php

use App\Modules\Verification\Http\Controllers\VerificationLogController;
use App\Modules\Verification\Http\Controllers\VerifyController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/verification-logs')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('/', [VerificationLogController::class, 'index'])->middleware('can:verification-logs.view')->name('admin.verification-logs.index');
});

// Public card verification: what a QR code or NFC tag resolves to (via the website page).
Route::middleware(RouteGroups::VERIFY)->group(function (): void {
    Route::post('verify', [VerifyController::class, 'store'])->name('verify.store');
    Route::get('verify/photo/{media}', [VerifyController::class, 'photo'])->middleware('signed')->name('verify.photo');
});

// The fuller membership profile behind a scan: signed-in users only (a partner checking a member).
Route::middleware([...RouteGroups::CUSTOMER, 'throttle:card-verify'])->group(function (): void {
    Route::post('verify/profile', [VerifyController::class, 'profile'])->name('verify.profile');
});
