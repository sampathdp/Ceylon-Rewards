<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Requests;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

/** Admin card list: `status`, `kind`, `batch` (public id), `organization` (public id; cards from its batches), `q` (card number, membership number, member name or phone; prefix match). */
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
            'q' => ['sometimes', 'string', 'min:2', 'max:60', 'regex:/^[\p{L}\p{N}\s.+\-]+$/u'],
            'batch' => ['sometimes', 'string', 'size:26'],
            'organization' => ['sometimes', 'string', 'size:26'],
            'status' => ['sometimes', Rule::enum(CardStatus::class)],
            'kind' => ['sometimes', Rule::enum(CardKind::class)],
        ];
    }

    public function batch(): ?string
    {
        $v = $this->filter('batch');

        return $v === null ? null : (string) $v;
    }

    public function organization(): ?string
    {
        $v = $this->filter('organization');

        return $v === null ? null : (string) $v;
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
