import { PartnerView } from "@/components/partners/PartnerView";
import { getPartner, getPartners } from "@/lib/api/public";
import { PLACEHOLDER_SLUG, slugParams } from "@/lib/api/static-params";
import { mapPartner } from "@/lib/data/partners";
import { pageMetadata } from "@/lib/seo";

/** Every partner the API lists when the site is built; later ones use the placeholder page. */
export const generateStaticParams = () =>
  slugParams(async () => {
    const slugs: string[] = [];
    for (let page = 1; page <= 20; page++) {
      const result = await getPartners({ page, perPage: 50 });
      slugs.push(...result.items.map((p) => p.slug));
      if (page >= result.meta.last_page) break;
      if (page === 20 && process.env.STATIC_EXPORT === "1") {
        throw new Error("Partner directory exceeds the static export page limit.");
      }
    }
    return slugs;
  });

export async function generateMetadata({ params }: PageProps<"/partners/[slug]">) {
  const { slug } = await params;
  if (slug === PLACEHOLDER_SLUG) {
    return pageMetadata({
      title: "Partner",
      description: "A Ceylon Rewards partner and its member privileges.",
      path: "/partners",
    });
  }
  const api =
    process.env.STATIC_EXPORT === "1"
      ? await getPartner(slug)
      : await getPartner(slug).catch(() => null);
  if (!api) {
    if (process.env.STATIC_EXPORT === "1")
      throw new Error(`Partner ${slug} disappeared during export.`);
    return {};
  }
  const p = mapPartner(api);
  return pageMetadata({
    title: p.privilege ? `${p.name}: ${p.privilege.text} for members` : p.name,
    description: [p.offerDescription ?? p.description, p.location].filter(Boolean).join(" "),
    path: `/partners/${p.slug}`,
    image: p.coverImage,
  });
}

export default function PartnerPage() {
  return <PartnerView />;
}
