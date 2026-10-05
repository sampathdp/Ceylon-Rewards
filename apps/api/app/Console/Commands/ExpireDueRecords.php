<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Agreements\Actions\ExpireDueAgreements;
use App\Modules\Content\Actions\ExpireBanners;
use App\Modules\Discounts\Actions\ExpireDiscounts;
use App\Modules\Membership\Actions\ExpireDueMemberships;
use App\Modules\Offers\Actions\ExpireOffers;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('records:expire')]
#[Description('Mark memberships, agreements, offers, discounts and banners past their end date as expired')]
class ExpireDueRecords extends Command
{
    public function handle(
        ExpireDueMemberships $memberships,
        ExpireDueAgreements $agreements,
        ExpireOffers $offers,
        ExpireDiscounts $discounts,
        ExpireBanners $banners,
    ): int {
        $this->components->twoColumnDetail('Memberships expired', (string) $memberships());
        $this->components->twoColumnDetail('Agreements expired', (string) $agreements());
        $this->components->twoColumnDetail('Offers expired', (string) $offers());
        $this->components->twoColumnDetail('Discounts expired', (string) $discounts());
        $this->components->twoColumnDetail('Banners expired', (string) $banners());

        return self::SUCCESS;
    }
}
