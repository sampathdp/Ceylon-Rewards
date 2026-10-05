import { connection } from "next/server";
import { notFound } from "next/navigation";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { PartnerDirectory, type DirectoryParams } from "@/components/partners/PartnerDirectory";
import { getCategories } from "@/lib/api/public";
import { toCategory } from "@/lib/data/categories";
import { pageMetadata } from "@/lib/seo";

async function findCategory(slug: string) {
  const all = await getCategories();
  const found = all.find((c) => c.slug === slug);
  return found ? toCategory(found) : null;
}

export async function generateMetadata({ params }: PageProps<"/categories/[slug]">) {
  await connection();
  const { slug } = await params;
  const c = await findCategory(slug).catch(() => null);
  if (!c) return {};
  return pageMetadata({
    title: c.name,
    description: `${c.description} Member offers on ${c.name.toLowerCase()} across Sri Lanka.`,
    path: `/categories/${c.slug}`,
    image: c.image,
  });
}

export default async function CategoryPage({
  params,
  searchParams,
}: PageProps<"/categories/[slug]">) {
  await connection();
  const { slug } = await params;
  const c = await findCategory(slug);
  if (!c) notFound();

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
        <PartnerDirectory
          params={(await searchParams) as DirectoryParams}
          basePath={`/categories/${c.slug}`}
          lockedCategory={c.slug}
        />
      </Container>
    </>
  );
}
