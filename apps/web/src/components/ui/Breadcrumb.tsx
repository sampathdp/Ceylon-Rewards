import { MainSiteOnly, SiteLink as Link } from "@/components/site-pages/SiteLinks";
import { ChevronRight } from "lucide-react";
import { JsonLd } from "@/components/seo/JsonLd";
import { breadcrumbLd } from "@/lib/seo";

export type Crumb = { name: string; path: string };

export function Breadcrumb({ items }: { items: Crumb[] }) {
  const all = [{ name: "Home", path: "/" }, ...items];
  return (
    <nav aria-label="Breadcrumb">
      <MainSiteOnly>
        <JsonLd data={breadcrumbLd(all)} />
      </MainSiteOnly>
      <ol className="flex flex-wrap items-center gap-1.5 text-xs uppercase tracking-[0.18em] text-muted">
        {all.map((c, i) => {
          const last = i === all.length - 1;
          return (
            <li key={c.path} className="flex items-center gap-1.5">
              {last ? (
                <span aria-current="page" className="text-gold-light">
                  {c.name}
                </span>
              ) : (
                <Link href={c.path} className="transition-colors hover:text-gold-light">
                  {c.name}
                </Link>
              )}
              {!last && <ChevronRight aria-hidden className="size-3" />}
            </li>
          );
        })}
      </ol>
    </nav>
  );
}
