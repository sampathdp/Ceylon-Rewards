<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\RegisterCustomer;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use Illuminate\Http\JsonResponse;

final class RegisterController
{
    public function __invoke(RegisterRequest $request, RegisterCustomer $register): JsonResponse
    {
        /** @var array{first_name: string, last_name: string, email: string, phone: string, password: string, marketing_opt_in?: bool, district?: string|null, organization?: string, programme?: string, invite?: string} $data */
        $data = $request->safe()->only(['first_name', 'last_name', 'email', 'phone', 'password', 'marketing_opt_in', 'district', 'organization', 'programme', 'invite']);

        $register($data, $request->file('photo'));

        // Identical response whether the email was new or already registered.
        return response()->json(['data' => ['status' => 'verification_sent']], 202);
    }
}
