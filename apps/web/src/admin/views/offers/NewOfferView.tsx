"use client";

import { useSearchParams } from "next/navigation";
import { BackLink } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { createOfferAction } from "@/admin/features/offers/actions";
import { OfferForm } from "@/admin/features/offers/OfferForm";
import type { PartnerRow } from "@/admin/features/partners/types";
import type { Item } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";

export function NewOfferView() {
  const partner = useSearchParams().get("partner") ?? undefined;
  // A partner that does not exist (404) just leaves the partner field to be typed in.
  const found = useAdminQuery<Item<PartnerRow>>(
    partner ? `/admin/partners/${encodeURIComponent(partner)}` : null,
  );
  const waiting = partner !== undefined && found.loading;
  const partnerName = found.data?.data.business_name;

  return (
    <section>
      <BackLink href="/offers">All offers</BackLink>
      <PageHeader
        title="Add offer"
        description="New offers start as drafts. Publish them from the offer page."
      />
      {waiting ? (
        <div
          className="flex flex-col items-center gap-3 py-12 text-[13px] text-[var(--tx-2)]"
          aria-live="polite"
        >
          <span
            className="size-7 animate-spin rounded-full border-[3px] border-[var(--line)] border-t-[var(--ac)]"
            aria-hidden
          />
          Loading…
        </div>
      ) : (
        <OfferForm
          action={createOfferAction}
          submitLabel="Create offer"
          partnerId={partnerName ? partner : undefined}
          partnerName={partnerName}
        />
      )}
    </section>
  );
}
