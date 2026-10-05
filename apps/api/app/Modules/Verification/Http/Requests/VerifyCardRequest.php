<?php

declare(strict_types=1);

namespace App\Modules\Verification\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * A scan. Public and anonymous, so it accepts almost nothing: a token and which way
 * it arrived. The token is a string of bounded length and is NOT checked for format
 * here: a malformed token is a normal "invalid" verdict (and a logged attempt), not a
 * validation error, so probing cannot tell malformed from unknown by status code.
 */
class VerifyCardRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:200'],
            // Manual entry is not offered publicly; only the two ways a card is presented.
            'via' => ['sometimes', 'string', Rule::in(['qr', 'nfc'])],
        ];
    }
}
