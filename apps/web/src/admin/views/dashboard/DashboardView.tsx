"use client";

import Link from "@/admin/components/ui/Link";
import { PageHeader } from "@/admin/components/ui/PageHeader";
import { QueryBoundary } from "@/admin/components/ui/QueryBoundary";
import { useAdminQuery } from "@/admin/lib/api/use-query";
import type { Item } from "@/admin/lib/api/types";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import type { Permission } from "@/admin/lib/auth/permissions";

type Dashboard = {
  customers: { total: number; suspended: number };
  memberships: {
    active: number;
    pending: number;
    suspended: number;
    expiring_soon: number;
    expiring_window_days: number;
  };
  cards: { total: number; by_status: Record<string, number> };
  partners: { active: number; draft: number };
  offers: { active: number; draft: number };
  verifications: { last_24h: number; last_7d: number; valid_last_7d: number };
};

/** Date (YYYY-MM-DD) the given number of days from now, for the list filter behind a tile. */
function expiryCutoff(days: number): string {
  return new Date(Date.now() + days * 86_400_000).toISOString().slice(0, 10);
}

type Tile = { label: string; value: number; href: string; permission: Permission; note?: string };

function TileCard({ tile }: { tile: Tile }) {
  return (
    <Link
      href={tile.href}
      prefetch={false}
      className="rounded-lg border border-border bg-surface p-4 transition hover:border-accent"
    >
      <p className="text-xs text-muted">{tile.label}</p>
      <p className="mt-1 text-2xl font-semibold tabular-nums">
        {tile.value.toLocaleString("en-LK")}
      </p>
      {tile.note && <p className="mt-1 text-xs text-muted">{tile.note}</p>}
    </Link>
  );
}

function Group({ title, tiles }: { title: string; tiles: Tile[] }) {
  if (tiles.length === 0) return null;
  return (
    <div>
      <h2 className="mb-3 text-sm font-semibold uppercase tracking-wide text-muted">{title}</h2>
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        {tiles.map((tile) => (
          <TileCard key={tile.label} tile={tile} />
        ))}
      </div>
    </div>
  );
}

export function DashboardView() {
  const session = useAdminSession();
  const query = useAdminQuery<Item<Dashboard>>("/admin/dashboard");

  return (
    <section className="space-y-8">
      <PageHeader title="Dashboard" description="What needs attention, then the totals." />
      <QueryBoundary query={query}>
        {(result) => <DashboardTiles d={result.data} session={session} />}
      </QueryBoundary>
    </section>
  );
}

function DashboardTiles({
  d,
  session,
}: {
  d: Dashboard;
  session: ReturnType<typeof useAdminSession>;
}) {
  const visible = (tiles: Tile[]) => tiles.filter((t) => can(session, t.permission));

  const attention = visible(
    [
      {
        label: "Memberships expiring soon",
        value: d.memberships.expiring_soon,
        href: `/memberships?status=active&expires_before=${expiryCutoff(d.memberships.expiring_window_days)}`,
        permission: "memberships.view" as const,
        note: `Within ${d.memberships.expiring_window_days} days`,
      },
      {
        label: "Pending memberships",
        value: d.memberships.pending,
        href: "/memberships?status=pending",
        permission: "memberships.view" as const,
        note: "Waiting for activation",
      },
      {
        label: "Blocked cards",
        value: d.cards.by_status.blocked ?? 0,
        href: "/cards?status=blocked",
        permission: "cards.view" as const,
      },
      {
        label: "Draft offers",
        value: d.offers.draft,
        href: "/offers?status=draft",
        permission: "offers.view" as const,
        note: "Not yet published",
      },
      {
        label: "Draft partners",
        value: d.partners.draft,
        href: "/partners?status=draft",
        permission: "partners.view" as const,
      },
    ].filter((t) => t.value > 0),
  );

  return (
    <div className="space-y-8">
      {attention.length > 0 ? (
        <Group title="Needs attention" tiles={attention} />
      ) : (
        <p className="rounded-lg border border-border bg-surface p-4 text-sm text-muted">
          Nothing needs attention right now.
        </p>
      )}

      <Group
        title="Members"
        tiles={visible([
          {
            label: "Customers",
            value: d.customers.total,
            href: "/customers",
            permission: "customers.view",
            note: `${d.customers.suspended} suspended`,
          },
          {
            label: "Active memberships",
            value: d.memberships.active,
            href: "/memberships?status=active",
            permission: "memberships.view",
            note: `${d.memberships.suspended} suspended`,
          },
          {
            label: "Cards",
            value: d.cards.total,
            href: "/cards",
            permission: "cards.view",
            note: `${d.cards.by_status.unassigned ?? 0} unassigned · ${d.cards.by_status.active ?? 0} active`,
          },
        ])}
      />
      <Group
        title="Network"
        tiles={visible([
          {
            label: "Active partners",
            value: d.partners.active,
            href: "/partners?status=active",
            permission: "partners.view",
          },
          {
            label: "Active offers",
            value: d.offers.active,
            href: "/offers?status=active",
            permission: "offers.view",
          },
        ])}
      />
      <Group
        title="Card scans"
        tiles={visible([
          {
            label: "Last 24 hours",
            value: d.verifications.last_24h,
            href: "/verification-logs",
            permission: "verification-logs.view",
          },
          {
            label: "Last 7 days",
            value: d.verifications.last_7d,
            href: "/verification-logs",
            permission: "verification-logs.view",
            note: `${d.verifications.valid_last_7d} valid`,
          },
        ])}
      />
    </div>
  );
}
