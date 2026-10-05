<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\RequestLoginOtp;
use App\Modules\Identity\Actions\VerifyLoginOtp;
use App\Modules\Identity\Http\Requests\RequestOtpRequest;
use App\Modules\Identity\Http\Requests\VerifyOtpRequest;
use App\Modules\Identity\Http\Resources\CustomerResource;
use Illuminate\Http\JsonResponse;

/** Phone login: ask for a code, then exchange it for a session. Customers only. */
final class OtpController
{
    public function request(RequestOtpRequest $request, RequestLoginOtp $send): JsonResponse
    {
        $send((string) $request->validated('phone'));

        // Identical whether or not the number has an account.
        return response()->json(['data' => ['status' => 'otp_sent']], 202);
    }

    public function verify(VerifyOtpRequest $request, VerifyLoginOtp $login): CustomerResource
    {
        $user = $login(
            $request,
            (string) $request->validated('phone'),
            (string) $request->validated('code'),
            (bool) $request->validated('remember', false),
        );

        return new CustomerResource($user->load('customerProfile.district'));
    }
}
