import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { RegisterForm } from "@/components/membership/RegisterForm";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Register",
  description:
    "Create your Ceylon Rewards membership card. Add your details, delivery address and a live selfie.",
  path: "/register",
});

export default function RegisterPage() {
  return (
    <>
      <PageHero
        eyebrow="Join Ceylon Rewards"
        title={
          <>
            Create your <Serif>membership card.</Serif>
          </>
        }
        description="Four quick steps. We deliver your physical card and activate your digital pass."
        crumbs={[{ name: "Register", path: "/register" }]}
      />
      <Container className="max-w-3xl py-16">
        <RegisterForm />
      </Container>
    </>
  );
}
