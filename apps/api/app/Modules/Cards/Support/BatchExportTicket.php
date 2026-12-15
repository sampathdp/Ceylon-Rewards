<?php

declare(strict_types=1);

namespace App\Modules\Cards\Support;

use App\Modules\Cards\Models\CardBatch;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Holds a freshly generated batch's secrets just long enough to download the manufacturer
 * file once. Only hashes are stored permanently (ADR-0008), so this is the single chance:
 * the payload is encrypted in the cache, bound to the generating admin and the batch, and
 * deleted by the first successful download.
 */
final class BatchExportTicket
{
    private const TTL_MINUTES = 30;

    /**
     * @param  array<string, string>  $tokens  card number => secret token
     * @param  array<string, string>  $links  card number => registration link
     */
    public static function store(CardBatch $batch, User $actor, array $tokens, array $links = []): string
    {
        $ticket = Str::random(48);
        Cache::put(self::key($ticket), Crypt::encryptString((string) json_encode([
            'batch' => $batch->id, 'actor' => $actor->id, 'tokens' => $tokens, 'links' => $links,
        ])), now()->addMinutes(self::TTL_MINUTES));

        return $ticket;
    }

    /**
     * The batch's secrets, or null if the ticket is unknown, expired, used, or belongs to someone else.
     * A wrong requester does not burn the ticket.
     *
     * @return array{tokens: array<string, string>, links: array<string, string>}|null
     */
    public static function redeem(string $ticket, CardBatch $batch, User $actor): ?array
    {
        $payload = Cache::get(self::key($ticket));
        if (! is_string($payload)) {
            return null;
        }

        /** @var array{batch: int, actor: int, tokens: array<string, string>, links?: array<string, string>} $data */
        $data = json_decode(Crypt::decryptString($payload), true);
        if ($data['batch'] !== $batch->id || $data['actor'] !== $actor->id) {
            return null;
        }

        return Cache::pull(self::key($ticket)) === null ? null : ['tokens' => $data['tokens'], 'links' => $data['links'] ?? []];
    }

    private static function key(string $ticket): string
    {
        return 'card-batch-export:'.hash('sha256', $ticket);
    }
}
