<?php

declare(strict_types=1);

namespace App\Shared\Enums\Concerns;

/**
 * Status enums declare their allowed moves once; actions ask `canTransitionTo`.
 * The same map is documented in docs/database/STATUS-TRANSITIONS.md and checked
 * against it by a test.
 */
trait HasTransitions
{
    use HasValues;

    /** @return list<static> */
    public function allowedTransitions(): array
    {
        return static::transitions()[$this->value] ?? [];
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
