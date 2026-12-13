"use client";

import { BackLink } from "@/admin/components/ui/Detail";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { createPartnerAction } from "@/admin/features/partners/actions";
import { PartnerForm } from "@/admin/features/partners/PartnerForm";
import type { Category } from "@/admin/features/partners/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";

export function NewPartnerView() {
  const categories = useAdminQuery<{ data: Category[] }>("/public/categories");

  return (
    <section>
      <BackLink href="/partners">All partners</BackLink>
      <PageHeader
        title="Add partner"
        description="New partners start as drafts and are published separately."
      />
      <QueryBoundary query={categories}>
        {(list) => (
          <PartnerForm
            categories={list.data}
            action={createPartnerAction}
            submitLabel="Create partner"
          />
        )}
      </QueryBoundary>
    </section>
  );
}
