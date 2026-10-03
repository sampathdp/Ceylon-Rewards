import Image from "next/image";
import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { Serif } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { images } from "@/lib/images";
import { Sparkles, Building2 } from "lucide-react";

export function PartnerCta() {
  return (
    <section className="py-12 sm:py-16">
      <Container>
        <Reveal className="relative isolate overflow-hidden rounded-[32px] border border-gold/40 bg-surface shadow-[0_35px_80px_-20px_rgba(0,0,0,0.95)]">
          <Image
            src={images.restaurants2}
            alt="Ceylon Rewards partner dining room"
            fill
            sizes="100vw"
            className="-z-20 object-cover filter brightness-[0.75] contrast-[1.1]"
          />
          {/* Gradients */}
          <div
            aria-hidden="true"
            className="absolute inset-0 -z-10 bg-gradient-to-r from-[#050505] via-[#050505]/92 to-[#050505]/55"
          />
          <div
            aria-hidden="true"
            className="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_bottom_left,rgba(212,175,55,0.15),transparent_65%)]"
          />

          <div className="px-8 py-16 sm:px-16 sm:py-24">
            <div className="inline-flex items-center gap-2 rounded-full border border-gold/30 bg-black/60 px-3.5 py-1 backdrop-blur-md">
              <Building2 className="size-3.5 text-gold" />
              <span className="text-[10px] font-semibold uppercase tracking-[0.25em] text-gold-light">
                Partnership Ecosystem
              </span>
            </div>

            <h2 className="mt-6 max-w-2xl text-balance text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl text-white">
              Put your establishment before guests who <Serif>love to discover.</Serif>
            </h2>

            <p className="mt-6 max-w-xl text-base leading-relaxed text-foreground/80 sm:text-lg">
              Join Sri Lanka&apos;s most prestigious network of boutique hotels, award-winning
              dining rooms, and premier wellness sanctuaries. Welcome discerning patrons who
              appreciate excellence.
            </p>

            <div className="mt-10 flex flex-col gap-4 sm:flex-row sm:items-center">
              <Button
                href="/become-a-partner"
                size="lg"
                arrow
                className="shadow-[0_0_30px_-5px_rgba(212,175,55,0.45)]"
              >
                Become a Partner
              </Button>
              <div className="flex items-center gap-2 text-xs text-muted sm:ml-4">
                <Sparkles className="size-3 text-gold" />
                <span>Zero listing fees • Vetted luxury standard</span>
              </div>
            </div>
          </div>
        </Reveal>
      </Container>
    </section>
  );
}
