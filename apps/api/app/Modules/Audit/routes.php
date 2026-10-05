<?php

use App\Modules\Audit\Http\Controllers\AuditLogController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/audit-logs')->middleware(RouteGroups::ADMIN)->group(function (): void {
    Route::get('/', [AuditLogController::class, 'index'])->middleware('can:audit-logs.view')->name('admin.audit-logs.index');
});
