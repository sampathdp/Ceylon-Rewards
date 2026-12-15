"use client";

import { useState, type FormEvent } from "react";
import { Check, Copy, Link2 } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Card } from "@/admin/components/ui/Card";
import { DataTable, subLine } from "@/admin/components/ui/DataTable";
import { Field } from "@/admin/components/ui/Field";
import { Alert, CheckField } from "@/admin/components/ui/Form";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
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
  const [email, setEmail] = useState("");
  const [who, setWho] = useState("");
  const [days, setDays] = useState(14);
  const [send, setSend] = useState(true);
  const [created, setCreated] = useState<{ link: string; email: string | null } | null>(null);
  const [copied, setCopied] = useState(false);

  async function create(e: FormEvent) {
    e.preventDefault();
    const address = email.trim();
    const result = await action.run(() =>
      adminApi.post<{ data: Invite & { link: string } }>(orgPath(id, "/invites"), {
        email: address || null,
        name: who.trim() || null,
        expires_in_days: days,
        send_email: Boolean(address) && send,
      }),
    );
    if (result) {
      setCreated({
        link: result.data.link,
        email: result.data.emailed_at ? result.data.email : null,
      });
      setCopied(false);
      setEmail("");
      setWho("");
      invites.reload();
    }
  }

  async function revoke(invite: Invite) {
    const label = invite.email ?? invite.name ?? "this invite";
    if (!window.confirm(`Revoke the invite for ${label}? The link will stop working.`)) return;
    const result = await action.run(
      () => adminApi.post(orgPath(id, `/invites/${invite.id}/revoke`)),
      "Invite revoked.",
    );
    if (result) invites.reload();
  }

  async function copy(link: string) {
    try {
      await navigator.clipboard.writeText(link);
      setCopied(true);
    } catch {
      action.setError("Could not copy automatically. Select the link and copy it.");
    }
  }

  return (
    <div className="space-y-4">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && <Alert tone="ok">{action.success}</Alert>}

      {manage && (
        <Card className="space-y-4">
          <Alert tone="info">
            Each link registers one customer into {name}, even when public registration is closed.
            Add an email to make the link work only for that address and to send it by email. The
            link is shown only once: copy it now, or revoke it and make a new one.
          </Alert>
          <form onSubmit={create} className="grid items-end gap-3 sm:grid-cols-6">
            <div className="sm:col-span-2">
              <Field
                label="Email (optional)"
                type="email"
                value={email}
                placeholder="customer@example.com"
                onChange={(e) => setEmail(e.target.value)}
              />
            </div>
            <div className="sm:col-span-2">
              <Field
                label="Name or note (optional)"
                value={who}
                maxLength={120}
                placeholder="Nimal Perera"
                onChange={(e) => setWho(e.target.value)}
              />
            </div>
            <Field
              label="Expires after (days)"
              type="number"
              min={1}
              max={90}
              value={days}
              onChange={(e) => setDays(Math.min(90, Math.max(1, Number(e.target.value) || 1)))}
            />
            <Button type="submit" loading={action.busy}>
              <Link2 className="size-4" aria-hidden /> Create link
            </Button>
            {email.trim() !== "" && (
              <CheckField
                className="sm:col-span-6"
                label="Email the link to this address"
                checked={send}
                onChange={(e) => setSend(e.target.checked)}
              />
            )}
          </form>

          {created && (
            <div className="space-y-2 rounded-xl border border-[var(--ac-line)] bg-[var(--ac-dim)] p-3">
              <p className="text-[13px] font-semibold text-[var(--tx-0)]">
                {created.email ? `Link emailed to ${created.email}. ` : ""}Copy the link now; it
                will not be shown again.
              </p>
              <div className="flex flex-wrap items-center gap-2">
                <input
                  readOnly
                  value={created.link}
                  onFocus={(e) => e.target.select()}
                  aria-label="Invite link"
                  className="num min-w-0 flex-1 rounded-lg border border-[var(--line)] bg-[var(--bg-2)] px-3 py-2 text-xs text-[var(--tx-0)]"
                />
                <Button
                  type="button"
                  size="sm"
                  variant="secondary"
                  onClick={() => copy(created.link)}
                >
                  {copied ? (
                    <Check className="size-4" aria-hidden />
                  ) : (
                    <Copy className="size-4" aria-hidden />
                  )}
                  {copied ? "Copied" : "Copy"}
                </Button>
              </div>
            </div>
          )}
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
