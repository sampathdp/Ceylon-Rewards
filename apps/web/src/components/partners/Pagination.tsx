import { SiteLink as Link } from "@/components/site-pages/SiteLinks";
import { ChevronLeft, ChevronRight } from "lucide-react";
import type { PageMeta } from "@/lib/api/public";

type Props = {
  meta: PageMeta;
  basePath: string;
  /** The current filters, preserved on every link. */
  params: Record<string, string | undefined>;
};

function href(basePath: string, params: Props["params"], page: number): string {
  const q = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) if (v) q.set(k, v);
  if (page > 1) q.set("page", String(page));
  const s = q.toString();
  return s ? `${basePath}?${s}` : basePath;
}

/** Plain links, so every page works without JavaScript and is crawlable. */
export function Pagination({ meta, basePath, params }: Props) {
  if (meta.last_page <= 1) return null;
  const { current_page: page, last_page: last } = meta;

  const cls =
    "flex h-11 min-w-11 items-center justify-center rounded-full border px-4 text-sm font-medium transition-colors";
  const idle = "border-line text-foreground/80 hover:border-gold hover:text-gold-light";

  // First, last, and two either side of the current page.
  const pages = Array.from({ length: last }, (_, i) => i + 1).filter(
    (n) => n === 1 || n === last || Math.abs(n - page) <= 2,
  );

  return (
    <nav aria-label="Pagination" className="mt-14 flex flex-wrap items-center justify-center gap-2">
      {page > 1 && (
        <Link
          href={href(basePath, params, page - 1)}
          rel="prev"
          aria-label="Previous page"
          className={`${cls} ${idle}`}
        >
          <ChevronLeft aria-hidden className="size-4" />
        </Link>
      )}
      {pages.map((n, i) => (
        <span key={n} className="flex items-center gap-2">
          {i > 0 && n - pages[i - 1] > 1 && (
            <span aria-hidden className="px-1 text-muted">
              …
            </span>
          )}
          <Link
            href={href(basePath, params, n)}
            aria-label={`Page ${n}`}
            aria-current={n === page ? "page" : undefined}
            className={`${cls} ${n === page ? "border-transparent bg-gold-gradient text-[#14110c]" : idle}`}
          >
            {n}
          </Link>
        </span>
      ))}
      {page < last && (
        <Link
          href={href(basePath, params, page + 1)}
          rel="next"
          aria-label="Next page"
          className={`${cls} ${idle}`}
        >
          <ChevronRight aria-hidden className="size-4" />
        </Link>
      )}
    </nav>
  );
}
