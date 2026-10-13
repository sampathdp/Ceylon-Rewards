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
  const link = "rounded-md border border-border px-3 py-1.5 text-sm hover:bg-elevated";
  const off = "rounded-md border border-border px-3 py-1.5 text-sm text-muted opacity-50";

  return (
    <nav aria-label="Pagination" className="mt-4 flex items-center justify-between gap-3 text-sm">
      <p className="text-muted tabular-nums">
        Page {page} of {last} · {meta.total} total
      </p>
      <div className="flex gap-2">
        {page > 1 ? (
          <Link href={href(basePath, params, page - 1)} prefetch={false} className={link}>
            Previous
          </Link>
        ) : (
          <span className={off}>Previous</span>
        )}
        {page < last ? (
          <Link href={href(basePath, params, page + 1)} prefetch={false} className={link}>
            Next
          </Link>
        ) : (
          <span className={off}>Next</span>
        )}
      </div>
    </nav>
  );
}
