<?php

declare(strict_types=1);

namespace App\Modules\Audit\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\CursorListRequest;

/** Audit trail filters: `action` (`partner.updated`), `subject_type` (`partner`), `actor` (admin public id), `from`, `to`. */
class ListAuditLogsRequest extends CursorListRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasAbility(Ability::AuditLogsView);
    }

    protected function filterRules(): array
    {
        return [
            'action' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z_]+\.[a-z_]+$/'],
            'subject_type' => ['sometimes', 'string', 'max:60', 'regex:/^[a-z_]+$/'],
            'actor' => ['sometimes', 'string', 'size:26'],
        ] + self::dateRangeRules();
    }

    public function action(): ?string
    {
        return $this->filter('action');
    }

    public function subjectType(): ?string
    {
        return $this->filter('subject_type');
    }

    public function actor(): ?string
    {
        return $this->filter('actor');
    }
}
