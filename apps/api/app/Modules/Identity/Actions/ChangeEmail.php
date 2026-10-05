<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\ConfirmEmailChange;
use App\Modules\Identity\Notifications\EmailAddressChanged;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Changing a login email takes two proofs: the current password (the request) and
 * control of the new mailbox (the emailed link). Nothing changes until the link
 * is opened. The request answers the same whether or not the new address is
 * already registered, so it cannot be used to discover who has an account.
 */
final class ChangeEmail
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function request(User $customer, string $newEmail, string $currentPassword): void
    {
        if (! Hash::check($currentPassword, $customer->password)) {
            throw ValidationException::withMessages(['current_password' => ['The password is incorrect.']]);
        }

        if ($newEmail === $customer->email || User::query()->where('email', $newEmail)->exists()) {
            return; // indistinguishable from a sent link; an unchanged address needs no change
        }

        Notification::route('mail', $newEmail)->notify(new ConfirmEmailChange(ConfirmEmailChange::url($customer, $newEmail)));
    }

    /** True when the address was changed; false when the link no longer applies (taken, or the email moved on). */
    public function confirm(User $customer, string $oldHash, string $newEmail): bool
    {
        if (! hash_equals(sha1($customer->email), $oldHash)) {
            return false;
        }

        $oldEmail = $customer->email;

        try {
            DB::transaction(function () use ($customer, $newEmail): void {
                $locked = User::query()->customers()->lockForUpdate()->findOrFail($customer->id);
                $locked->forceFill(['email' => $newEmail, 'email_verified_at' => now()])->save();
                $this->audit->record('customer.email_changed', $locked, null, ['field' => 'email'], $locked);
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        Notification::route('mail', $oldEmail)->notify(new EmailAddressChanged);

        return true;
    }
}
