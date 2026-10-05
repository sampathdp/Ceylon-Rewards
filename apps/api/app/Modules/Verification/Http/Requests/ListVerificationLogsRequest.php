<?php

declare(strict_types=1);

namespace App\Modules\Verification\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Verification\Enums\VerificationChannel;
use App\Modules\Verification\Enums\VerificationResult;
use App\Shared\Http\Requests\CursorListRequest;
use Illuminate\Validation\Rule;

/** Verification log filters: `result`, `channel`, `partner` (public id), `from`, `to`. */
class ListVerificationLogsRequest extends CursorListRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasAbility(Ability::VerificationLogsView);
    }

    protected function filterRules(): array
    {
        return [
            'result' => ['sometimes', Rule::enum(VerificationResult::class)],
            'channel' => ['sometimes', Rule::enum(VerificationChannel::class)],
            'partner' => ['sometimes', 'string', 'size:26'],
        ] + self::dateRangeRules();
    }

    public function result(): ?VerificationResult
    {
        $value = $this->filter('result');

        return $value === null ? null : VerificationResult::from($value);
    }

    public function channel(): ?VerificationChannel
    {
        $value = $this->filter('channel');

        return $value === null ? null : VerificationChannel::from($value);
    }

    public function partner(): ?string
    {
        return $this->filter('partner');
    }
}
