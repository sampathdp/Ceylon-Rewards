import { CategoryView } from "@/components/categories/CategoryView";
import { getCategories } from "@/lib/api/public";
import { PLACEHOLDER_SLUG, slugParams } from "@/lib/api/static-params";
import { toCategory } from "@/lib/data/categories";
import { pageMetadata } from "@/lib/seo";

export const generateStaticParams = () =>
  slugParams(async () => (await getCategories()).map((c) => c.slug));

export async function generateMetadata({ params }: PageProps<"/categories/[slug]">) {
  const { slug } = await params;
  if (slug === PLACEHOLDER_SLUG)
    return pageMetadata({
      title: "Categories",
      description: "Browse Ceylon Rewards partners by category.",
      path: "/partners",
    });
  const categories =
    process.env.STATIC_EXPORT === "1"
      ? await getCategories()
      : await getCategories().catch(() => []);
  const found = categories.find((c) => c.slug === slug);
  if (!found) {
    if (process.env.STATIC_EXPORT === "1")
      throw new Error(`Category ${slug} disappeared during export.`);
    return {};
  }
  const c = toCategory(found);
  return pageMetadata({
    title: c.name,
    description: `${c.description} Member offers on ${c.name.toLowerCase()} across Sri Lanka.`,
    path: `/categories/${c.slug}`,
    image: c.image,
  });
}

export default function CategoryPage() {
  return <CategoryView />;
}
