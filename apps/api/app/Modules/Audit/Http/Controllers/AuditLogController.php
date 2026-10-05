<?php

declare(strict_types=1);

namespace App\Modules\Audit\Http\Controllers;

use App\Modules\Audit\Http\Requests\ListAuditLogsRequest;
use App\Modules\Audit\Http\Resources\AuditLogResource;
use App\Modules\Audit\Models\AuditLog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

final class AuditLogController
{
    /**
     * Newest first, cursor-paginated (the table only grows). Access is the route's
     * `can:audit-logs.view`, repeated in the request's authorize().
     */
    public function index(ListAuditLogsRequest $request): AnonymousResourceCollection
    {
        $query = AuditLog::query()->with('actor:id,public_id,email')->orderByDesc('id');

        if (($action = $request->action()) !== null) {
            $query->where('action', $action);
        }
        if (($type = $request->subjectType()) !== null) {
            $query->where('subject_type', $type);
        }
        if (($actor = $request->actor()) !== null) {
            $query->whereIn('actor_user_id', static fn ($q) => $q->select('id')->from('users')->where('public_id', $actor));
        }
        if (($from = $request->from()) !== null) {
            $query->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        }
        if (($to = $request->to()) !== null) {
            $query->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }

        return AuditLogResource::collection($query->cursorPaginate($request->perPage())->withQueryString());
    }
}
