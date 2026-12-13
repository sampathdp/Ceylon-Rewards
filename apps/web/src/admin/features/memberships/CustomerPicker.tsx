"use client";

import { useEffect, useState } from "react";
import { adminApi, query } from "@/admin/lib/api/client";
import type { Item, Page } from "@/admin/lib/api/types";
import type { CustomerRow } from "./types";
import { inputClass, labelClass } from "@/admin/components/ui/Field";

type Props = {
  /** Customer already chosen (from the customer page's "Create membership" link). */
  initialId?: string;
  error?: string;
};

const fullName = (c: CustomerRow) =>
  [c.first_name, c.last_name].filter(Boolean).join(" ") || c.email;

/**
 * Pick the customer by searching their email instead of typing a 26-character ID. The chosen
 * customer's ID is filled in through a hidden field, so the form still posts `customer_id`.
 */
export function CustomerPicker({ initialId, error }: Props) {
  const [chosen, setChosen] = useState<CustomerRow | null>(null);
  const [text, setText] = useState("");
  const [results, setResults] = useState<CustomerRow[]>([]);
  const [searching, setSearching] = useState(false);
  const [failed, setFailed] = useState(false);

  // Arrived from a customer page: show who that is.
  useEffect(() => {
    if (!initialId) return;
    let live = true;
    adminApi
      .get<Item<CustomerRow>>(`/admin/customers/${encodeURIComponent(initialId)}`)
      .then((r) => live && setChosen(r.data))
      .catch(() => live && setFailed(true));
    return () => {
      live = false;
    };
  }, [initialId]);

  // Search as they type (email starts with), after a short pause.
  useEffect(() => {
    const term = text.trim();
    if (term.length < 2) return;
    let live = true;
    const timer = setTimeout(() => {
      setSearching(true);
      adminApi
        .get<Page<CustomerRow>>(`/admin/customers${query({ q: term, status: "active" })}`)
        .then((r) => live && setResults(r.data.slice(0, 8)))
        .catch(() => live && setResults([]))
        .finally(() => live && setSearching(false));
    }, 250);
    return () => {
      live = false;
      clearTimeout(timer);
    };
  }, [text]);

  const shown = text.trim().length >= 2 ? results : [];

  return (
    <div className="space-y-1.5">
      <label htmlFor="customer_search" className={labelClass}>
        Customer
      </label>
      <input type="hidden" name="customer_id" value={chosen?.id ?? initialId ?? ""} />

      {chosen ? (
        <div className="flex items-center justify-between gap-3 rounded-lg border border-[var(--ac-line)] bg-[var(--ac-dim)] px-3 py-2.5 text-[13px]">
          <span className="flex min-w-0 items-center gap-3">
            <span className="grid size-8 shrink-0 place-items-center rounded-full bg-[var(--ac)] text-xs font-bold text-[var(--on-ac)]">
              {fullName(chosen).charAt(0).toUpperCase()}
            </span>
            <span className="min-w-0">
              <span className="block truncate font-semibold">{fullName(chosen)}</span>
              <span className="block truncate text-xs text-[var(--tx-2)]">{chosen.email}</span>
            </span>
          </span>
          <button
            type="button"
            onClick={() => {
              setChosen(null);
              setText("");
            }}
            className="rounded-md border border-[var(--line)] bg-[var(--bg-2)] px-2.5 py-1 text-xs font-semibold hover:bg-[var(--bg-3)]"
          >
            Change
          </button>
        </div>
      ) : (
        <>
          <input
            id="customer_search"
            type="search"
            autoComplete="off"
            value={text}
            onChange={(e) => setText(e.target.value)}
            placeholder="Start typing the customer's email"
            aria-invalid={error ? true : undefined}
            className={`${inputClass} ${error ? "border-[var(--bad)]" : "border-[var(--line)]"}`}
          />
          {shown.length > 0 && (
            <ul className="divide-y divide-[var(--line-soft)] overflow-hidden rounded-lg border border-[var(--line)] bg-[var(--bg-2)] text-[13px] shadow-[var(--sh-2)]">
              {shown.map((c) => (
                <li key={c.id}>
                  <button
                    type="button"
                    onClick={() => setChosen(c)}
                    className="block w-full px-3 py-2 text-left font-medium hover:bg-[var(--bg-3)]"
                  >
                    {fullName(c)}
                    <span className="block text-xs font-normal text-[var(--tx-2)]">
                      {c.email}
                      {c.phone ? ` · ${c.phone}` : ""}
                    </span>
                  </button>
                </li>
              ))}
            </ul>
          )}
          {text.trim().length >= 2 && !searching && shown.length === 0 && (
            <p className="text-xs text-[var(--tx-2)]">
              No active customer with that email. You can add one from the Customers page.
            </p>
          )}
          {failed && (
            <p className="text-xs text-red-400">Could not load that customer. Search for them.</p>
          )}
        </>
      )}
      {error && <p className="text-xs text-red-400">{error}</p>}
    </div>
  );
}
