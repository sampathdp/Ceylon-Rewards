<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Resources;

use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in admin as the admin app needs it: identity plus the abilities used
 * to decide which navigation to show. (Hiding UI is cosmetic; the API enforces.)
 *
 * @mixin User
 */
class AdminSelfResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'type' => 'admin',
            'email' => $this->email,
            'name' => $this->adminProfile?->display_name,
            'abilities' => $this->abilities(),
        ];
    }
}
