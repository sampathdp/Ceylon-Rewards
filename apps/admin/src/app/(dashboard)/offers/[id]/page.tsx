import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ActionPanel, type PanelAction } from "@/components/ui/ActionPanel";
import { PageHeader } from "@/components/ui/PageHeader";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { deleteOfferAction, offerStatusAction, updateOfferAction } from "@/features/offers/actions";
import { OfferForm } from "@/features/offers/OfferForm";
import { OFFER_TRANSITIONS, type OfferRow } from "@/features/offers/types";
import { ApiError } from "@/lib/api/errors";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Offer" };

const LABELS: Record<string, string> = {
  active: "Publish",
  paused: "Pause",
  expired: "End offer",
};

export default async function OfferPage({ params }: PageProps<"/offers/[id]">) {
  const session = await requirePermission("offers.view");
  const { id } = await params;

  let offer: OfferRow;
  try {
    offer = (await adminApi.get<Item<OfferRow>>(`/admin/offers/${encodeURIComponent(id)}`)).data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) notFound();
    throw error;
  }

  const reason = [{ name: "reason", label: "Reason (optional)" }];
  const canUpdate = can(session, "offers.update");
  const actions: PanelAction[] = [];

  if (canUpdate) {
    for (const next of OFFER_TRANSITIONS[offer.status]) {
      actions.push({
        key: next,
        label: offer.status === "paused" && next === "active" ? "Resume" : (LABELS[next] ?? next),
        danger: next === "expired",
        fields: reason,
        run: offerStatusAction.bind(null, id, next),
      });
    }
  }
  if (can(session, "offers.delete") && offer.status === "draft") {
    actions.push({
      key: "delete",
      label: "Delete draft",
      danger: true,
      run: deleteOfferAction.bind(null, id),
    });
  }

  return (
    <section className="space-y-8">
      <div>
        <Link href="/offers" className="text-xs text-muted hover:text-foreground">
          ← All offers
        </Link>
        <PageHeader title={offer.title} />
        <p className="flex flex-wrap items-center gap-3 text-sm">
          <StatusBadge status={offer.status} />
          {offer.partner && (
            <Link href={`/partners/${offer.partner.id}`} className="text-accent underline">
              {offer.partner.business_name}
            </Link>
          )}
        </p>
      </div>

      <div>
        <h2 className="mb-3 text-base font-semibold">Status</h2>
        <ActionPanel actions={actions} />
      </div>

      {canUpdate && (
        <div>
          <h2 className="mb-3 text-base font-semibold">Details</h2>
          <OfferForm
            action={updateOfferAction.bind(null, id)}
            submitLabel="Save changes"
            offer={offer}
          />
        </div>
      )}
    </section>
  );
}
