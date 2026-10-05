<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\LogoutUser;
use App\Shared\Http\Middleware\SurfaceSession;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class LogoutController
{
    public function __invoke(Request $request, LogoutUser $logout): Response
    {
        $logout($request, SurfaceSession::for($request));

        return response()->noContent();
    }
}
