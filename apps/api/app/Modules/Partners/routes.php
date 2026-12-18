<?php

use App\Modules\Partners\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Modules\Partners\Http\Controllers\Admin\PartnerStatusController;
use App\Modules\Partners\Http\Controllers\Me\BusinessProfileController;
use App\Modules\Partners\Http\Controllers\Public\CategoryController;
use App\Modules\Partners\Http\Controllers\Public\PartnerController as PublicPartnerController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

// --- Public directory: anonymous, cacheable, active partners only ---------------
Route::get('public/categories', [CategoryController::class, 'index'])->middleware(RouteGroups::PUBLIC)->name('public.categories.index');

Route::prefix('public/partners')->middleware(RouteGroups::PUBLIC)->group(function (): void {
    Route::get('/', [PublicPartnerController::class, 'index'])->name('public.partners.index');
    Route::get('{slug}', [PublicPartnerController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('public.partners.show');
});

// --- Admin: partner management ---------------------------------------------------
Route::prefix('admin/partners')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('/', [AdminPartnerController::class, 'index'])->middleware('can:partners.view')->name('admin.partners.index');
    Route::post('/', [AdminPartnerController::class, 'store'])->middleware('can:partners.create')->name('admin.partners.store');
    Route::get('{partner}', [AdminPartnerController::class, 'show'])->middleware('can:partners.view')->name('admin.partners.show');
    Route::patch('{partner}', [AdminPartnerController::class, 'update'])->middleware('can:partners.update')->name('admin.partners.update');
    Route::put('{partner}/status', [PartnerStatusController::class, 'update'])->middleware('can:partners.update')->name('admin.partners.status');
    Route::delete('{partner}', [AdminPartnerController::class, 'destroy'])->middleware(['can:partners.delete', 'throttle:sensitive'])->name('admin.partners.destroy');
});

// --- Self-service: the signed-in user's own business profile (no id in the URL) --
Route::prefix('me/business')->middleware(RouteGroups::CUSTOMER)->group(function (): void {
    Route::get('/', [BusinessProfileController::class, 'show'])->name('customer.business.show');
    Route::post('/', [BusinessProfileController::class, 'store'])->middleware('throttle:sensitive')->name('customer.business.store');
    Route::patch('/', [BusinessProfileController::class, 'update'])->middleware('throttle:sensitive')->name('customer.business.update');
});
