"use client";

import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { Button } from "@/components/ui/Button";
import { AccountNav } from "./AccountNav";
import { DigitalCard } from "./DigitalCard";
import { useMyCard, useRequireCustomer } from "@/lib/auth/use-account";
import { AccountLoading } from "./AccountLoading";

export function CardView() {
  const { customer } = useRequireCustomer();
  const { data: card, loading } = useMyCard();

  if (!customer || loading) return <AccountLoading />;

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
