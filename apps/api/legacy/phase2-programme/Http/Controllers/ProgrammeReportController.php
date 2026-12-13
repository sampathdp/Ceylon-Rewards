<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Corporate\Services\ProgrammeAccess;
use App\Modules\Corporate\Services\WorkingHours;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProgrammeReportController
{
    public function show(Request $request, MembershipProgramme $programme, ProgrammeAccess $access): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $programme, Ability::CorporateReportsView);
        $range = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $applications = MembershipApplication::query()->where('membership_programme_id', $programme->id);
        if (isset($range['from'])) {
            $applications->whereDate('submitted_at', '>=', $range['from']);
        }
        if (isset($range['to'])) {
            $applications->whereDate('submitted_at', '<=', $range['to']);
        }
        $appCounts = (clone $applications)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $memberCounts = Membership::query()->where('membership_programme_id', $programme->id)
            ->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $reviewed = 0;
        $totalHours = 0.0;
        $withinSla = 0;
        (clone $applications)->whereNotNull('reviewed_at')->whereNotNull('submitted_at')
            ->select(['id', 'submitted_at', 'reviewed_at'])->chunkById(500, function ($batch) use (&$reviewed, &$totalHours, &$withinSla, $programme): void {
                foreach ($batch as $application) {
                    $hours = WorkingHours::between($application->submitted_at, $application->reviewed_at);
                    $reviewed++;
                    $totalHours += $hours;
                    if ($hours <= $programme->approval_sla_working_hours) {
                        $withinSla++;
                    }
                }
            });
        $employees = DB::table('programme_employee_records')->where('membership_programme_id', $programme->id)
            ->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $statusChanges = DB::table('membership_status_history as history')
            ->join('memberships', 'memberships.id', '=', 'history.membership_id')
            ->where('memberships.membership_programme_id', $programme->id)
            ->select('history.to_status')->selectRaw('COUNT(*) as total')
            ->groupBy('history.to_status')->pluck('total', 'history.to_status');

        return response()->json(['data' => [
            'programme' => ['id' => $programme->public_id, 'name' => $programme->name],
            'memberships' => $memberCounts, 'applications' => $appCounts,
            'employees' => $employees,
            'status_changes' => $statusChanges,
            'expiring_in_30_days' => Membership::query()->where('membership_programme_id', $programme->id)
                ->where('status', 'active')->whereBetween('expires_at', [now(), now()->addDays(30)])->count(),
            'approval_sla_working_hours' => $programme->approval_sla_working_hours,
            'mean_review_working_hours' => $reviewed === 0 ? null : round($totalHours / $reviewed, 2),
            'reviewed_within_sla' => $withinSla,
        ]]);
    }

    public function export(Request $request, MembershipProgramme $programme, ProgrammeAccess $access): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $programme, Ability::CorporateReportsView);
        $range = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);

        return response()->streamDownload(function () use ($programme, $range): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['reference', 'status', 'submitted_at', 'reviewed_at', 'working_hours']);
            $query = MembershipApplication::query()->where('membership_programme_id', $programme->id);
            if (isset($range['from'])) {
                $query->whereDate('submitted_at', '>=', $range['from']);
            }
            if (isset($range['to'])) {
                $query->whereDate('submitted_at', '<=', $range['to']);
            }
            $query->orderBy('id')->chunk(500, static function ($batch) use ($output): void {
                foreach ($batch as $application) {
                    fputcsv($output, [
                        $application->reference, $application->status,
                        $application->submitted_at?->toIso8601ZuluString(), $application->reviewed_at?->toIso8601ZuluString(),
                        $application->submitted_at !== null && $application->reviewed_at !== null
                            ? WorkingHours::between($application->submitted_at, $application->reviewed_at) : null,
                    ]);
                }
            });
            fclose($output);
        }, 'programme-'.$programme->slug.'-applications.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
