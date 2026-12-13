<?php

use App\Modules\Membership\Http\Controllers\Admin\MembershipActivationController;
use App\Modules\Membership\Http\Controllers\Admin\MembershipController;
use App\Modules\Membership\Http\Controllers\Admin\MembershipRenewalController;
use App\Modules\Membership\Http\Controllers\Admin\MembershipSuspensionController;
use App\Modules\Membership\Http\Controllers\Me\MyMembershipController;
use App\Modules\Membership\Http\Controllers\Public\MembershipPlanController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

Route::get('public/membership-plans', [MembershipPlanController::class, 'index'])->middleware(RouteGroups::PUBLIC)->name('public.membership-plans.index');

// The signed-in customer's own membership.
Route::get('me/membership', [MyMembershipController::class, 'show'])->middleware(RouteGroups::CUSTOMER)->name('customer.membership.show');
Route::get('me/memberships', [MyMembershipController::class, 'index'])->middleware(RouteGroups::CUSTOMER)->name('customer.memberships.index');

Route::prefix('admin/memberships')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('/', [MembershipController::class, 'index'])->middleware('can:memberships.view')->name('admin.memberships.index');
    Route::post('/', [MembershipController::class, 'store'])->middleware(['can:memberships.create', 'throttle:sensitive'])->name('admin.memberships.store');
    Route::get('{membership}', [MembershipController::class, 'show'])->middleware('can:memberships.view')->name('admin.memberships.show');
    Route::post('{membership}/activation', [MembershipActivationController::class, 'store'])->middleware(['can:memberships.create', 'throttle:sensitive'])->name('admin.memberships.activate');
    Route::post('{membership}/renewals', [MembershipRenewalController::class, 'store'])->middleware(['can:memberships.renew', 'throttle:sensitive'])->name('admin.memberships.renew');
    Route::post('{membership}/suspension', [MembershipSuspensionController::class, 'store'])->middleware(['can:memberships.suspend', 'throttle:sensitive'])->name('admin.memberships.suspend');
    Route::delete('{membership}/suspension', [MembershipSuspensionController::class, 'destroy'])->middleware(['can:memberships.suspend', 'throttle:sensitive'])->name('admin.memberships.reinstate');
});
