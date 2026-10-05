<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum SectionType: string
{
    use HasValues;

    case Hero = 'hero';
    case Text = 'text';
    case Cta = 'cta';
    case Gallery = 'gallery';
}
