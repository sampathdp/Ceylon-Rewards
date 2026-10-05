<?php

declare(strict_types=1);

namespace App\Modules\Communication\Models;

use App\Modules\Communication\Enums\ContactMessageKind;
use App\Modules\Communication\Enums\ContactMessageStatus;
use App\Modules\Identity\Models\User;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property ContactMessageKind $kind
 * @property ContactMessageStatus $status
 * @property Carbon|null $handled_at
 */
#[UseFactory(ContactMessageFactory::class)]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'contact_messages';

    /** @var list<string> */
    protected $fillable = ['kind', 'name', 'email', 'phone', 'subject', 'message', 'ip_hash'];

    protected function casts(): array
    {
        return [
            'kind' => ContactMessageKind::class,
            'status' => ContactMessageStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }
}
