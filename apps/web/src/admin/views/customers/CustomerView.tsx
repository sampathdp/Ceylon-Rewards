"use client";

import Link from "@/admin/components/ui/Link";
import { ActionPanel, type PanelAction } from "@/admin/components/ui/ActionPanel";
import { DetailList } from "@/admin/components/ui/DetailList";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { customerSuspensionAction } from "@/admin/features/customers/actions";
import type { CustomerRow } from "@/admin/features/memberships/types";
import type { Item } from "@/admin/lib/api/types";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";
import { useSlug } from "@/lib/use-slug";

const reasonField = [{ name: "reason", label: "Reason (optional)" }];

export function CustomerView() {
  const id = useSlug();
  const result = useAdminQuery<Item<CustomerRow>>(`/admin/customers/${encodeURIComponent(id)}`);

  return (
    <QueryBoundary query={result} notFound="This customer does not exist.">
      {(item) => <CustomerDetail id={id} customer={item.data} />}
    </QueryBoundary>
  );
}

function CustomerDetail({ id, customer }: { id: string; customer: CustomerRow }) {
  const session = useAdminSession();

  const actions: PanelAction[] = [];
  if (can(session, "customers.suspend")) {
    if (customer.status === "active") {
      actions.push({
        key: "suspend",
        label: "Suspend customer",
        danger: true,
        fields: reasonField,
        run: customerSuspensionAction.bind(null, id, "suspend"),
      });
    } else if (customer.status === "suspended") {
      actions.push({
        key: "reinstate",
        label: "Reinstate customer",
        fields: reasonField,
        run: customerSuspensionAction.bind(null, id, "reinstate"),
      });
    }
  }

  const name =
    [customer.first_name, customer.last_name].filter(Boolean).join(" ") || customer.email;

  return (
    <section className="space-y-8">
      <div>
        <Link href="/customers" className="text-xs text-muted hover:text-foreground">
          ← All customers
        </Link>
        <PageHeader title={name} />
        <DetailList
          items={[
            ["Status", <StatusBadge key="s" status={customer.status} />],
            ["Email", `${customer.email}${customer.email_verified ? "" : " (not verified)"}`],
            ["Phone", customer.phone ?? "-"],
            ["Marketing emails", customer.marketing_opt_in ? "Opted in" : "Opted out"],
            ["Last sign-in", formatDateTime(customer.last_login_at)],
            ["Joined", formatDateTime(customer.created_at)],
          ]}
        />
      </div>

      <div className="flex flex-wrap gap-3 text-sm">
        <Link
          href={`/memberships?q=${encodeURIComponent(customer.email)}`}
          prefetch={false}
          className="text-accent underline"
        >
          View memberships
        </Link>
        {can(session, "memberships.create") && customer.status === "active" && (
          <Link href={`/memberships/new?customer=${customer.id}`} className="text-accent underline">
            Create membership
          </Link>
        )}
      </div>

      {actions.length > 0 && (
        <div>
          <h2 className="mb-3 text-base font-semibold">Account</h2>
          <ActionPanel actions={actions} />
        </div>
      )}
    </section>
  );
}
