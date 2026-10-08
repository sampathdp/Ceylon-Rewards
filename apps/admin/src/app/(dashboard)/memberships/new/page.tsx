import type { Metadata } from "next";
import { PageHeader } from "@/components/ui/PageHeader";
import { MembershipForm } from "@/features/memberships/MembershipForm";
import type { Plan } from "@/features/memberships/types";
import { adminApi } from "@/lib/api/server";
import { requirePermission } from "@/lib/auth/session";
import { formatMoney } from "@/lib/format";

export const metadata: Metadata = { title: "Create membership" };

export default async function NewMembershipPage({
  searchParams,
}: {
  searchParams: Promise<{ customer?: string }>;
}) {
  await requirePermission("memberships.create");
  const { customer } = await searchParams;
  const plans = await adminApi.get<{ data: Plan[] }>("/public/membership-plans");

  return (
    <section>
      <PageHeader
        title="Create membership"
        description="Active memberships start now. Choose pending to record it and activate after payment."
      />
      <MembershipForm
        customerId={customer}
        plans={plans.data.map((p) => ({
          value: p.id,
          label: `${p.name} · ${p.duration_months} months · ${formatMoney(p.price)}`,
        }))}
      />
    </section>
  );
}
