<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Requests;

use App\Modules\Cards\Actions\GenerateCardBatch;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Http\Requests\ApiFormRequest;

/** `organization` (public id) is the organization the cards are made for; omitted = the platform organization. */
class CreateCardBatchRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('batch', MembershipCard::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'organization' => ['nullable', 'string', 'size:26'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.GenerateCardBatch::MAX_QUANTITY],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** The target organization, limited to the ones the admin may work with (an unknown one is a 404). */
    public function organization(): Organization
    {
        $id = $this->validated('organization');
        if (! is_string($id)) {
            return Organization::platform();
        }
        /** @var User $actor */
        $actor = $this->user();

        return Organization::query()->accessibleTo($actor)->where('public_id', $id)->firstOrFail();
    }
}
