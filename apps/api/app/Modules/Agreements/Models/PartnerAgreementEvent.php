<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Models;

use App\Modules\Agreements\Enums\AgreementEventType;
use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Identity\Models\User;
use App\Shared\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property AgreementEventType $event
 * @property AgreementStatus|null $from_status
 * @property AgreementStatus|null $to_status
 */
class PartnerAgreementEvent extends Model
{
    use AppendOnly;

    protected $table = 'partner_agreement_events';

    const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['partner_agreement_id', 'event', 'from_status', 'to_status', 'actor_user_id', 'note'];

    protected function casts(): array
    {
        return [
            'event' => AgreementEventType::class,
            'from_status' => AgreementStatus::class,
            'to_status' => AgreementStatus::class,
        ];
    }

    /** @return BelongsTo<PartnerAgreement, $this> */
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(PartnerAgreement::class, 'partner_agreement_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
