<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Geography\Models\District;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Models\Organization;
use Database\Factories\CustomerProfileFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $date_of_birth
 * @property bool $marketing_opt_in
 * @property Carbon|null $consented_at
 * @property int|null $organization_id
 * @property int|null $photo_media_file_id
 * @property int|null $verification_photo_media_file_id
 */
#[UseFactory(CustomerProfileFactory::class)]
class CustomerProfile extends Model
{
    /** @use HasFactory<CustomerProfileFactory> */
    use HasFactory;

    protected $table = 'customer_profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    /** @var array<string, mixed> */
    protected $attributes = [
        'user_type' => 'customer',
    ];

    /** @var list<string> */
    protected $fillable = ['first_name', 'last_name', 'nationality', 'national_id', 'passport_number', 'date_of_birth', 'address_line', 'district_id', 'photo_media_file_id', 'verification_photo_media_file_id', 'marketing_opt_in', 'consent_version', 'consented_at'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'marketing_opt_in' => 'boolean',
            'consented_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'photo_media_file_id');
    }

    /**
     * The live selfie from registration (or the face photo staff add): proof of who holds the card,
     * shown when it is scanned. Separate from `photo`, the optional picture the member chooses.
     *
     * @return BelongsTo<MediaFile, $this>
     */
    public function verificationPhoto(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'verification_photo_media_file_id');
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'customer_id', 'user_id');
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
