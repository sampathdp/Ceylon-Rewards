<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Offers\Models\PartnerOffer;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateOfferRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $offer = $this->route('offer');

        return $user instanceof User && $offer instanceof PartnerOffer && $user->can('update', $offer);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:2', 'max:150'],
            'summary' => ['sometimes', 'nullable', 'string', 'max:300'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'cta_label' => ['sometimes', 'nullable', 'string', 'max:60'],
            'cta_url' => ['sometimes', 'nullable', 'string', 'max:255', 'url:http,https'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
            'is_featured' => ['sometimes', 'boolean'],
            'display_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** Rules that depend on the stored values too: the final window and the CTA pair must both be consistent. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $offer = $this->route('offer');
            if (! $offer instanceof PartnerOffer || $v->errors()->isNotEmpty()) {
                return;
            }

            $starts = $this->has('starts_at') ? Carbon::parse((string) $this->input('starts_at')) : $offer->starts_at;
            $endsInput = $this->has('ends_at') ? $this->input('ends_at') : $offer->ends_at;
            $ends = $endsInput === null ? null : Carbon::parse($endsInput);
            if ($ends !== null && ! $ends->greaterThan($starts)) {
                $v->errors()->add('ends_at', 'The end date must be after the start date.');
            }

            $label = $this->has('cta_label') ? $this->input('cta_label') : $offer->cta_label;
            $url = $this->has('cta_url') ? $this->input('cta_url') : $offer->cta_url;
            if (($label === null) !== ($url === null)) {
                $v->errors()->add('cta_label', 'The call-to-action label and URL must be set together.');
            }
        });
    }
}
