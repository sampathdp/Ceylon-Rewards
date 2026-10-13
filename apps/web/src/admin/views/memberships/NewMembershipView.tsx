"use client";

import { useSearchParams } from "next/navigation";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { MembershipForm } from "@/admin/features/memberships/MembershipForm";
import type { CardSummary } from "@/admin/features/cards/types";
import type { Plan } from "@/admin/features/memberships/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { formatMoney } from "@/admin/lib/format";

/** How many cards are left in stock. Quietly absent for an admin who cannot see cards. */
function StockNotice() {
  const summary = useAdminQuery<{ data: CardSummary }>("/admin/cards/summary");
  const left = summary.data?.data.by_status.unassigned;
  if (left === undefined) return null;

  return left > 0 ? (
    <p className="mb-4 text-sm text-muted">
      {left} unassigned {left === 1 ? "card" : "cards"} in stock. An active membership gets the next
      one automatically.
    </p>
  ) : (
    <p
      role="status"
      className="mb-4 max-w-xl rounded-md border border-amber-500/30 bg-amber-500/10 p-3 text-sm text-amber-200"
    >
      There are no unassigned cards in stock. The membership will be created without a card;
      generate a card batch and assign one afterwards.
    </p>
  );
}

export function NewMembershipView() {
  const customer = useSearchParams().get("customer") ?? undefined;
  const plans = useAdminQuery<{ data: Plan[] }>("/public/membership-plans");

  return (
    <section>
      <PageHeader
        title="Create membership"
        description="Active memberships start now and get the next unassigned card. Choose pending to record it and activate after payment."
      />
      <StockNotice />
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
