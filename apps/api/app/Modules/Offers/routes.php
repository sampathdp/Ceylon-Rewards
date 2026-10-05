<?php

use App\Modules\Offers\Http\Controllers\Admin\OfferController;
use App\Modules\Offers\Http\Controllers\Public\OfferController as PublicOfferController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/offers')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('/', [OfferController::class, 'index'])->middleware('can:offers.view')->name('admin.offers.index');
    Route::post('/', [OfferController::class, 'store'])->middleware('can:offers.create')->name('admin.offers.store');
    Route::get('{offer}', [OfferController::class, 'show'])->middleware('can:offers.view')->name('admin.offers.show');
    Route::patch('{offer}', [OfferController::class, 'update'])->middleware('can:offers.update')->name('admin.offers.update');
    Route::put('{offer}/status', [OfferController::class, 'updateStatus'])->middleware('can:offers.update')->name('admin.offers.status');
    Route::delete('{offer}', [OfferController::class, 'destroy'])->middleware(['can:offers.delete', 'throttle:sensitive'])->name('admin.offers.destroy');
});

// --- Public: offers running right now --------------------------------------------
Route::get('public/offers', [PublicOfferController::class, 'index'])->middleware(RouteGroups::PUBLIC)->name('public.offers.index');
