"use client";

import { useRouter } from "next/navigation";
import { Search, X } from "lucide-react";
import Link from "@/admin/components/ui/Link";
import { inputClass } from "@/admin/components/ui/Field";
import { submitFilters } from "@/admin/lib/get-form";

type Params = Record<string, string | undefined>;

type Props = {
  basePath: string;
  /** Status values offered as chips. */
  statuses?: readonly string[];
  /** Optional count shown on each status chip. */
  counts?: Record<string, number>;
  current: Params;
  /** Filters that chips and search keep (e.g. the partner or batch the list is narrowed to). */
  keep?: Params;
  /** Show the search box (default true). */
  search?: boolean;
  searchPlaceholder?: string;
};

function href(basePath: string, params: Params): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) if (value) search.set(key, value);
  const text = search.toString();
  return text ? `${basePath}?${text}` : basePath;
}

const chip = (active: boolean) =>
  `inline-flex min-h-8 items-center gap-1.5 rounded-lg border px-2.5 text-[12.5px] font-semibold capitalize transition-colors ${
    active
      ? "border-[var(--ac-line)] bg-[var(--ac-dim)] text-[var(--ac-bright)]"
      : "border-[var(--line-soft)] text-[var(--tx-1)] hover:bg-[var(--bg-2)] hover:text-[var(--tx-0)]"
  }`;

/** Filter card: status chips on the left, search on the right, all in the URL so lists stay linkable. */
export function ListFilters({
  basePath,
  statuses = [],
  counts,
  current,
  keep = {},
  search = true,
  searchPlaceholder,
}: Props) {
  const router = useRouter();
  const filtered = Boolean(current.q || current.status);

  return (
    <div className="adm-card mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] p-3 shadow-[var(--sh-1)]">
      {statuses.length > 0 && (
        <nav aria-label="Status" className="flex flex-wrap gap-1.5">
          <Link
            href={href(basePath, { ...keep, q: current.q })}
            prefetch={false}
            className={chip(!current.status)}
          >
            All
          </Link>
          {statuses.map((status) => (
            <Link
              key={status}
              href={href(basePath, { ...keep, q: current.q, status })}
              prefetch={false}
              aria-current={current.status === status ? "page" : undefined}
              className={chip(current.status === status)}
            >
              {status.replace(/_/g, " ")}
              {counts && (
                <span className="num rounded bg-[var(--bg-3)] px-1.5 py-px text-[10.5px] text-[var(--tx-2)]">
                  {(counts[status] ?? 0).toLocaleString("en-LK")}
                </span>
              )}
            </Link>
          ))}
        </nav>
      )}
      {search ? (
        <form
          onSubmit={submitFilters(basePath, router.push)}
          className="flex min-w-0 max-w-lg flex-1 flex-wrap justify-end gap-2"
        >
          {Object.entries({ ...keep, status: current.status }).map(
            ([key, value]) => value && <input key={key} type="hidden" name={key} value={value} />,
          )}
          <label htmlFor="list-search" className="sr-only">
            Search
          </label>
          <div className="relative min-w-48 flex-1">
            <Search
              className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[var(--tx-2)]"
              aria-hidden
            />
            <input
              id="list-search"
              name="q"
              defaultValue={current.q}
              minLength={2}
              placeholder={searchPlaceholder ?? "Search"}
              className={`${inputClass} border-[var(--line)] !pl-9`}
            />
          </div>
          <button
            type="submit"
            className="min-h-9 rounded-lg border border-[var(--line)] bg-[var(--bg-2)] px-3.5 text-[13.5px] font-semibold hover:bg-[var(--bg-3)]"
          >
            Search
          </button>
          {filtered && (
            <Link
              href={href(basePath, keep)}
              prefetch={false}
              className="inline-flex min-h-9 items-center gap-1 px-1.5 text-[12.5px] text-[var(--tx-2)] hover:text-[var(--tx-0)]"
            >
              <X className="size-3.5" aria-hidden />
              Clear
            </Link>
          )}
        </form>
      ) : (
        filtered && (
          <Link
            href={href(basePath, keep)}
            prefetch={false}
            className="inline-flex min-h-8 items-center gap-1 px-1.5 text-[12.5px] text-[var(--tx-2)] hover:text-[var(--tx-0)]"
          >
            <X className="size-3.5" aria-hidden />
            Clear
          </Link>
        )
      )}
    </div>
  );
}
