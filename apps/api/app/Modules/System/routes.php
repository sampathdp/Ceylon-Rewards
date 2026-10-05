<?php

use App\Modules\System\Http\Controllers\HealthController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

Route::get('health', HealthController::class)->middleware(RouteGroups::PUBLIC)->name('system.health');
