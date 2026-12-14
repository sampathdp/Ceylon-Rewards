import Image from "next/image";
import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { TwoTone, withCopy, type SectionCopy } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { images } from "@/lib/images";
import { Sparkles, Building2 } from "lucide-react";

type Link = { label: string; href: string };

const DEFAULTS = {
  eyebrow: "Partnership Ecosystem",
  heading: "Put your establishment before guests who",
  accent: "love to discover.",
  intro:
    "Join Sri Lanka's most prestigious network of boutique hotels, award-winning dining rooms, and premier wellness sanctuaries. Welcome discerning patrons who appreciate excellence.",
  button: { label: "Become a Partner", href: "/become-a-partner" } as Link,
  note: "Zero listing fees • Vetted luxury standard",
  image: images.restaurants2 as string,
};

export function PartnerCta({
  content,
}: {
  content?: SectionCopy & { button?: Link | null; note?: string | null; image?: string | null };
}) {
  const c = withCopy(DEFAULTS, content);
  return (
    <section className="py-12 sm:py-16">
      <Container>
        <Reveal className="relative isolate overflow-hidden rounded-[32px] border border-gold/40 bg-surface shadow-[0_35px_80px_-20px_rgba(0,0,0,0.95)]">
          <Image
            src={c.image}
            alt=""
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
                {c.eyebrow}
              </span>
            </div>

            <h2 className="mt-6 max-w-2xl text-balance text-4xl font-semibold leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl text-white">
              <TwoTone heading={c.heading} accent={c.accent} />
            </h2>

            <p className="mt-6 max-w-xl text-base leading-relaxed text-foreground/80 sm:text-lg">
              {c.intro}
            </p>

            <div className="mt-10 flex flex-col gap-4 sm:flex-row sm:items-center">
              <Button
                href={c.button.href}
                size="lg"
                arrow
                className="shadow-[0_0_30px_-5px_rgba(212,175,55,0.45)]"
              >
                {c.button.label}
              </Button>
              {c.note && (
                <div className="flex items-center gap-2 text-xs text-muted sm:ml-4">
                  <Sparkles className="size-3 text-gold" />
                  <span>{c.note}</span>
                </div>
              )}
            </div>
          </div>
        </Reveal>
      </Container>
    </section>
  );
}
