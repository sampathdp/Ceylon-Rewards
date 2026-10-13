"use client";

import Link from "@/admin/components/ui/Link";
import { ActionPanel, type PanelAction } from "@/admin/components/ui/ActionPanel";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import {
  deleteOfferAction,
  offerStatusAction,
  updateOfferAction,
} from "@/admin/features/offers/actions";
import { OfferForm } from "@/admin/features/offers/OfferForm";
import { OFFER_TRANSITIONS, type OfferRow } from "@/admin/features/offers/types";
import type { Item } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { useSlug } from "@/lib/use-slug";

const LABELS: Record<string, string> = {
  active: "Publish",
  paused: "Pause",
  expired: "End offer",
};

export function OfferView() {
  const id = useSlug();
  const session = useAdminSession();
  const canUpdate = can(session, "offers.update");
  const offer = useAdminQuery<Item<OfferRow>>(
    id ? `/admin/offers/${encodeURIComponent(id)}` : null,
  );

  return (
    <QueryBoundary query={offer} notFound="This offer does not exist.">
      {(result) => {
        const row = result.data;
        const reason = [{ name: "reason", label: "Reason (optional)" }];
        const actions: PanelAction[] = [];

        if (canUpdate) {
          for (const next of OFFER_TRANSITIONS[row.status]) {
            actions.push({
              key: next,
              label:
                row.status === "paused" && next === "active" ? "Resume" : (LABELS[next] ?? next),
              danger: next === "expired",
              fields: reason,
              run: offerStatusAction.bind(null, id, next),
            });
          }
        }
        if (can(session, "offers.delete") && row.status === "draft") {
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
              <PageHeader title={row.title} />
              <p className="flex flex-wrap items-center gap-3 text-sm">
                <StatusBadge status={row.status} />
                {row.partner && (
                  <Link href={`/partners/${row.partner.id}`} className="text-accent underline">
                    {row.partner.business_name}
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
                  offer={row}
                />
              </div>
            )}
          </section>
        );
      }}
    </QueryBoundary>
  );
}
