<?php

use App\Modules\Cards\Http\Controllers\Admin\CardController;
use App\Modules\Cards\Http\Controllers\Admin\CardStatusController;
use App\Modules\Cards\Http\Controllers\MyCardController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

// The signed-in customer's own digital card.
Route::prefix('me/card')->middleware(RouteGroups::CUSTOMER)->group(function (): void {
    Route::get('/', [MyCardController::class, 'show'])->name('customer.card.show');
    Route::post('qr', [MyCardController::class, 'qr'])->middleware('throttle:sensitive')->name('customer.card.qr');
});

// Admin: card management. Cards are never deleted; they end by status change.
Route::prefix('admin')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('cards', [CardController::class, 'index'])->middleware('can:cards.view')->name('admin.cards.index');
    Route::get('cards/{card}', [CardController::class, 'show'])->middleware('can:cards.view')->name('admin.cards.show');
    Route::post('memberships/{membership}/cards', [CardController::class, 'issue'])->defaults('ability', 'issue')->middleware(['can:cards.replace', 'throttle:sensitive'])->name('admin.cards.issue');
    Route::post('cards/{card}/replacement', [CardController::class, 'replace'])->defaults('ability', 'replace')->middleware(['can:cards.replace', 'throttle:sensitive'])->name('admin.cards.replace');
    Route::post('cards/{card}/block', [CardStatusController::class, 'block'])->defaults('ability', 'block')->middleware(['can:cards.block', 'throttle:sensitive'])->name('admin.cards.block');
    Route::delete('cards/{card}/block', [CardStatusController::class, 'unblock'])->defaults('ability', 'block')->middleware(['can:cards.block', 'throttle:sensitive'])->name('admin.cards.unblock');
    Route::post('cards/{card}/lost', [CardStatusController::class, 'lost'])->defaults('ability', 'block')->middleware(['can:cards.block', 'throttle:sensitive'])->name('admin.cards.lost');
});
