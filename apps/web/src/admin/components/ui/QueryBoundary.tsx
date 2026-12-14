"use client";

import type { ReactNode } from "react";
import Link from "@/admin/components/ui/Link";
import type { Query } from "@/admin/lib/api/use-query";

type Props<T> = {
  query: Query<T>;
  /** Rendered once the data has arrived. */
  children: (data: T) => ReactNode;
  /** What "not found" says, for detail pages (a 404 from the API). */
  notFound?: ReactNode;
};

/**
 * The loading, not-found and failure states of a page, in one place, so every page treats them
 * the same way. A 403 or 5xx is shown as a failure, never disguised as an empty page.
 */
export function QueryBoundary<T>({ query, children, notFound }: Props<T>) {
  if (query.notFound) {
    return (
      <div className="flex flex-col items-center gap-3 py-14 text-center text-[13px] text-[var(--tx-2)]">
        <p className="text-base font-semibold text-[var(--tx-0)]">
          {notFound ?? "This item does not exist."}
        </p>
        <Link
          href="/"
          className="rounded-lg border border-[var(--line)] bg-[var(--bg-2)] px-3.5 py-2 text-[13px] font-semibold text-[var(--tx-0)] hover:bg-[var(--bg-3)]"
        >
          Back to the dashboard
        </Link>
      </div>
    );
  }

  if (query.error) {
    return (
      <p
        role="alert"
        className="rounded-lg border border-[var(--bad)] bg-[var(--bad-dim)] px-3 py-2 text-[12.5px] text-[var(--bad)]"
      >
        {query.error.message || "Could not load this page."}
      </p>
    );
  }

  if (query.data === undefined) {
    return (
      <div
        className="flex flex-col items-center justify-center gap-3 py-12 text-[13px] text-[var(--tx-2)]"
        aria-live="polite"
      >
        <span
          className="size-7 animate-spin rounded-full border-[3px] border-[var(--line)] border-t-[var(--ac)]"
          aria-hidden
        />
        Loading…
      </div>
    );
  }

  return <>{children(query.data)}</>;
}
