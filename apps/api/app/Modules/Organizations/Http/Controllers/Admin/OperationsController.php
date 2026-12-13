<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Corporate\Services\WorkingHours;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Http\Controllers\Admin\MembershipController;
use App\Modules\Membership\Http\Resources\MembershipAdminResource;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Organization-scoped members, operational reports and audit activity. */
final class OperationsController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function memberships(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationMembershipsView);
        $data = $request->validate(['status' => ['nullable', 'in:pending,active,expired,suspended,cancelled'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = Membership::query()->where('organization_id', $organization->id)->with(MembershipController::WITH);
        if (isset($data['status'])) {
            $query->where('status', $data['status']);
        }

        return MembershipAdminResource::collection($query->orderByDesc('id')->paginate(25))->response()
            ->header('Cache-Control', 'private, no-store');
    }

    public function report(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationReportsView);
        $range = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $sla = (int) $organization->settings()->value('approval_sla_working_hours');
        $applications = $this->applications($organization, $range);
        $appCounts = (clone $applications)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $memberCounts = Membership::query()->where('organization_id', $organization->id)
            ->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $reviewed = 0;
        $totalHours = 0.0;
        $withinSla = 0;
        (clone $applications)->whereNotNull('reviewed_at')->whereNotNull('submitted_at')
            ->select(['id', 'submitted_at', 'reviewed_at'])->chunkById(500, function ($batch) use (&$reviewed, &$totalHours, &$withinSla, $sla): void {
                foreach ($batch as $application) {
                    $hours = WorkingHours::between($application->submitted_at, $application->reviewed_at);
                    $reviewed++;
                    $totalHours += $hours;
                    if ($hours <= $sla) {
                        $withinSla++;
                    }
                }
            });

        return response()->json(['data' => [
            'organization' => ['id' => $organization->public_id, 'name' => $organization->name],
            'memberships' => $memberCounts, 'applications' => $appCounts,
            'employees' => DB::table('organization_employee_records')->where('organization_id', $organization->id)
                ->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status_changes' => DB::table('membership_status_history as history')
                ->join('memberships', 'memberships.id', '=', 'history.membership_id')
                ->where('memberships.organization_id', $organization->id)
                ->select('history.to_status')->selectRaw('COUNT(*) as total')
                ->groupBy('history.to_status')->pluck('total', 'history.to_status'),
            'expiring_in_30_days' => Membership::query()->where('organization_id', $organization->id)
                ->where('status', 'active')->whereBetween('expires_at', [now(), now()->addDays(30)])->count(),
            'approval_sla_working_hours' => $sla,
            'mean_review_working_hours' => $reviewed === 0 ? null : round($totalHours / $reviewed, 2),
            'reviewed_within_sla' => $withinSla,
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, Organization $organization): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationReportsView);
        $range = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $query = $this->applications($organization, $range);

        return response()->streamDownload(static function () use ($query): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['reference', 'status', 'submitted_at', 'reviewed_at', 'working_hours'], ',', '"', '');
            $query->orderBy('id')->chunk(500, static function ($batch) use ($output): void {
                foreach ($batch as $application) {
                    fputcsv($output, [
                        $application->reference, $application->status,
                        $application->submitted_at?->toIso8601ZuluString(), $application->reviewed_at?->toIso8601ZuluString(),
                        $application->submitted_at !== null && $application->reviewed_at !== null
                            ? WorkingHours::between($application->submitted_at, $application->reviewed_at) : null,
                    ], ',', '"', '');
                }
            });
            fclose($output);
        }, 'organization-'.$organization->slug.'-applications.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Audit entries about the organization and its website records, newest first. */
    public function activity(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::AuditLogsView);
        $ids = [
            'organization_page' => $organization->pages()->pluck('id')->all(),
            'organization_media' => $organization->media()->pluck('id')->all(),
        ];
        $page = AuditLog::query()->with('actor:id,public_id,email')
            ->where(static function ($q) use ($organization, $ids): void {
                $q->where(static fn ($w) => $w->where('subject_type', 'organization')->where('subject_id', $organization->id));
                foreach ($ids as $type => $list) {
                    if ($list !== []) {
                        $q->orWhere(static fn ($w) => $w->where('subject_type', $type)->whereIn('subject_id', $list));
                    }
                }
            })
            ->orderByDesc('id')->paginate(30);

        return response()->json(['data' => $page->getCollection()->map(static fn (AuditLog $log): array => [
            'id' => $log->id, 'action' => $log->action, 'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_public_id, 'actor' => $log->actor?->email,
            'changes' => $log->new_values, 'at' => $log->created_at->toIso8601ZuluString(),
        ]), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]])
            ->header('Cache-Control', 'private, no-store');
    }

    /**
     * @param  array<string, mixed>  $range
     * @return Builder<MembershipApplication>
     */
    private function applications(Organization $organization, array $range): Builder
    {
        $query = MembershipApplication::query()->where('organization_id', $organization->id);
        if (isset($range['from'])) {
            $query->whereDate('submitted_at', '>=', $range['from']);
        }
        if (isset($range['to'])) {
            $query->whereDate('submitted_at', '<=', $range['to']);
        }

        return $query;
    }
}
