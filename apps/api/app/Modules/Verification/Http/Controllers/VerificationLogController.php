<?php

declare(strict_types=1);

namespace App\Modules\Verification\Http\Controllers;

use App\Modules\Verification\Http\Requests\ListVerificationLogsRequest;
use App\Modules\Verification\Http\Resources\VerificationLogResource;
use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

final class VerificationLogController
{
    /** High-volume table: cursor pagination, newest first, filters on indexed columns only. */
    public function index(ListVerificationLogsRequest $request): AnonymousResourceCollection
    {
        $query = VerificationLog::query()
            ->with([
                'card:id,public_id,card_number',
                // Partners and outlets are soft-deleted but their history must stay readable.
                'partner' => static fn ($q) => $q->withTrashed()->select('id', 'public_id', 'business_name'),
                'location' => static fn ($q) => $q->withTrashed()->select('id', 'public_id', 'name'),
            ])
            ->orderByDesc('verified_at')->orderByDesc('id');

        if (($result = $request->result()) !== null) {
            $query->where('result', $result->value);
        }
        if (($channel = $request->channel()) !== null) {
            $query->where('channel', $channel->value);
        }
        if (($partner = $request->partner()) !== null) {
            $query->whereIn('partner_id', static fn ($q) => $q->select('id')->from('partners')->where('public_id', $partner));
        }
        if (($from = $request->from()) !== null) {
            $query->where('verified_at', '>=', Carbon::parse($from)->startOfDay());
        }
        if (($to = $request->to()) !== null) {
            $query->where('verified_at', '<=', Carbon::parse($to)->endOfDay());
        }

        return VerificationLogResource::collection($query->cursorPaginate($request->perPage())->withQueryString());
    }
}
