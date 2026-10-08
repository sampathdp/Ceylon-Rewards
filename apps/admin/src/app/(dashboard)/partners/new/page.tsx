import type { Metadata } from "next";
import { PageHeader } from "@/components/ui/PageHeader";
import { createPartnerAction } from "@/features/partners/actions";
import { PartnerForm } from "@/features/partners/PartnerForm";
import type { Category } from "@/features/partners/types";
import { adminApi } from "@/lib/api/server";
import { requirePermission } from "@/lib/auth/session";

export const metadata: Metadata = { title: "Add partner" };

export default async function NewPartnerPage() {
  await requirePermission("partners.create");
  const categories = await adminApi.get<{ data: Category[] }>("/public/categories");

  return (
    <section>
      <PageHeader
        title="Add partner"
        description="New partners start as drafts and are published separately."
      />
      <PartnerForm
        categories={categories.data}
        action={createPartnerAction}
        submitLabel="Create partner"
      />
    </section>
  );
}
