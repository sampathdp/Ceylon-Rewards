<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Mobile;

use App\Modules\Identity\Actions\AttemptLogin;
use App\Modules\Identity\Actions\VerifyLoginOtp;
use App\Modules\Identity\Auth\CustomerTokens;
use App\Modules\Identity\Http\Requests\TokenLoginRequest;
use App\Modules\Identity\Http\Requests\TokenOtpLoginRequest;
use App\Modules\Identity\Http\Resources\CustomerResource;
use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Customer mobile-app sign-in: exchanges the same credentials the website accepts (email +
 * password, or phone + SMS code) for a bearer token. Existing customers only: there is no
 * registration here, and admins can never get a token (the customer provider refuses them).
 */
final class TokenController
{
    public function __construct(private readonly CustomerTokens $tokens) {}

    public function store(TokenLoginRequest $request, AttemptLogin $login): JsonResponse
    {
        $user = $login->customerWithoutSession((string) $request->validated('email'), (string) $request->validated('password'));

        return $this->issued($request, $user, (string) $request->validated('device_name'));
    }

    public function otp(TokenOtpLoginRequest $request, VerifyLoginOtp $login): JsonResponse
    {
        $user = $login->verify((string) $request->validated('phone'), (string) $request->validated('code'));

        return $this->issued($request, $user, (string) $request->validated('device_name'));
    }

    /** Signs this device out. Other devices stay signed in. */
    public function destroy(Request $request, AuthEventRecorder $events): Response
    {
        $token = CustomerTokens::current($request);
        abort_if($token === null, 404); // only a bearer-authenticated request has a token to end

        $token->delete();
        /** @var User $user */
        $user = $request->user();
        $events->record(AuthenticationEventType::Logout, $user);

        return response()->noContent();
    }

    private function issued(Request $request, User $user, string $device): JsonResponse
    {
        $issued = $this->tokens->issue($user, $device);

        return response()->json(['data' => [
            'token_type' => 'Bearer',
            'access_token' => $issued['token'],
            'expires_at' => $issued['expires_at']->toIso8601ZuluString(),
            'idle_timeout_days' => (int) config('security.mobile_tokens.idle_days'),
            'customer' => (new CustomerResource($user->load('customerProfile.district')))->resolve($request),
        ]], 201);
    }
}
