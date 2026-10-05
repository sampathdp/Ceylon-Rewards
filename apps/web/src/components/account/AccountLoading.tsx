import { Container } from "@/components/ui/Container";
import { Skeleton } from "@/components/ui/Skeleton";

/** Shown while the signed-in area checks the session and loads the member's data. */
export function AccountLoading() {
  return (
    <Container className="max-w-4xl pb-16 pt-44" aria-busy="true">
      <Skeleton className="mb-4 h-4 w-32" />
      <Skeleton className="mb-12 h-14 w-2/3 max-w-xl" />
      <Skeleton className="h-64 w-full" />
    </Container>
  );
}
