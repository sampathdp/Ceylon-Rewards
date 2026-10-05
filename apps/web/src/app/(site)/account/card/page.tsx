import type { Metadata } from "next";
import { connection } from "next/server";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { AccountNav } from "@/components/account/AccountNav";
import { DigitalCard } from "@/components/account/DigitalCard";
import { getMyCard, requireCustomer } from "@/lib/auth/customer-server";

export const metadata: Metadata = {
  title: "Your card",
  robots: { index: false, follow: false },
};

export default async function CardPage() {
  await connection();
  await requireCustomer();
  const card = await getMyCard();

  return (
    <>
      <PageHero
        eyebrow="Your account"
        title={
          <>
            Your <Serif>card.</Serif>
          </>
        }
        crumbs={[
          { name: "Account", path: "/account" },
          { name: "My card", path: "/account/card" },
        ]}
      />
      <Container className="max-w-4xl py-16">
        <AccountNav />

        {card ? (
          <DigitalCard card={card} />
        ) : (
          <div className="rounded-3xl border border-dashed border-line-strong px-6 py-16 text-center">
            <h2 className="font-serif text-3xl">Your card is waiting for your membership.</h2>
            <p className="mx-auto mt-2 max-w-sm text-muted">
              Once you are a member, your digital card with its QR code appears here.
            </p>
            <div className="mt-8">
              <Button href="/membership">See membership</Button>
            </div>
          </div>
        )}
      </Container>
    </>
  );
}
