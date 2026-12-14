import Link from "@/admin/components/ui/Link";
import type { CursorMeta } from "@/admin/lib/api/types";

type Props = {
  meta: CursorMeta;
  basePath: string;
  /** Current filters, kept when moving between pages. */
  params: Record<string, string | undefined>;
  /** The cursor of the page being shown, so "Newest" can be offered. */
  cursor?: string;
};

function href(basePath: string, params: Props["params"], cursor?: string | null): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) if (value) search.set(key, value);
  if (cursor) search.set("cursor", cursor);
  const text = search.toString();
  return text ? `${basePath}?${text}` : basePath;
}

/** Next/previous for tables that only grow (audit and verification logs): no totals, no page numbers. */
export function CursorPager({ meta, basePath, params, cursor }: Props) {
  const link =
    "inline-flex min-h-8 items-center rounded-lg border border-[var(--line)] bg-[var(--bg-2)] px-2.5 text-[12.5px] font-semibold text-[var(--tx-0)] transition hover:bg-[var(--bg-3)]";
  if (!meta.next_cursor && !meta.prev_cursor && !cursor) return null;

  return (
    <nav
      aria-label="Pagination"
      className="flex items-center justify-end gap-2 border-t border-[var(--line)] px-4 py-2.5"
    >
      {cursor && (
        <Link href={href(basePath, params)} prefetch={false} className={link}>
          Newest
        </Link>
      )}
      {meta.prev_cursor && (
        <Link href={href(basePath, params, meta.prev_cursor)} prefetch={false} className={link}>
          Newer
        </Link>
      )}
      {meta.next_cursor && (
        <Link href={href(basePath, params, meta.next_cursor)} prefetch={false} className={link}>
          Older
        </Link>
      )}
    </nav>
  );
}
