import { Container } from "@/components/ui/Container";
import { SelfieUpload } from "@/components/membership/SelfieUpload";

export const metadata = {
  title: "Verify your selfie",
  robots: { index: false, follow: false },
};

export default async function SelfiePage({ params }: PageProps<"/register/selfie/[token]">) {
  const { token } = await params;
  return (
    <Container className="max-w-xl pb-16 pt-28">
      <h1 className="font-serif text-4xl font-medium">Verify your selfie</h1>
      <p className="mt-3 text-foreground/75">Take a live photo to finish your Ceylon Rewards registration.</p>
      <div className="mt-8">
        <SelfieUpload token={token} />
      </div>
    </Container>
  );
}
