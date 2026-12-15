"use client";

import { useState, type FormEvent, type ReactNode } from "react";
import { Check, Copy, Link2 } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Field } from "@/admin/components/ui/Field";
import { Alert, CheckField } from "@/admin/components/ui/Form";
import { runAction } from "@/admin/lib/api/action-state";
import { adminApi } from "@/admin/lib/api/client";

type Created = { link: string; email: string | null; emailed_at: string | null };

/**
 * Creates a single-use registration link at `endpoint` (an organization's or a card's invites) and
 * shows it once, with a copy button. The API never returns the link again.
 */
export function InviteLinkForm({
  endpoint,
  intro,
  onCreated,
  stacked = false,
}: {
  endpoint: string;
  intro?: ReactNode;
  onCreated?: () => void;
  /** One field per row, for dialogs. */
  stacked?: boolean;
}) {
  const [email, setEmail] = useState("");
  const [who, setWho] = useState("");
  const [days, setDays] = useState(14);
  const [send, setSend] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [created, setCreated] = useState<{ link: string; emailedTo: string | null } | null>(null);
  const [copied, setCopied] = useState(false);

  async function create(e: FormEvent) {
    e.preventDefault();
    const address = email.trim();
    setBusy(true);
    setError("");
    const result = await runAction(() =>
      adminApi.post<{ data: Created }>(endpoint, {
        email: address || null,
        name: who.trim() || null,
        expires_in_days: days,
        send_email: Boolean(address) && send,
      }),
    );
    setBusy(false);
    if (!result.ok || !result.data) {
      const field = Object.values(result.fieldErrors ?? {})[0]?.[0];
      setError(field ?? result.error ?? "The link could not be created.");
      return;
    }
    setCreated({
      link: result.data.data.link,
      emailedTo: result.data.data.emailed_at ? result.data.data.email : null,
    });
    setCopied(false);
    setEmail("");
    setWho("");
    onCreated?.();
  }

  async function copy(link: string) {
    try {
      await navigator.clipboard.writeText(link);
      setCopied(true);
    } catch {
      setError("Could not copy automatically. Select the link and copy it.");
    }
  }

  const span = stacked ? "" : "sm:col-span-2";

  return (
    <div className="space-y-4">
      {intro && <Alert tone="info">{intro}</Alert>}
      {error && <Alert>{error}</Alert>}

      {created ? (
        <div className="space-y-2 rounded-xl border border-[var(--ac-line)] bg-[var(--ac-dim)] p-3">
          <p className="text-[13px] font-semibold text-[var(--tx-0)]">
            {created.emailedTo ? `Link emailed to ${created.emailedTo}. ` : ""}Copy the link now; it
            will not be shown again.
          </p>
          <div className="flex flex-wrap items-center gap-2">
            <input
              readOnly
              value={created.link}
              onFocus={(e) => e.target.select()}
              aria-label="Registration link"
              className="num min-w-0 flex-1 rounded-lg border border-[var(--line)] bg-[var(--bg-2)] px-3 py-2 text-xs text-[var(--tx-0)]"
            />
            <Button type="button" size="sm" variant="secondary" onClick={() => copy(created.link)}>
              {copied ? (
                <Check className="size-4" aria-hidden />
              ) : (
                <Copy className="size-4" aria-hidden />
              )}
              {copied ? "Copied" : "Copy"}
            </Button>
          </div>
          {!stacked && (
            <Button type="button" size="sm" variant="ghost" onClick={() => setCreated(null)}>
              Create another link
            </Button>
          )}
        </div>
      ) : (
        <form
          onSubmit={create}
          className={stacked ? "grid gap-3" : "grid items-end gap-3 sm:grid-cols-6"}
        >
          <div className={span}>
            <Field
              label="Email (optional)"
              type="email"
              value={email}
              placeholder="customer@example.com"
              hint={stacked ? "Only this address can use the link." : undefined}
              onChange={(e) => setEmail(e.target.value)}
            />
          </div>
          <div className={span}>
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
          {email.trim() !== "" && (
            <CheckField
              className={stacked ? "" : "sm:col-span-6 sm:order-last"}
              label="Email the link to this address"
              checked={send}
              onChange={(e) => setSend(e.target.checked)}
            />
          )}
          <Button type="submit" loading={busy}>
            <Link2 className="size-4" aria-hidden /> Create link
          </Button>
        </form>
      )}
    </div>
  );
}
