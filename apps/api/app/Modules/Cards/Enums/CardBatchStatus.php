<?php

declare(strict_types=1);

namespace App\Modules\Cards\Enums;

use App\Shared\Enums\Concerns\HasValues;

/** Where a production run is: generated here, sent to the manufacturer, made, received, finished. */
enum CardBatchStatus: string
{
    use HasValues;

    case Generated = 'generated';
    case Exported = 'exported';
    case Production = 'production';
    case Received = 'received';
    case Completed = 'completed';
}
