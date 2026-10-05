"use client";

import { Suspense } from "react";
import { notFound } from "next/navigation";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { PartnerDirectory } from "@/components/partners/PartnerDirectory";
import { PartnerGridSkeleton, Skeleton } from "@/components/ui/Skeleton";
import { getCategories } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";
import { useSlug } from "@/lib/use-slug";
import { toCategory } from "@/lib/data/categories";

/** The category is looked up in the browser from the address, so new categories need no rebuild. */
export function CategoryView() {
  const slug = useSlug();
  const { data, loading, failed } = useApi(async () => {
    const found = (await getCategories()).find((c) => c.slug === slug);
    return found ? toCategory(found) : null;
  }, `category|${slug}`);

  if (loading) {
    return (
      <Container className="pb-16 pt-44">
        <Skeleton className="mb-4 h-4 w-32" />
        <Skeleton className="mb-12 h-16 w-2/3 max-w-xl" />
        <PartnerGridSkeleton />
      </Container>
    );
  }
  if (failed) throw new Error("Categories could not be loaded.");
  if (!data) notFound();

  return (
    <>
      <PageHero
        eyebrow="Category"
        title={data.name}
        description={data.description}
        crumbs={[
          { name: "Partners", path: "/partners" },
          { name: data.name, path: `/categories/${data.slug}` },
        ]}
      />
      <Container className="py-16">
        <Suspense fallback={<PartnerGridSkeleton />}>
          <PartnerDirectory basePath={`/categories/${data.slug}`} lockedCategory={data.slug} />
        </Suspense>
      </Container>
    </>
  );
}
