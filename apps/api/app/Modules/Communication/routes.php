<?php

use App\Modules\Communication\Http\Controllers\ContactMessageController;
use App\Modules\Communication\Http\Controllers\InboxController;
use App\Modules\Communication\Http\Controllers\NewsletterController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

// Public contact / partner-enquiry form: anonymous, no session, strictly rate limited.
Route::post('public/contact', ContactMessageController::class)
    ->middleware([...RouteGroups::PUBLIC, 'throttle:contact'])
    ->name('public.contact.store');

Route::post('public/newsletter', NewsletterController::class)
    ->middleware([...RouteGroups::PUBLIC, 'throttle:newsletter'])
    ->name('public.newsletter.store');

// The signed-in customer's in-app notifications.
Route::prefix('me/notifications')->middleware(RouteGroups::CUSTOMER)->group(function (): void {
    Route::get('/', [InboxController::class, 'index'])->name('customer.notifications.index');
    Route::post('read-all', [InboxController::class, 'markAllRead'])->middleware('throttle:sensitive')->name('customer.notifications.read-all');
    Route::post('{notification}/read', [InboxController::class, 'markRead'])->middleware('throttle:sensitive')->name('customer.notifications.read');
});
