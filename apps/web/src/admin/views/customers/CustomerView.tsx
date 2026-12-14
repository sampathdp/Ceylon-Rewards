"use client";

import { BadgeCheck, Plus } from "lucide-react";
import { ActionPanel, type PanelAction } from "@/admin/components/ui/ActionPanel";
import { LinkButton } from "@/admin/components/ui/Button";
import { Card, Panel } from "@/admin/components/ui/Card";
import { BackLink, DetailGroups, StatStrip } from "@/admin/components/ui/Detail";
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
        description: "They cannot sign in or use their card until reinstated.",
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
    <section>
      <BackLink href="/customers">All customers</BackLink>
      <PageHeader
        title={name}
        description={
          <span className="flex flex-wrap items-center gap-2">
            <StatusBadge status={customer.status} />
            <span>{customer.email}</span>
          </span>
        }
        actions={
          <>
            <LinkButton
              href={`/memberships?q=${encodeURIComponent(customer.email)}`}
              prefetch={false}
              variant="secondary"
            >
              <BadgeCheck className="size-4" aria-hidden />
              Memberships
            </LinkButton>
            {can(session, "memberships.create") && customer.status === "active" && (
              <LinkButton href={`/memberships/new?customer=${customer.id}`}>
                <Plus className="size-4" aria-hidden />
                Create membership
              </LinkButton>
            )}
          </>
        }
      />

      <div className="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <Card className="space-y-6">
          <StatStrip
            items={[
              { label: "Status", value: <StatusBadge status={customer.status} /> },
              {
                label: "Last sign-in",
                value: (
                  <span className="text-[14px]">{formatDateTime(customer.last_login_at)}</span>
                ),
              },
              {
                label: "Joined",
                value: <span className="text-[14px]">{formatDateTime(customer.created_at)}</span>,
              },
            ]}
          />
          <div className="border-t border-[var(--line)] pt-5">
            <DetailGroups
              groups={[
                {
                  title: "Contact",
                  items: [
                    ["Email", customer.email],
                    [
                      "Email verified",
                      customer.email_verified ? (
                        <StatusBadge status="verified" tone="good" />
                      ) : (
                        <StatusBadge status="not verified" tone="warn" />
                      ),
                    ],
                    [
                      "Phone",
                      <span key="p" className="num">
                        {customer.phone ?? "—"}
                      </span>,
                    ],
                  ],
                },
                {
                  title: "Preferences",
                  items: [
                    ["Marketing emails", customer.marketing_opt_in ? "Opted in" : "Opted out"],
                    [
                      "Customer ID",
                      <code key="i" className="num text-xs">
                        {customer.id}
                      </code>,
                    ],
                  ],
                },
              ]}
            />
          </div>
        </Card>

        <Panel title="Account actions" sub="Changes are logged in the audit trail.">
          <ActionPanel actions={actions} empty="No account actions available." />
        </Panel>
      </div>
    </section>
  );
}
