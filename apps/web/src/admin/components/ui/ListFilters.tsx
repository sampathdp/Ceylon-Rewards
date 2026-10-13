"use client";

import { useRouter } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { submitFilters } from "@/admin/lib/get-form";

type Props = {
  basePath: string;
  /** Status values offered as chips. */
  statuses?: readonly string[];
  current: Record<string, string | undefined>;
  searchPlaceholder?: string;
};

function href(basePath: string, params: Record<string, string | undefined>): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) if (value) search.set(key, value);
  const text = search.toString();
  return text ? `${basePath}?${text}` : basePath;
}

/** Status chips plus a search box, all expressed in the URL so lists stay linkable. */
export function ListFilters({ basePath, statuses = [], current, searchPlaceholder }: Props) {
  const router = useRouter();
  const chip = (active: boolean) =>
    `rounded-full border px-3 py-1 text-xs capitalize ${active ? "border-accent text-accent" : "border-border text-muted hover:text-foreground"}`;

  return (
    <div className="mb-4 space-y-3">
      {statuses.length > 0 && (
        <div className="flex flex-wrap gap-2">
          <Link
            href={href(basePath, { q: current.q })}
            prefetch={false}
            className={chip(!current.status)}
          >
            All
          </Link>
          {statuses.map((status) => (
            <Link
              key={status}
              href={href(basePath, { q: current.q, status })}
              prefetch={false}
              className={chip(current.status === status)}
            >
              {status}
            </Link>
          ))}
        </div>
      )}
      <form onSubmit={submitFilters(basePath, router.push)} className="flex max-w-md gap-2">
        {current.status && <input type="hidden" name="status" value={current.status} />}
        <label htmlFor="list-search" className="sr-only">
          Search
        </label>
        <input
          id="list-search"
          name="q"
          defaultValue={current.q}
          minLength={2}
          placeholder={searchPlaceholder ?? "Search"}
          className="w-full rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-accent"
        />
        <button type="submit" className="rounded-md border border-border bg-elevated px-3 text-sm">
          Search
        </button>
      </form>
    </div>
  );
}
