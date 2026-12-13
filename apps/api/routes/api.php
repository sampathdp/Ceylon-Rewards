<?php

/*
 * All routes here are served under /api/v1 (see bootstrap/app.php).
 * Each module owns its routes in app/Modules/<Module>/routes.php and is
 * registered below. Keep this file as a table of contents only.
 *
 * Middleware is chosen per route with App\Shared\Http\RouteGroups so the
 * session, guard and rate limits that apply are visible where the route is defined.
 */
require app_path('Modules/System/routes.php');
require app_path('Modules/Identity/routes.php');
require app_path('Modules/Access/routes.php');
require app_path('Modules/Audit/routes.php');
require app_path('Modules/Communication/routes.php');
require app_path('Modules/Partners/routes.php');
require app_path('Modules/Offers/routes.php');
require app_path('Modules/Membership/routes.php');
require app_path('Modules/Organizations/routes.php');
require app_path('Modules/Corporate/routes.php');
require app_path('Modules/Verification/routes.php');
require app_path('Modules/Geography/routes.php');
require app_path('Modules/Cards/routes.php');
