"use client";

import { Button } from "@/admin/components/ui/Button";
import { Card } from "@/admin/components/ui/Card";
import { DataTable, subLine } from "@/admin/components/ui/DataTable";
import { Alert } from "@/admin/components/ui/Form";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { InviteLinkForm } from "@/admin/features/invites/InviteLinkForm";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { formatDateTime } from "@/admin/lib/format";
import { orgPath, useAction, useResource } from "./shared";

type InviteState = "pending" | "accepted" | "revoked" | "expired";

type Invite = {
  id: string;
  state: InviteState;
  email: string | null;
  name: string | null;
  card_number: string | null;
  expires_at: string;
  emailed_at: string | null;
  accepted_at: string | null;
  accepted_by: { id: string; email: string } | null;
  revoked_at: string | null;
  created_at: string;
};

const TONE = { pending: "warn", accepted: "good", revoked: "bad", expired: "neutral" } as const;

/** Single-use registration links into this organization. A link is shown once, right after it is made. */
export function InvitesTab({ id, name }: { id: string; name: string }) {
  const session = useAdminSession();
  const manage = can(session, "organizations.manage");
  const invites = useResource<Invite[]>(orgPath(id, "/invites"));
  const action = useAction();

  async function revoke(invite: Invite) {
    const label = invite.email ?? invite.name ?? "this invite";
    if (!window.confirm(`Revoke the invite for ${label}? The link will stop working.`)) return;
    const result = await action.run(
      () => adminApi.post(orgPath(id, `/invites/${invite.id}/revoke`)),
      "Invite revoked.",
    );
    if (result) invites.reload();
  }

  return (
    <div className="space-y-4">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}

      {manage && (
        <Card>
          <InviteLinkForm
            endpoint={orgPath(id, "/invites")}
            onCreated={invites.reload}
            intro={
              <>
                Each link registers one customer into {name}, even when public registration is
                closed. Add an email to make the link work only for that address and to send it by
                email. To reserve a specific card for the customer, make the link from the card on
                the Cards page instead.
              </>
            }
          />
        </Card>
      )}

      <DataTable
        rows={invites.data ?? []}
        rowKey={(i) => i.id}
        empty={invites.error || (invites.data ? "No invites yet." : "Loading…")}
        columns={[
          {
            header: "Invite",
            cell: (i) => (
              <div>
                <div className="font-medium">{i.email ?? i.name ?? "Open link"}</div>
                <span className={subLine}>
                  {[i.email ? i.name : null, i.emailed_at ? "Sent by email" : null]
                    .filter(Boolean)
                    .join(" · ")}
                </span>
              </div>
            ),
          },
          {
            header: "Card",
            cell: (i) => (i.card_number ? <span className="num">{i.card_number}</span> : "—"),
          },
          { header: "State", cell: (i) => <StatusBadge status={i.state} tone={TONE[i.state]} /> },
          {
            header: "Used by",
            cell: (i) =>
              i.accepted_by ? (
                <div>
                  <div>{i.accepted_by.email}</div>
                  <span className={subLine}>{formatDateTime(i.accepted_at)}</span>
                </div>
              ) : (
                "—"
              ),
          },
          { header: "Expires", cell: (i) => formatDateTime(i.expires_at) },
          { header: "Created", cell: (i) => formatDateTime(i.created_at) },
          {
            header: "",
            align: "right",
            cell: (i) =>
              manage && i.state === "pending" ? (
                <Button size="sm" variant="ghost" onClick={() => revoke(i)} disabled={action.busy}>
                  Revoke
                </Button>
              ) : null,
          },
        ]}
      />
    </div>
  );
}
