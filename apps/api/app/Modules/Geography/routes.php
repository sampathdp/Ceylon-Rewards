<?php

use App\Modules\Geography\Http\Controllers\DistrictController;
use App\Shared\Http\RouteGroups;
use Illuminate\Support\Facades\Route;

Route::get('public/districts', [DistrictController::class, 'index'])->middleware(RouteGroups::PUBLIC)->name('public.districts.index');
