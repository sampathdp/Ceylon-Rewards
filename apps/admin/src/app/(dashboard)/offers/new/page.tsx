import type { Metadata } from "next";
import { PageHeader } from "@/components/ui/PageHeader";
import { createOfferAction } from "@/features/offers/actions";
import { OfferForm } from "@/features/offers/OfferForm";
import type { PartnerRow } from "@/features/partners/types";
import { ApiError } from "@/lib/api/errors";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { requirePermission } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Add offer" };

export default async function NewOfferPage({
  searchParams,
}: {
  searchParams: Promise<{ partner?: string }>;
}) {
  await requirePermission("offers.create");
  const { partner } = await searchParams;

  let partnerName: string | undefined;
  if (partner) {
    try {
      partnerName = (
        await adminApi.get<Item<PartnerRow>>(`/admin/partners/${encodeURIComponent(partner)}`)
      ).data.business_name;
    } catch (error) {
      if (!(error instanceof ApiError && error.status === 404)) throw error;
    }
  }

  return (
    <section>
      <PageHeader
        title="Add offer"
        description="New offers start as drafts. Publish them from the offer page."
      />
      <OfferForm
        action={createOfferAction}
        submitLabel="Create offer"
        partnerId={partnerName ? partner : undefined}
        partnerName={partnerName}
      />
    </section>
  );
}
