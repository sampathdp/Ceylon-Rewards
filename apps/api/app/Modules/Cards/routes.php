<?php

use App\Modules\Cards\Http\Controllers\Admin\CardAssignmentController;
use App\Modules\Cards\Http\Controllers\Admin\CardBatchController;
use App\Modules\Cards\Http\Controllers\Admin\CardController;
use App\Modules\Cards\Http\Controllers\Admin\CardInviteController;
use App\Modules\Cards\Http\Controllers\Admin\CardStatusController;
use App\Modules\Cards\Http\Controllers\MyCardController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

// The signed-in customer's own digital card.
Route::prefix('me/card')->middleware(RouteGroups::CUSTOMER)->group(function (): void {
    Route::get('/', [MyCardController::class, 'show'])->name('customer.card.show');
    Route::post('qr', [MyCardController::class, 'qr'])->middleware('throttle:sensitive')->name('customer.card.qr');
});

// Admin: card management. Cards end by status change; only a batch of untouched stock can be deleted.
Route::prefix('admin')->middleware(RouteGroups::ADMIN)->group(function (): void {
    // Manufactured batches. Generating returns a one-time export ticket; the file is downloaded with it.
    Route::get('card-batches', [CardBatchController::class, 'index'])->middleware('can:cards.view')->name('admin.card-batches.index');
    Route::post('card-batches', [CardBatchController::class, 'store'])->middleware(['can:cards.batch', 'throttle:sensitive'])->name('admin.card-batches.store');
    Route::get('card-batches/{batch}', [CardBatchController::class, 'show'])->middleware('can:cards.view')->name('admin.card-batches.show');
    Route::delete('card-batches/{batch}', [CardBatchController::class, 'destroy'])->middleware(['can:cards.batch', 'throttle:sensitive'])->name('admin.card-batches.destroy');
    Route::post('card-batches/{batch}/export', [CardBatchController::class, 'export'])->middleware(['can:cards.export', 'throttle:sensitive'])->name('admin.card-batches.export');

    Route::get('cards/summary', [CardController::class, 'summary'])->middleware('can:cards.view')->name('admin.cards.summary');
    Route::get('cards/{card}/history', [CardController::class, 'history'])->middleware('can:cards.view')->name('admin.cards.history');
    Route::post('cards/{card}/assign', [CardAssignmentController::class, 'assign'])->middleware(['can:cards.assign', 'throttle:sensitive'])->name('admin.cards.assign');
    Route::post('cards/{card}/invite', [CardInviteController::class, 'store'])->middleware(['can:cards.assign', 'throttle:sensitive'])->name('admin.cards.invite');
    Route::post('cards/{card}/unassign', [CardAssignmentController::class, 'unassign'])->defaults('ability', 'assign')->middleware(['can:cards.assign', 'throttle:sensitive'])->name('admin.cards.unassign');
    Route::get('cards', [CardController::class, 'index'])->middleware('can:cards.view')->name('admin.cards.index');
    Route::get('cards/{card}', [CardController::class, 'show'])->middleware('can:cards.view')->name('admin.cards.show');
    Route::post('memberships/{membership}/cards', [CardController::class, 'issue'])->defaults('ability', 'issue')->middleware(['can:cards.replace', 'throttle:sensitive'])->name('admin.cards.issue');
    Route::post('cards/{card}/replacement', [CardController::class, 'replace'])->defaults('ability', 'replace')->middleware(['can:cards.replace', 'throttle:sensitive'])->name('admin.cards.replace');
    Route::post('cards/{card}/block', [CardStatusController::class, 'block'])->defaults('ability', 'block')->middleware(['can:cards.block', 'throttle:sensitive'])->name('admin.cards.block');
    Route::delete('cards/{card}/block', [CardStatusController::class, 'unblock'])->defaults('ability', 'block')->middleware(['can:cards.block', 'throttle:sensitive'])->name('admin.cards.unblock');
    Route::post('cards/{card}/lost', [CardStatusController::class, 'lost'])->defaults('ability', 'block')->middleware(['can:cards.block', 'throttle:sensitive'])->name('admin.cards.lost');
});
