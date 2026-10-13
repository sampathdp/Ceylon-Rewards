"use client";

import { useSearchParams } from "next/navigation";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { MembershipForm } from "@/admin/features/memberships/MembershipForm";
import type { Plan } from "@/admin/features/memberships/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { formatMoney } from "@/admin/lib/format";

export function NewMembershipView() {
  const customer = useSearchParams().get("customer") ?? undefined;
  const plans = useAdminQuery<{ data: Plan[] }>("/public/membership-plans");

  return (
    <section>
      <PageHeader
        title="Create membership"
        description="Active memberships start now. Choose pending to record it and activate after payment."
      />
      <QueryBoundary query={plans}>
        {(result) => (
          <MembershipForm
            customerId={customer}
            plans={result.data.map((p) => ({
              value: p.id,
              label: `${p.name} · ${p.duration_months} months · ${formatMoney(p.price)}`,
            }))}
          />
        )}
      </QueryBoundary>
    </section>
  );
}
