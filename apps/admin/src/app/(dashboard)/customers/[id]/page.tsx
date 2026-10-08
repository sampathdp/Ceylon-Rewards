import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ActionPanel, type PanelAction } from "@/components/ui/ActionPanel";
import { DetailList } from "@/components/ui/DetailList";
import { PageHeader } from "@/components/ui/PageHeader";
import { StatusBadge } from "@/components/ui/StatusBadge";
import { customerSuspensionAction } from "@/features/customers/actions";
import type { CustomerRow } from "@/features/memberships/types";
import { ApiError } from "@/lib/api/errors";
import { adminApi } from "@/lib/api/server";
import type { Item } from "@/lib/api/types";
import { can, requirePermission } from "@/lib/auth/session";
import { formatDateTime } from "@/lib/format";

export const metadata: Metadata = { title: "Customer" };

const reasonField = [{ name: "reason", label: "Reason (optional)" }];

export default async function CustomerPage({ params }: PageProps<"/customers/[id]">) {
  const session = await requirePermission("customers.view");
  const { id } = await params;

  let customer: CustomerRow;
  try {
    customer = (await adminApi.get<Item<CustomerRow>>(`/admin/customers/${encodeURIComponent(id)}`))
      .data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) notFound();
    throw error;
  }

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
