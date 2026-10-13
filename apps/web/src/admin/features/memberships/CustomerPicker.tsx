"use client";

import { useEffect, useState } from "react";
import { adminApi, query } from "@/admin/lib/api/client";
import type { Item, Page } from "@/admin/lib/api/types";
import type { CustomerRow } from "./types";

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
      <label htmlFor="customer_search" className="block text-sm font-medium">
        Customer
      </label>
      <input type="hidden" name="customer_id" value={chosen?.id ?? initialId ?? ""} />

      {chosen ? (
        <div className="flex items-center justify-between gap-3 rounded-md border border-border bg-background px-3 py-2 text-sm">
          <span>
            {fullName(chosen)}
            <span className="block text-xs text-muted">{chosen.email}</span>
          </span>
          <button
            type="button"
            onClick={() => {
              setChosen(null);
              setText("");
            }}
            className="text-xs text-accent underline"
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
            className={`w-full rounded-md border bg-background px-3 py-2 text-sm outline-none transition placeholder:text-muted focus:border-accent ${error ? "border-red-500/60" : "border-border"}`}
          />
          {shown.length > 0 && (
            <ul className="divide-y divide-border overflow-hidden rounded-md border border-border bg-surface text-sm">
              {shown.map((c) => (
                <li key={c.id}>
                  <button
                    type="button"
                    onClick={() => setChosen(c)}
                    className="block w-full px-3 py-2 text-left hover:bg-elevated"
                  >
                    {fullName(c)}
                    <span className="block text-xs text-muted">
                      {c.email}
                      {c.phone ? ` · ${c.phone}` : ""}
                    </span>
                  </button>
                </li>
              ))}
            </ul>
          )}
          {text.trim().length >= 2 && !searching && shown.length === 0 && (
            <p className="text-xs text-muted">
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
