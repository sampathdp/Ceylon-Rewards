import { Container } from "@/components/ui/Container";
import { PartnerGridSkeleton, Skeleton } from "@/components/ui/Skeleton";

/** Placeholder with a section's own rhythm, so the page does not jump when its data arrives. */
export function SectionSkeleton({ grid = false }: { grid?: boolean }) {
  return (
    <Container className="py-24 sm:py-32">
      <Skeleton className="mb-4 h-4 w-32" />
      <Skeleton className="mb-12 h-14 w-2/3 max-w-xl" />
      {grid ? <PartnerGridSkeleton count={3} /> : <Skeleton className="h-72 w-full" />}
    </Container>
  );
}
