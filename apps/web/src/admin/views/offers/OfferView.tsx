"use client";

import { Store } from "lucide-react";
import { LinkButton } from "@/admin/components/ui/Button";
import { Panel } from "@/admin/components/ui/Card";
import { BackLink } from "@/admin/components/ui/Detail";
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
          <section>
            <BackLink href="/offers">All offers</BackLink>
            <PageHeader
              title={row.title}
              description={
                <span className="flex flex-wrap items-center gap-2">
                  <StatusBadge status={row.status} />
                  {row.summary && <span>{row.summary}</span>}
                </span>
              }
              actions={
                row.partner && (
                  <LinkButton href={`/partners/${row.partner.id}`} variant="secondary">
                    <Store className="size-4" aria-hidden />
                    {row.partner.business_name}
                  </LinkButton>
                )
              }
            />

            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
              <div className="min-w-0 lg:order-1">
                {canUpdate ? (
                  <OfferForm
                    action={updateOfferAction.bind(null, id)}
                    submitLabel="Save changes"
                    offer={row}
                  />
                ) : (
                  <Panel title="Details">
                    <p className="text-[13px] text-[var(--tx-1)]">
                      {row.description ?? "No description."}
                    </p>
                  </Panel>
                )}
              </div>
              <Panel title="Status" sub="Publish, pause or end this offer." className="lg:order-2">
                <ActionPanel actions={actions} empty="No status changes available." />
              </Panel>
            </div>
          </section>
        );
      }}
    </QueryBoundary>
  );
}
