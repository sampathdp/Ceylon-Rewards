import { notFound } from "next/navigation";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { PartnerCard } from "@/components/cards/PartnerCard";
import { EmptyState } from "@/components/ui/EmptyState";
import { Button } from "@/components/ui/Button";
import { categories, getCategory } from "@/lib/data/categories";
import { partnersByCategory } from "@/lib/data/partners";
import { pageMetadata } from "@/lib/seo";

export const dynamicParams = false;
export const generateStaticParams = () => categories.map((c) => ({ slug: c.slug }));

export async function generateMetadata({ params }: PageProps<"/categories/[slug]">) {
  const { slug } = await params;
  const c = getCategory(slug);
  if (!c) return {};
  return pageMetadata({
    title: c.name,
    description: `${c.description} Member offers on ${c.name.toLowerCase()} across Sri Lanka.`,
    path: `/categories/${c.slug}`,
    image: c.image,
  });
}

export default async function CategoryPage({ params }: PageProps<"/categories/[slug]">) {
  const { slug } = await params;
  const c = getCategory(slug);
  if (!c) notFound();
  const list = partnersByCategory(c.slug);
  return (
    <>
      <PageHero
        eyebrow="Category"
        title={c.name}
        description={c.description}
        crumbs={[
          { name: "Partners", path: "/partners" },
          { name: c.name, path: `/categories/${c.slug}` },
        ]}
      />
      <Container className="py-16">
        {list.length ? (
          <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {list.map((p) => (
              <PartnerCard key={p.id} partner={p} />
            ))}
          </div>
        ) : (
          <EmptyState
            title="New partners are on their way."
            description="Check back soon, or explore everything on offer."
            action={<Button href="/partners">All partners</Button>}
          />
        )}
      </Container>
    </>
  );
}
