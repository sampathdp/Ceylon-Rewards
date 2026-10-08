<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\CardBatch;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Identity\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manufactures a batch of UNASSIGNED physical cards in ONE transaction: either every card
 * exists or none does. Each card gets a random 128-bit secret (stored only as a hash) and a
 * Luhn card number. The secrets are returned once, for the manufacturer export; they cannot
 * be recovered afterwards (ADR-0008).
 */
final class GenerateCardBatch
{
    private const CHUNK = 500;

    public const MAX_QUANTITY = 100_000;

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return array{batch: CardBatch, tokens: array<string, string>} card number => secret token */
    public function __invoke(User $actor, int $quantity, ?string $manufacturer = null, ?string $notes = null): array
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new \InvalidArgumentException('Quantity must be between 1 and '.self::MAX_QUANTITY.'.');
        }

        return DB::transaction(function () use ($actor, $quantity, $manufacturer, $notes): array {
            $batch = $this->createBatch($actor, $quantity, $manufacturer, $notes);

            $tokens = [];
            $now = now();
            for ($left = $quantity; $left > 0; $left -= self::CHUNK) {
                $rows = [];
                foreach ($this->freshCardNumbers(min($left, self::CHUNK)) as $number) {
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
            }

            $batch->forceFill(['generated_count' => $quantity])->save();
            $this->audit->record('card.batch_created', $batch, null, ['batch_code' => $batch->batch_code, 'quantity' => $quantity, 'manufacturer' => $manufacturer], $actor);

            return ['batch' => $batch, 'tokens' => $tokens];
        });
    }

    private function createBatch(User $actor, int $quantity, ?string $manufacturer, ?string $notes): CardBatch
    {
        $year = now()->format('Y');
        for ($attempt = 1; ; $attempt++) {
            $sequence = (int) DB::table('card_batches')->where('batch_code', 'like', "CR-BATCH-{$year}-%")->count() + $attempt;
            try {
                $batch = new CardBatch(['batch_code' => sprintf('CR-BATCH-%s-%03d', $year, $sequence), 'quantity' => $quantity, 'manufacturer' => $manufacturer, 'notes' => $notes]);
                $batch->forceFill(['created_by_user_id' => $actor->id])->save();

                return $batch;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Unique card numbers, none already in the database. A clash is astronomically rare
     * (10^13 numbers) but is checked, never assumed.
     *
     * @return list<string>
     */
    private function freshCardNumbers(int $count): array
    {
        $numbers = [];
        while (count($numbers) < $count) {
            while (count($numbers) < $count) {
                $numbers[CardCredentials::generateCardNumber()] = true;
            }
            $taken = DB::table('membership_cards')->whereIn('card_number', array_keys($numbers))->pluck('card_number');
            foreach ($taken as $number) {
                unset($numbers[(string) $number]);
            }
        }

        return array_map('strval', array_keys($numbers));
    }
}
