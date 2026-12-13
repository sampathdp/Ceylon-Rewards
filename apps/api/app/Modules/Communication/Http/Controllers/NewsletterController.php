<?php

declare(strict_types=1);

namespace App\Modules\Communication\Http\Controllers;

use App\Modules\Communication\Http\Requests\SubscribeNewsletterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class NewsletterController
{
    public function __invoke(SubscribeNewsletterRequest $request): JsonResponse
    {
        $now = now();
        // Unique email plus insertOrIgnore makes repeated or concurrent subscriptions idempotent.
        DB::table('newsletter_subscriptions')->insertOrIgnore([
            'email' => (string) $request->validated('email'),
            'subscribed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return response()->json(['data' => ['accepted' => true]], 202);
    }
}
