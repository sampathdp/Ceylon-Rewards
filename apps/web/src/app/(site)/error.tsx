"use client";

import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";

export default function Error({
  retry,
}: {
  error: Error & { digest?: string };
  retry: () => void;
}) {
  return (
    <Container className="flex min-h-[80svh] flex-col items-center justify-center pt-24 text-center">
      <h1 className="font-serif text-5xl font-medium">Something went wrong.</h1>
      <p className="mt-3 text-muted">Please try again.</p>
      <Button onClick={() => retry()} className="mt-8">
        Retry
      </Button>
    </Container>
  );
}
