<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Geography\Models\District;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Creates a customer account on behalf of staff. The customer ID (a ULID) is generated automatically.
 * The email gets a verification link like a self-registered one; the mobile number is NOT SMS-verified
 * (staff entered it), so `phone_verified_at` stays empty until the customer signs in with a code.
 */
final class CreateCustomer
{
    public function __construct(
        private readonly ManageProfilePhoto $photos,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: string, password: string, marketing_opt_in?: bool, district?: string|null}  $data
     */
    public function __invoke(User $actor, array $data, ?UploadedFile $photo = null, ?Organization $organization = null): User
    {
        // A customer account belongs to one organization; staff choose it, the platform otherwise.
        $organization ??= Organization::platform();

        $user = DB::transaction(function () use ($actor, $data, $organization): User {
            $user = (new User)->forceFill([
                'type' => UserType::Customer,
                'status' => UserStatus::Active,
            ])->fill([
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
            $user->save();

            (new CustomerProfile)->forceFill(['user_id' => $user->id, 'user_type' => 'customer', 'organization_id' => $organization->id])->fill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'marketing_opt_in' => (bool) ($data['marketing_opt_in'] ?? false),
                'consent_version' => config('security.consent_version'),
                'consented_at' => now(),
                'district_id' => isset($data['district']) ? District::query()->where('slug', $data['district'])->value('id') : null,
            ])->save();

            $this->audit->record('customer.created', $user, null, ['email' => $data['email'], 'organization' => $organization->slug], $actor);

            return $user;
        });

        if ($photo !== null) {
            try {
                $this->photos->replaceVerification($user, $photo);
            } catch (Throwable $e) {
                // The account exists; the face photo can be added later.
                Log::error('Customer photo could not be stored', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        }

        $user->sendEmailVerificationNotification();

        return $user;
    }
}
