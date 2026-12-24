<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Corporate\Services\ApplicationWorkflow;
use App\Modules\Geography\Models\District;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\AccountAlreadyExists;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Modules\Organizations\Services\OrganizationInvites;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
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
    public function __construct(private readonly ManageProfilePhoto $photos, private readonly OrganizationInvites $invites, private readonly ApplicationWorkflow $applications) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: string, password: string, date_of_birth: string, address_line: string, district: string, marketing_opt_in?: bool, nationality?: string|null, national_id?: string|null, passport_number?: string|null, organization?: string, programme?: string, invite?: string}  $data
     */
    public function __invoke(array $data, ?UploadedFile $photo = null): void
    {
        $invite = isset($data['invite']) ? $this->invites->require($data['invite']) : null;
        $organization = $invite !== null ? self::invited($invite, $data['email']) : self::organization($data);
        if ($invite === null && ! $organization->acceptsApplications()) {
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

        $user = DB::transaction(function () use ($data, $organization, $invite): User {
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
                'nationality' => $data['nationality'] ?? null,
                'national_id' => $data['national_id'] ?? null,
                'passport_number' => $data['passport_number'] ?? null,
                'date_of_birth' => $data['date_of_birth'],
                'address_line' => $data['address_line'],
                'marketing_opt_in' => (bool) ($data['marketing_opt_in'] ?? false),
                'consent_version' => config('security.consent_version'),
                'consented_at' => now(),
                'district_id' => District::query()->where('slug', $data['district'])->value('id'),
            ]);
            $profile->forceFill(['organization_id' => $organization->id]);
            $profile->save();
            if ($invite !== null) {
                $this->invites->redeem($invite, $user);
            }
            $this->applications->openOnRegistration($user, $organization);

            return $user;
        });

        if ($photo !== null) {
            try {
                $this->photos->replaceVerification($user, $photo);
            } catch (Throwable $e) {
                // The account exists; staff can add the face photo from the admin panel.
                Log::error('Registration selfie could not be stored', ['exception_type' => $e::class]);
            }
        }

        $user->sendEmailVerificationNotification();
    }

    /**
     * The organization an invite link joins. An invite made for one email address only works for it;
     * an invite into a closed organization still works (that is what invites are for).
     */
    private static function invited(OrganizationInvite $invite, string $email): Organization
    {
        if ($invite->email !== null && $invite->email !== $email) {
            throw ValidationException::withMessages(['email' => 'This invite is for a different email address.']);
        }
        $organization = $invite->organization()->with('settings')->firstOrFail();
        if (! $organization->isActive()) {
            throw OrganizationInvites::invalid();
        }

        return $organization;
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
