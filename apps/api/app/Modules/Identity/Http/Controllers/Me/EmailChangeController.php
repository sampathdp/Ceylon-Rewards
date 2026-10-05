<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Me;

use App\Modules\Identity\Actions\ChangeEmail;
use App\Modules\Identity\Http\Requests\ChangeEmailRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class EmailChangeController
{
    /** Always 202: whether the address is free is never revealed. */
    public function request(ChangeEmailRequest $request, ChangeEmail $change): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $change->request($user, (string) $request->validated('email'), (string) $request->validated('current_password'));

        return response()->json(['data' => ['status' => 'confirmation_sent']], 202);
    }

    /**
     * Target of the link sent to the new address. The route is `signed`; the user is
     * addressed by public id and the hash binds the link to the address being replaced.
     * The browser is sent to a fixed front-end page, never to a destination from the request.
     */
    public function confirm(Request $request, User $user, string $hash, ChangeEmail $change): RedirectResponse
    {
        abort_unless($user->isCustomer(), 403);

        $email = mb_strtolower((string) $request->query('email'));
        abort_if(Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:254']])->fails(), 403);

        $changed = $change->confirm($user, $hash, $email);

        return redirect()->away(rtrim((string) config('api.frontends.web'), '/').'/account/profile?email_change='.($changed ? 'done' : 'failed'));
    }
}
