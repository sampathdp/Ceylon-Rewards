"use client";

import { useSearchParams } from "next/navigation";
import { BackLink } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { BatchForm } from "@/admin/features/cards/BatchForm";
import type { CardBatchOrganization } from "@/admin/features/cards/types";
import type { Page } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";

/** Mirrors GenerateCardBatch::MAX_QUANTITY in the API, which enforces it. */
const MAX_QUANTITY = 100_000;

export function NewCardBatchView() {
  const session = useAdminSession();
  const preselected = useSearchParams().get("organization") ?? undefined;
  // Without the organization list the API falls back to the platform organization.
  const canList = can(session, "organizations.view");
  const orgs = useAdminQuery<Page<CardBatchOrganization>>(
    canList ? "/admin/organizations?status=active&per_page=100" : null,
  );
  // A null path reports loading forever, so only wait when the list is actually being fetched.
  const waiting = canList && orgs.loading && orgs.data === undefined;

  return (
    <section>
      <BackLink href="/card-batches">Card batches</BackLink>
      <PageHeader
        title="Generate card batch"
        description="Creates unassigned physical cards with their QR and NFC addresses and a registration link for each card."
      />
      {!waiting && (
        <BatchForm
          key={orgs.data ? "orgs" : "platform"}
          maxQuantity={MAX_QUANTITY}
          organizations={orgs.data?.data ?? []}
          defaultOrganization={preselected}
        />
      )}
    </section>
  );
}
