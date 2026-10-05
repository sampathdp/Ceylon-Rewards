<?php

declare(strict_types=1);

namespace App\Modules\Offers\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum OfferMediaRole: string
{
    use HasValues;

    case Cover = 'cover';
    case Gallery = 'gallery';
}
