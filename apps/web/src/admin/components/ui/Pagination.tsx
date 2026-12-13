import Link from "@/admin/components/ui/Link";
import type { PageMeta } from "@/admin/lib/api/types";

type Props = {
  meta: PageMeta;
  basePath: string;
  /** Current filters, kept when moving between pages. */
  params: Record<string, string | undefined>;
};

function href(basePath: string, params: Props["params"], page: number): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) if (value) search.set(key, value);
  if (page > 1) search.set("page", String(page));
  const text = search.toString();
  return text ? `${basePath}?${text}` : basePath;
}

export function Pagination({ meta, basePath, params }: Props) {
  if (meta.last_page <= 1) return null;
  const { current_page: page, last_page: last } = meta;
  const link =
    "inline-flex min-h-8 items-center rounded-lg border border-[var(--line)] bg-[var(--bg-2)] px-2.5 text-[12.5px] font-semibold text-[var(--tx-0)] transition hover:bg-[var(--bg-3)]";
  const off = `${link} pointer-events-none opacity-50`;

  return (
    <nav
      aria-label="Pagination"
      className="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] px-4 py-2.5 text-[12px]"
    >
      <p className="mr-2 tabular-nums text-[var(--tx-2)]">
        {meta.total.toLocaleString("en-LK")} total — page {page} of {last}
      </p>
      <div className="flex gap-2">
        {page > 1 ? (
          <Link href={href(basePath, params, page - 1)} prefetch={false} className={link}>
            ← Prev
          </Link>
        ) : (
          <span className={off}>← Prev</span>
        )}
        {page < last ? (
          <Link href={href(basePath, params, page + 1)} prefetch={false} className={link}>
            Next →
          </Link>
        ) : (
          <span className={off}>Next →</span>
        )}
      </div>
    </nav>
  );
}
