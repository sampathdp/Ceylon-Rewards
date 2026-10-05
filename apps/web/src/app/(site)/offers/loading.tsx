import { Container } from "@/components/ui/Container";
import { PartnerGridSkeleton, Skeleton } from "@/components/ui/Skeleton";

export default function Loading() {
  return (
    <Container className="pb-16 pt-44">
      <Skeleton className="mb-4 h-4 w-32" />
      <Skeleton className="mb-12 h-16 w-2/3 max-w-xl" />
      <PartnerGridSkeleton />
    </Container>
  );
}
