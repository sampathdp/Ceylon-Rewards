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
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CardBatchController
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', MembershipCard::class);

        return CardBatchResource::collection(CardBatch::query()->orderByDesc('id')->paginate(24));
    }

    public function show(CardBatch $batch): CardBatchResource
    {
        Gate::authorize('viewAny', MembershipCard::class);

        return new CardBatchResource($batch);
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

        $result = $generate($actor, (int) $request->validated('quantity'), is_string($manufacturer) ? $manufacturer : null, is_string($notes) ? $notes : null);

        return (new CardBatchResource($result['batch']))->additional(['export_ticket' => BatchExportTicket::store($result['batch'], $actor, $result['tokens'])])
            ->response()->setStatusCode(201);
    }

    /** The manufacturer file, once. QR code and NFC tag both take the same URL. */
    public function export(ExportCardBatchRequest $request, CardBatch $batch, AuditLogger $audit): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $tokens = BatchExportTicket::redeem((string) $request->validated('ticket'), $batch, $actor);
        if ($tokens === null) {
            throw ProblemException::conflict('export_unavailable', 'This export is no longer available. Secrets are shown once, right after a batch is generated.');
        }

        $batch->forceFill(['exported_at' => now(), 'exported_by_user_id' => $actor->id]);
        if ($batch->status === CardBatchStatus::Generated) {
            $batch->forceFill(['status' => CardBatchStatus::Exported]);
        }
        $batch->save();
        $audit->record('card.batch_exported', $batch, null, ['batch_code' => $batch->batch_code, 'cards' => count($tokens)], $actor);

        return response()->streamDownload(static function () use ($tokens): void {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['Card Number', 'URL (QR and NFC)', 'Status']);
            foreach ($tokens as $number => $token) {
                fputcsv($out, [(string) $number, VerificationUrls::qr($token), 'UNASSIGNED']);
            }
            fclose($out);
        }, $batch->batch_code.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }
}
