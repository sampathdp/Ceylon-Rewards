<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Controllers\Admin;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Actions\GenerateCardBatch;
use App\Modules\Cards\Enums\CardBatchStatus;
use App\Modules\Cards\Http\Requests\CreateCardBatchRequest;
use App\Modules\Cards\Http\Requests\ExportCardBatchRequest;
use App\Modules\Cards\Http\Resources\CardBatchResource;
use App\Modules\Cards\Models\CardBatch;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\BatchExportTicket;
use App\Modules\Cards\Support\VerificationUrls;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CardBatchController
{
    private const WITH = ['organization:id,public_id,slug,name,is_platform'];

    /** Newest first; `organization` (public id) narrows to one organization's stock. */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MembershipCard::class);
        $filters = $request->validate(['organization' => ['nullable', 'string', 'size:26'], 'page' => ['nullable', 'integer', 'min:1']]);

        $query = CardBatch::query()->with(self::WITH);
        if (isset($filters['organization'])) {
            $query->whereIn('organization_id', Organization::query()->select('id')->where('public_id', $filters['organization']));
        }

        return CardBatchResource::collection($query->orderByDesc('id')->paginate(24)->withQueryString());
    }

    public function show(CardBatch $batch): CardBatchResource
    {
        Gate::authorize('viewAny', MembershipCard::class);

        return new CardBatchResource($batch->load(self::WITH));
    }

    /**
     * Manufactures a batch. The response carries a one-time `export_ticket`: the secrets exist
     * nowhere else, so the manufacturer file must be downloaded with it right away.
     */
    public function store(CreateCardBatchRequest $request, GenerateCardBatch $generate): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $manufacturer = $request->validated('manufacturer');
        $notes = $request->validated('notes');

        $result = $generate($actor, (int) $request->validated('quantity'), is_string($manufacturer) ? $manufacturer : null, is_string($notes) ? $notes : null, $request->organization());

        return (new CardBatchResource($result['batch']->load(self::WITH)))->additional(['export_ticket' => BatchExportTicket::store($result['batch'], $actor, $result['tokens'], $result['links'])])
            ->response()->setStatusCode(201);
    }

    /**
     * Deletes a batch together with its cards, but only while it is still untouched stock: every card
     * must be unassigned and have no assignment, event, replacement or verification history. Anything
     * that has been in a member's hands must survive (cards end by status, never by deletion).
     */
    public function destroy(Request $request, CardBatch $batch, AuditLogger $audit): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($batch, $audit, $actor): void {
            CardBatch::query()->whereKey($batch->getKey())->lockForUpdate()->first();

            $cards = DB::table('membership_cards')->where('card_batch_id', $batch->id);
            $ids = (clone $cards)->pluck('id');

            $inUse = (clone $cards)->where('status', '!=', 'unassigned')->exists()
                || (clone $cards)->whereNotNull('membership_id')->exists()
                || (clone $cards)->whereNotNull('replaced_by_card_id')->exists()
                || DB::table('membership_cards')->whereIn('replaced_by_card_id', $ids)->exists()
                || DB::table('card_assignments')->whereIn('membership_card_id', $ids)->exists()
                || DB::table('membership_card_events')->where(fn ($q) => $q->whereIn('membership_card_id', $ids)->orWhereIn('related_card_id', $ids))->exists()
                || DB::table('verification_logs')->whereIn('membership_card_id', $ids)->exists()
                // Someone registered with a card's link and is waiting for that card.
                || DB::table('organization_invites')->whereIn('membership_card_id', $ids)->whereNotNull('accepted_at')->exists();

            if ($inUse) {
                throw ProblemException::conflict('batch_in_use', 'This batch has cards that were assigned or used, so it cannot be deleted. Only batches of untouched, unassigned cards can be removed.');
            }

            $count = $ids->count();
            DB::table('organization_invites')->whereIn('membership_card_id', $ids)->delete(); // the cards' unused links
            $cards->delete();
            $audit->record('card.batch_deleted', $batch, ['batch_code' => $batch->batch_code, 'cards' => $count], null, $actor);
            $batch->delete();
        });

        return response()->noContent();
    }

    /**
     * The manufacturer file, once. QR code and NFC tag both take the same URL; the registration link
     * goes with the card to its customer (e.g. a second QR code on the card or its carrier).
     */
    public function export(ExportCardBatchRequest $request, CardBatch $batch, AuditLogger $audit): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $secrets = BatchExportTicket::redeem((string) $request->validated('ticket'), $batch, $actor);
        if ($secrets === null) {
            throw ProblemException::conflict('export_unavailable', 'This export is no longer available. Secrets are shown once, right after a batch is generated.');
        }

        $batch->forceFill(['exported_at' => now(), 'exported_by_user_id' => $actor->id]);
        if ($batch->status === CardBatchStatus::Generated) {
            $batch->forceFill(['status' => CardBatchStatus::Exported]);
        }
        $batch->save();
        ['tokens' => $tokens, 'links' => $links] = $secrets;
        $audit->record('card.batch_exported', $batch, null, ['batch_code' => $batch->batch_code, 'cards' => count($tokens)], $actor);

        return response()->streamDownload(static function () use ($tokens, $links): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['Card Number', 'URL (QR and NFC)', 'Status', 'Registration link']);
            foreach ($tokens as $number => $token) {
                fputcsv($out, [(string) $number, VerificationUrls::qr($token), 'UNASSIGNED', $links[$number] ?? '']);
            }
            fclose($out);
        }, $batch->batch_code.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
