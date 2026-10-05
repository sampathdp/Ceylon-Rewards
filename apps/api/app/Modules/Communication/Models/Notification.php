<?php

declare(strict_types=1);

namespace App\Modules\Communication\Models;

use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Enums\NotificationStatus;
use App\Modules\Identity\Models\User;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property NotificationChannel $channel
 * @property NotificationStatus $status
 * @property Carbon|null $sent_at
 * @property Carbon|null $read_at
 */
class Notification extends Model
{
    use HasPublicId;

    protected $table = 'notifications';

    /** @var list<string> */
    protected $fillable = ['user_id', 'channel', 'type', 'subject', 'body'];

    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'status' => NotificationStatus::class,
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
