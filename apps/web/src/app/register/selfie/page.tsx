import { Suspense } from "react";
import { Container } from "@/components/ui/Container";
import { SelfieUpload } from "@/components/membership/SelfieUpload";

export const metadata = {
  title: "Verify your selfie",
  robots: { index: false, follow: false },
};

// Token comes from the query string (/register/selfie?token=…) so the page can
// be statically exported; it can't be a dynamic route segment.
export default function SelfiePage() {
  return (
    <Container className="max-w-xl pb-16 pt-28">
      <h1 className="font-serif text-4xl font-medium">Verify your selfie</h1>
      <p className="mt-3 text-foreground/75">
        Take a live photo to finish your Ceylon Rewards registration.
      </p>
      <div className="mt-8">
        <Suspense fallback={null}>
          <SelfieUpload />
        </Suspense>
      </div>
    </Container>
  );
}
