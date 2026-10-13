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
      <div className="space-y-2 text-sm">
        <p>{notFound ?? "This item does not exist."}</p>
        <Link href="/" className="text-accent underline">
          Back to the dashboard
        </Link>
      </div>
    );
  }

  if (query.error) {
    return (
      <p
        role="alert"
        className="rounded-md border border-red-500/30 bg-red-500/10 p-3 text-sm text-red-300"
      >
        {query.error.message || "Could not load this page."}
      </p>
    );
  }

  if (query.data === undefined) {
    return (
      <p className="text-sm text-muted" aria-live="polite">
        Loading…
      </p>
    );
  }

  return <>{children(query.data)}</>;
}
