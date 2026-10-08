import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ActionPanel, type PanelAction } from "@/components/ui/ActionPanel";
import { PageHeader } from "@/components/ui/PageHeader";
import { StatusBadge } from "@/components/ui/StatusBadge";
import {
  deletePartnerAction,
  partnerStatusAction,
  updatePartnerAction,
} from "@/features/partners/actions";
import { PartnerForm } from "@/features/partners/PartnerForm";
import { PARTNER_TRANSITIONS, type Category, type PartnerRow } from "@/features/partners/types";
import { ApiError } from "@/lib/api/errors";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Partner" };

const LABELS: Record<string, string> = {
  active: "Publish / set active",
  inactive: "Set inactive",
  suspended: "Suspend",
};

export default async function PartnerPage({ params }: PageProps<"/partners/[id]">) {
  const session = await requirePermission("partners.view");
  const { id } = await params;

  let partner: PartnerRow;
  try {
    partner = (await adminApi.get<Item<PartnerRow>>(`/admin/partners/${encodeURIComponent(id)}`))
      .data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) notFound();
    throw error;
  }

  const reason = [{ name: "reason", label: "Reason (optional)" }];
  const actions: PanelAction[] = [];
  const canUpdate = can(session, "partners.update");

  if (canUpdate) {
    for (const next of PARTNER_TRANSITIONS[partner.status]) {
      actions.push({
        key: next,
        label: LABELS[next] ?? next,
        danger: next === "suspended",
        fields: reason,
        run: partnerStatusAction.bind(null, id, next),
      });
    }
  }
  if (can(session, "partners.delete") && partner.status !== "active") {
    actions.push({
      key: "delete",
      label: "Delete partner",
      danger: true,
      run: deletePartnerAction.bind(null, id),
    });
  }

  const categories = canUpdate
    ? (await adminApi.get<{ data: Category[] }>("/public/categories")).data
    : [];

  return (
    <section className="space-y-8">
      <div>
        <Link href="/partners" className="text-xs text-muted hover:text-foreground">
          ← All partners
        </Link>
        <PageHeader title={partner.business_name} />
        <p className="flex flex-wrap items-center gap-3 text-sm">
          <StatusBadge status={partner.status} />
          <span className="text-muted">/{partner.slug}</span>
          <Link
            href={`/offers?partner=${partner.id}`}
            prefetch={false}
            className="text-accent underline"
          >
            {partner.offers_count ?? 0} offers
          </Link>
          {can(session, "offers.create") && (
            <Link href={`/offers/new?partner=${partner.id}`} className="text-accent underline">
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
          <PartnerForm
            categories={categories}
            partner={partner}
            action={updatePartnerAction.bind(null, id)}
            submitLabel="Save changes"
          />
        </div>
      )}
    </section>
  );
}
