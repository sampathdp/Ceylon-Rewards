<?php

use App\Modules\Corporate\Http\Controllers\AdminApplicationController;
use App\Modules\Corporate\Http\Controllers\ApplicationDocumentController;
use App\Modules\Corporate\Http\Controllers\EligibilityController;
use App\Modules\Corporate\Http\Controllers\MyApplicationController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

/*
 * Membership applications and eligibility evidence. Each application belongs to an organization;
 * admin endpoints check the ability (`can:`) and the organization scope (OrganizationAccess).
 * Organization management lives in app/Modules/Organizations.
 */

Route::prefix('me/applications')->middleware(RouteGroups::CUSTOMER)->group(function (): void {
    Route::get('/', [MyApplicationController::class, 'index'])->name('customer.applications.index');
    Route::post('/', [MyApplicationController::class, 'store'])->middleware('throttle:sensitive')->name('customer.applications.store');
    Route::get('{application}', [MyApplicationController::class, 'show'])->name('customer.applications.show');
    Route::put('{application}', [MyApplicationController::class, 'resubmit'])->middleware('throttle:sensitive')->name('customer.applications.resubmit');
    Route::post('{application}/documents', [ApplicationDocumentController::class, 'upload'])->middleware('throttle:sensitive')->name('customer.applications.documents.upload');
    Route::get('{application}/documents/{document}', [ApplicationDocumentController::class, 'download'])->name('customer.applications.documents.download');
});

Route::prefix('admin')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('applications', [AdminApplicationController::class, 'index'])->middleware('can:applications.view')->name('admin.applications.index');
    Route::get('applications/{application}', [AdminApplicationController::class, 'show'])->middleware('can:applications.view')->name('admin.applications.show');
    Route::post('applications/{application}/review', [AdminApplicationController::class, 'review'])->middleware(['can:applications.review', 'throttle:sensitive'])->name('admin.applications.review');
    Route::get('applications/{application}/documents/{document}', [ApplicationDocumentController::class, 'download'])->middleware('can:applications.view')->name('admin.applications.documents.download');
    Route::post('applications/{application}/documents/{document}/review', [ApplicationDocumentController::class, 'review'])->middleware(['can:eligibility.verify', 'throttle:sensitive'])->name('admin.applications.documents.review');
    Route::post('applications/{application}/employee-verification', [EligibilityController::class, 'employee'])->middleware(['can:eligibility.verify', 'throttle:sensitive'])->name('admin.applications.employee-verification');
    Route::post('applications/{application}/employee-termination', [EligibilityController::class, 'terminate'])->middleware(['can:applications.review', 'throttle:sensitive'])->name('admin.applications.employee-termination');
    Route::post('applications/{application}/vehicle-change-review', [EligibilityController::class, 'vehicleChange'])->middleware(['can:applications.review', 'throttle:sensitive'])->name('admin.applications.vehicle-change-review');
    Route::post('applications/{application}/vehicle-verification', [EligibilityController::class, 'vehicle'])->middleware(['can:eligibility.verify', 'throttle:sensitive'])->name('admin.applications.vehicle-verification');
});
