<?php

declare(strict_types=1);

namespace App\Modules\Communication\Http\Controllers;

use App\Modules\Communication\Http\Requests\StoreContactMessageRequest;
use App\Modules\Communication\Models\ContactMessage;
use App\Shared\Security\IpHasher;
use Illuminate\Http\JsonResponse;

final class ContactMessageController
{
    public function __invoke(StoreContactMessageRequest $request): JsonResponse
    {
        // A filled honeypot is a bot: answer exactly like success, store nothing.
        if (filled($request->validated('website'))) {
            return response()->json(['data' => ['received' => true]], 202);
        }

        ContactMessage::create([
            ...$request->safe()->only(['kind', 'name', 'email', 'phone', 'subject', 'message']),
            'ip_hash' => IpHasher::ip($request->ip()),
        ]);

        return response()->json(['data' => ['received' => true]], 202);
    }
}
