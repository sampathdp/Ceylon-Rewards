<?php

declare(strict_types=1);

namespace App\Modules\System\Http\Controllers;

use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Models\VerificationLog;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Http\JsonResponse;

/**
 * Headline numbers for the admin home screen: counts only, no personal data. Each figure is a
 * single indexed aggregate, so the whole answer costs a handful of cheap queries.
 */
final class AdminDashboardController
{
    /** Days ahead that count as "expiring soon". */
    public const EXPIRY_WINDOW_DAYS = 30;

    public function __invoke(): JsonResponse
    {
        $now = now();

        $cards = MembershipCard::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $scans = VerificationLog::query()
            ->where('verified_at', '>=', $now->copy()->subDays(7))
            ->selectRaw('result, COUNT(*) AS total, SUM(verified_at >= ?) AS last_day', [$now->copy()->subDay()])
            ->groupBy('result')
            ->toBase()
            ->get();

        return response()->json(['data' => [
            'customers' => [
                'total' => User::query()->customers()->count(),
                'suspended' => User::query()->customers()->where('status', 'suspended')->count(),
            ],
            'memberships' => [
                'active' => Membership::query()->where('status', MembershipStatus::Active->value)->count(),
                'pending' => Membership::query()->where('status', MembershipStatus::Pending->value)->count(),
                'suspended' => Membership::query()->where('status', MembershipStatus::Suspended->value)->count(),
                'expiring_soon' => Membership::query()
                    ->where('status', MembershipStatus::Active->value)
                    ->whereBetween('expires_at', [$now, $now->copy()->addDays(self::EXPIRY_WINDOW_DAYS)])
                    ->count(),
                'expiring_window_days' => self::EXPIRY_WINDOW_DAYS,
            ],
            'cards' => [
                'total' => (int) $cards->sum(),
                'by_status' => collect(CardStatus::cases())->mapWithKeys(static fn (CardStatus $s): array => [$s->value => (int) ($cards[$s->value] ?? 0)])->all(),
            ],
            'partners' => [
                'active' => Partner::query()->where('status', PartnerStatus::Active->value)->count(),
                'draft' => Partner::query()->where('status', PartnerStatus::Draft->value)->count(),
            ],
            'offers' => [
                'active' => PartnerOffer::query()->where('status', LifecycleStatus::Active->value)->count(),
                'draft' => PartnerOffer::query()->where('status', LifecycleStatus::Draft->value)->count(),
            ],
            'verifications' => [
                'last_24h' => (int) $scans->sum('last_day'),
                'last_7d' => (int) $scans->sum('total'),
                'valid_last_7d' => (int) ($scans->firstWhere('result', VerificationResult::Valid->value)->total ?? 0),
            ],
        ]]);
    }
}
