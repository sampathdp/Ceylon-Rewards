<?php

declare(strict_types=1);

namespace App\Modules\Media\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum MediaVisibility: string
{
    use HasValues;

    case Public = 'public';
    case Private = 'private';
}
