<?php

declare(strict_types=1);

namespace App\Modules\Verification\Models;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerLocation;
use App\Modules\Verification\Enums\VerificationChannel;
use App\Modules\Verification\Enums\VerificationResult;
use App\Shared\Models\Concerns\AppendOnly;
use Database\Factories\VerificationLogFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property VerificationChannel $channel
 * @property VerificationResult $result
 * @property Carbon $verified_at
 */
#[UseFactory(VerificationLogFactory::class)]
class VerificationLog extends Model
{
    use AppendOnly;

    /** @use HasFactory<VerificationLogFactory> */
    use HasFactory;

    protected $table = 'verification_logs';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['membership_card_id', 'partner_id', 'partner_location_id', 'channel', 'result', 'ip_hash', 'verified_at'];

    protected function casts(): array
    {
        return [
            'channel' => VerificationChannel::class,
            'result' => VerificationResult::class,
            'verified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MembershipCard, $this> */
    public function card(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'membership_card_id');
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /** @return BelongsTo<PartnerLocation, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(PartnerLocation::class, 'partner_location_id');
    }
}
