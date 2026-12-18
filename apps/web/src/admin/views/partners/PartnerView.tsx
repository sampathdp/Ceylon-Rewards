"use client";

import { Plus, Tag } from "lucide-react";
import { LinkButton } from "@/admin/components/ui/Button";
import { Panel } from "@/admin/components/ui/Card";
import { BackLink, DetailGroups } from "@/admin/components/ui/Detail";
import { ActionPanel, type PanelAction } from "@/admin/components/ui/ActionPanel";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import {
  deletePartnerAction,
  partnerStatusAction,
  updatePartnerAction,
} from "@/admin/features/partners/actions";
import { PartnerForm } from "@/admin/features/partners/PartnerForm";
import {
  PARTNER_TRANSITIONS,
  type Category,
  type PartnerRow,
} from "@/admin/features/partners/types";
import type { Item } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { useSlug } from "@/lib/use-slug";

const LABELS: Record<string, string> = {
  active: "Publish / set active",
  inactive: "Set inactive",
  suspended: "Suspend",
};

export function PartnerView() {
  const id = useSlug();
  const session = useAdminSession();
  const canUpdate = can(session, "partners.update");
  const partner = useAdminQuery<Item<PartnerRow>>(
    id ? `/admin/partners/${encodeURIComponent(id)}` : null,
  );
  // Only needed to pre-fill the profile form.
  const categories = useAdminQuery<{ data: Category[] }>(canUpdate ? "/public/categories" : null);

  return (
    <QueryBoundary query={partner} notFound="This partner does not exist.">
      {(result) => {
        const row = result.data;
        const reason = [{ name: "reason", label: "Reason (optional)" }];
        const actions: PanelAction[] = [];

        const pending = row.source === "self" && row.status === "draft";
        if (canUpdate) {
          for (const next of PARTNER_TRANSITIONS[row.status]) {
            actions.push({
              key: next,
              label: pending && next === "active" ? "Approve and publish" : (LABELS[next] ?? next),
              danger: next === "suspended",
              fields: reason,
              run: partnerStatusAction.bind(null, id, next),
            });
          }
        }
        if (can(session, "partners.delete") && row.status !== "active") {
          actions.push({
            key: "delete",
            label: "Delete partner",
            danger: true,
            run: deletePartnerAction.bind(null, id),
          });
        }

        return (
          <section>
            <BackLink href="/partners">All partners</BackLink>
            <PageHeader
              title={row.business_name}
              description={
                <span className="flex flex-wrap items-center gap-2">
                  <StatusBadge status={row.status} />
                  <span className="num">/{row.slug}</span>
                </span>
              }
              actions={
                <>
                  <LinkButton
                    href={`/offers?partner=${row.id}`}
                    prefetch={false}
                    variant="secondary"
                  >
                    <Tag className="size-4" aria-hidden />
                    {row.offers_count ?? 0} offers
                  </LinkButton>
                  {can(session, "offers.create") && (
                    <LinkButton href={`/offers/new?partner=${row.id}`}>
                      <Plus className="size-4" aria-hidden />
                      Add offer
                    </LinkButton>
                  )}
                </>
              }
            />

            <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
              <div className="min-w-0">
                {canUpdate ? (
                  <QueryBoundary query={categories}>
                    {(list) => (
                      <PartnerForm
                        categories={list.data}
                        partner={row}
                        action={updatePartnerAction.bind(null, id)}
                        submitLabel="Save changes"
                      />
                    )}
                  </QueryBoundary>
                ) : (
                  <Panel title="Profile">
                    <DetailGroups
                      groups={[
                        {
                          title: "Business",
                          items: [
                            ["Legal name", row.legal_name ?? "—"],
                            ["Website", row.website_url ?? "—"],
                            ["Featured", row.is_featured ? "Yes" : "No"],
                          ],
                        },
                      ]}
                    />
                  </Panel>
                )}
              </div>
              <Panel
                title="Status"
                sub={
                  pending
                    ? `Submitted by ${row.owners?.map((o) => `${o.name ?? "owner"} (${o.email})`).join(", ") ?? "the owner"}. Approving publishes it and notifies them.`
                    : "Publish, pause or suspend this partner."
                }
              >
                <ActionPanel actions={actions} empty="No status changes available." />
              </Panel>
            </div>
          </section>
        );
      }}
    </QueryBoundary>
  );
}
