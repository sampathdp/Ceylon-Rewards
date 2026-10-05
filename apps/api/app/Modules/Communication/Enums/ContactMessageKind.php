<?php

declare(strict_types=1);

namespace App\Modules\Communication\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum ContactMessageKind: string
{
    use HasValues;

    case General = 'general';
    case PartnerEnquiry = 'partner_enquiry';
}
