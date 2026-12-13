<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Geography\Models\District;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\AccountAlreadyExists;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Creates a customer account, or - when the email is already registered - quietly
 * tells the existing owner instead. The caller gets the same outcome either way,
 * so registration cannot be used to find out who has an account.
 *
 * The account is always created as an unverified, active *customer*: type, status
 * and verification are set here, never read from the request.
 */
final class RegisterCustomer
{
    public function __construct(private readonly ManageProfilePhoto $photos) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: string, password: string, marketing_opt_in?: bool, district?: string|null, organization?: string, programme?: string}  $data
     */
    public function __invoke(array $data, ?UploadedFile $photo = null): void
    {
        $organization = self::organization($data);
        if (! $organization->acceptsApplications()) {
            throw ProblemException::conflict('programme_registration_closed', 'Registration is closed for this organization.');
        }
        $existing = User::query()->where('email', $data['email'])->first();

        if ($existing === null && User::query()->where('phone', $data['phone'])->exists()) {
            // The number belongs to someone else: same silent outcome, so numbers cannot be probed.
            Hash::make($data['password']);

            return;
        }

        if ($existing !== null) {
            // Same work as a real registration (one password hash) so timing does not reveal the difference.
            Hash::make($data['password']);
            $existing->notify(new AccountAlreadyExists);

            return;
        }

        $user = DB::transaction(function () use ($data, $organization): User {
            $user = (new User)->forceFill([
                'type' => UserType::Customer,
                'status' => UserStatus::Active,
                // Registration only accepts a number whose SMS code was entered (see PhoneProof).
                'phone_verified_at' => now(),
            ])->fill([
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
            $user->save();

            $profile = (new CustomerProfile)->forceFill(['user_id' => $user->id, 'user_type' => 'customer'])->fill([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'marketing_opt_in' => (bool) ($data['marketing_opt_in'] ?? false),
                'consent_version' => config('security.consent_version'),
                'consented_at' => now(),
                'district_id' => isset($data['district']) ? District::query()->where('slug', $data['district'])->value('id') : null,
            ]);
            $profile->forceFill(['organization_id' => $organization->id]);
            $profile->save();

            return $user;
        });

        if ($photo !== null) {
            try {
                $this->photos->replace($user, $photo);
            } catch (Throwable $e) {
                // The account exists; the member can add a photo from their profile.
                Log::error('Registration selfie could not be stored', ['exception_type' => $e::class]);
            }
        }

        $user->sendEmailVerificationNotification();
    }

    /**
     * The organization the account joins: `organization` slug, else a legacy `programme` slug resolved
     * through the migration map, else the platform organization.
     *
     * @param  array<string, mixed>  $data
     */
    private static function organization(array $data): Organization
    {
        if (isset($data['organization'])) {
            return Organization::query()->with('settings')->where('slug', $data['organization'])->firstOrFail();
        }
        if (isset($data['programme'])) {
            $id = DB::table('membership_programmes')->where('slug', $data['programme'])->value('organization_id');

            return Organization::query()->with('settings')->findOrFail($id);
        }

        return Organization::platform()->load('settings');
    }
}
