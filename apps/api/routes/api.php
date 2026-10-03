<?php

use Illuminate\Support\Facades\Route;

/*
 * All routes here are served under /api/v1 (see bootstrap/app.php).
 * Each module owns its routes in app/Modules/<Module>/routes.php and is
 * registered below. Keep this file as a table of contents only.
 */
Route::middleware('throttle:api')->group(function (): void {
    require app_path('Modules/System/routes.php');
});
