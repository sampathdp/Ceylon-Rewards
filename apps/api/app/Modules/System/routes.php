<?php

use App\Modules\System\Http\Controllers\AdminDashboardController;
use App\Modules\System\Http\Controllers\HealthController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class)->middleware(RouteGroups::PUBLIC)->name('system.health');

Route::get('admin/dashboard', AdminDashboardController::class)->middleware([...RouteGroups::ADMIN, 'can:dashboard.view'])->name('admin.dashboard');
