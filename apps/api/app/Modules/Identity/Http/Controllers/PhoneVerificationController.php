<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\SendPhoneCode;
use App\Modules\Identity\Actions\VerifyPhoneCode;
use App\Modules\Identity\Http\Requests\RequestOtpRequest;
use App\Modules\Identity\Http\Requests\VerifyOtpRequest;
use Illuminate\Http\JsonResponse;

/** Confirm a mobile number before registering: ask for a code, then exchange it for a proof. */
final class PhoneVerificationController
{
    public function request(RequestOtpRequest $request, SendPhoneCode $send): JsonResponse
    {
        $send((string) $request->validated('phone'));

        return response()->json(['data' => ['status' => 'otp_sent']], 202);
    }

    public function verify(VerifyOtpRequest $request, VerifyPhoneCode $verify): JsonResponse
    {
        $token = $verify((string) $request->validated('phone'), (string) $request->validated('code'));

        return response()->json(['data' => ['phone_verification_token' => $token]]);
    }
}
