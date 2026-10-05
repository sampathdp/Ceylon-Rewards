<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin;

use App\Modules\Partners\Actions\ChangePartnerStatus;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Http\Requests\ChangePartnerStatusRequest;
use App\Modules\Partners\Http\Resources\PartnerAdminResource;
use App\Modules\Partners\Models\Partner;

final class PartnerStatusController
{
    public function update(ChangePartnerStatusRequest $request, Partner $partner, ChangePartnerStatus $change): PartnerAdminResource
    {
        $reason = $request->validated('reason');

        return new PartnerAdminResource(
            $change($partner, PartnerStatus::from($request->validated('status')), is_string($reason) ? $reason : null),
        );
    }
}
