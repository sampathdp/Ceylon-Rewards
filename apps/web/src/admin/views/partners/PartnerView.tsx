"use client";

import Link from "@/admin/components/ui/Link";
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

        if (canUpdate) {
          for (const next of PARTNER_TRANSITIONS[row.status]) {
            actions.push({
              key: next,
              label: LABELS[next] ?? next,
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
          <section className="space-y-8">
            <div>
              <Link href="/partners" className="text-xs text-muted hover:text-foreground">
                ← All partners
              </Link>
              <PageHeader title={row.business_name} />
              <p className="flex flex-wrap items-center gap-3 text-sm">
                <StatusBadge status={row.status} />
                <span className="text-muted">/{row.slug}</span>
                <Link
                  href={`/offers?partner=${row.id}`}
                  prefetch={false}
                  className="text-accent underline"
                >
                  {row.offers_count ?? 0} offers
                </Link>
                {can(session, "offers.create") && (
                  <Link href={`/offers/new?partner=${row.id}`} className="text-accent underline">
                    Add offer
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
                <h2 className="mb-3 text-base font-semibold">Profile</h2>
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
              </div>
            )}
          </section>
        );
      }}
    </QueryBoundary>
  );
}
