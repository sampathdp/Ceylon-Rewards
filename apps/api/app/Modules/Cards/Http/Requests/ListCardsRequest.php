<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Requests;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

/** Admin card list: `status`, `kind`, `q` (card number prefix). */
class ListCardsRequest extends ListRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('viewAny', MembershipCard::class);
    }

    protected function filterRules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'min:4', 'max:16', 'regex:/^[0-9]+$/'],
            'status' => ['sometimes', Rule::enum(CardStatus::class)],
            'kind' => ['sometimes', Rule::enum(CardKind::class)],
        ];
    }

    public function status(): ?CardStatus
    {
        $v = $this->filter('status');

        return $v === null ? null : CardStatus::from($v);
    }

    public function kind(): ?CardKind
    {
        $v = $this->filter('kind');

        return $v === null ? null : CardKind::from($v);
    }
}
