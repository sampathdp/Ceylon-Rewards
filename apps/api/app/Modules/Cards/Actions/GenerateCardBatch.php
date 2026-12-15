<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\CardBatch;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationInvites;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manufactures a batch of UNASSIGNED physical cards for ONE organization in ONE transaction: either
 * every card exists or none does. Each card gets a random 128-bit secret (stored only as a hash) and a
 * sequential card number carrying the organization's card prefix (CR-0001 for the platform, ACME-0001
 * for "acme"); only that organization's members are given these cards. The secrets are returned once,
 * for the manufacturer export; they cannot be recovered afterwards (ADR-0008). Each card also gets its
 * own registration link (see OrganizationInvites::forCards), returned once for the same export.
 */
final class GenerateCardBatch
{
    private const CHUNK = 500;

    public const MAX_QUANTITY = 100_000;

    public function __construct(private readonly AuditLogger $audit, private readonly OrganizationInvites $invites) {}

    /** @return array{batch: CardBatch, tokens: array<string, string>, links: array<string, string>} card number => secret token / registration link */
    public function __invoke(User $actor, int $quantity, ?string $manufacturer = null, ?string $notes = null, ?Organization $organization = null): array
    {
        $organization ??= Organization::platform();
        $prefix = self::prefix($organization);

        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \InvalidArgumentException('Quantity must be between 1 and '.self::MAX_QUANTITY.'.');
        }

        return DB::transaction(function () use ($actor, $quantity, $manufacturer, $notes, $organization, $prefix): array {
            $batch = $this->createBatch($actor, $organization, $prefix, $quantity, $manufacturer, $notes);

            $tokens = [];
            $links = [];
            $now = now();
            $last = $this->lastSequence($prefix);
            for ($left = $quantity; $left > 0; $left -= self::CHUNK) {
                $rows = [];
                $size = min($left, self::CHUNK);
                $chunkNumbers = $this->nextCardNumbers($prefix, $last, $size);
                $last += $size;
                foreach ($chunkNumbers as $number) {
                    $credential = CardCredentials::generate();
                    $tokens[$number] = $credential['token'];
                    $rows[] = [
                        'public_id' => (string) Str::ulid(), 'card_batch_id' => $batch->id, 'membership_id' => null,
                        'card_number' => $number, 'credential_hash' => $credential['hash'], 'credential_hint' => $credential['hint'],
                        'kind' => CardKind::Physical->value, 'status' => CardStatus::Unassigned->value,
                        'issued_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
                DB::table('membership_cards')->insert($rows);
                /** @var array<int, string> $ids card id => card number */
                $ids = DB::table('membership_cards')->where('card_batch_id', $batch->id)->whereIn('card_number', $chunkNumbers)->pluck('card_number', 'id')->all();
                $links += $this->invites->forCards($organization, $actor, $ids);
            }

            $batch->forceFill(['generated_count' => $quantity])->save();
            $this->audit->record('card.batch_created', $batch, null, [
                'batch_code' => $batch->batch_code, 'organization' => $organization->slug, 'quantity' => $quantity, 'manufacturer' => $manufacturer,
            ], $actor);

            return ['batch' => $batch, 'tokens' => $tokens, 'links' => $links];
        });
    }

    /** The organization's card prefix (`CR` for the platform); A-Z and 0-9 only, so it is safe in LIKE and REGEXP. */
    private static function prefix(Organization $organization): string
    {
        $prefix = $organization->is_platform ? 'CR' : (string) $organization->settings()->value('card_prefix');
        if (preg_match('/^[A-Z0-9]{1,6}$/', $prefix) !== 1) {
            throw new \LogicException("Organization {$organization->id} has no valid card prefix.");
        }

        return $prefix;
    }

    private function createBatch(User $actor, Organization $organization, string $prefix, int $quantity, ?string $manufacturer, ?string $notes): CardBatch
    {
        $year = now()->format('Y');
        for ($attempt = 1; ; $attempt++) {
            $sequence = (int) DB::table('card_batches')->where('batch_code', 'like', "{$prefix}-BATCH-{$year}-%")->count() + $attempt;
            try {
                $batch = new CardBatch(['batch_code' => sprintf('%s-BATCH-%s-%03d', $prefix, $year, $sequence), 'quantity' => $quantity, 'manufacturer' => $manufacturer, 'notes' => $notes]);
                $batch->forceFill(['organization_id' => $organization->id, 'created_by_user_id' => $actor->id])->save();

                return $batch;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    /** Highest sequence already used by a "PREFIX-0001" style card number (0 when none). */
    private function lastSequence(string $prefix): int
    {
        $last = DB::table('membership_cards')
            ->where('card_number', 'like', $prefix.'-%')
            ->whereRaw('card_number regexp ?', ['^'.$prefix.'-[0-9]+$'])
            ->orderByRaw('length(card_number) desc')
            ->orderByDesc('card_number')
            ->value('card_number');

        return $last === null ? 0 : (int) substr((string) $last, strlen($prefix) + 1);
    }

    /**
     * Next sequential card numbers of one prefix: CR-0001, CR-0002, ... continuing after the highest
     * existing one. The unique index on card_number guards against concurrent batches.
     *
     * @return list<string>
     */
    private function nextCardNumbers(string $prefix, int $start, int $count): array
    {
        $numbers = [];
        for ($i = 1; $i <= $count; $i++) {
            $numbers[] = sprintf('%s-%04d', $prefix, $start + $i);
        }

        return $numbers;
    }
}
