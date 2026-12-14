import { Container } from "@/components/ui/Container";
import {
  SectionHeading,
  TwoTone,
  withCopy,
  type SectionCopy,
} from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";

export type Step = { subtitle?: string | null; title: string; body?: string | null };

const steps: Step[] = [
  {
    subtitle: "Acquisition",
    title: "Get your card",
    body: "Acquire your 12-month membership card. Access both a physical matte black card and an instant digital pass for your mobile wallet.",
  },
  {
    subtitle: "Exploration",
    title: "Discover places",
    body: "Explore our curated partner dining rooms, boutique hotels, spas and island retreats, each with its member benefit listed up front.",
  },
  {
    subtitle: "Indulgence",
    title: "Present & enjoy",
    body: "Present your card or QR pass when requesting your bill. Your exclusive privilege is applied seamlessly without vouchers or codes.",
  },
];

const DEFAULTS = {
  eyebrow: "The Experience",
  heading: "Effortless, from",
  accent: "the first visit.",
  intro: "Designed to eliminate coupons, vouchers, and friction. Pure, understated luxury.",
  steps,
};

export function HowItWorks({ content }: { content?: SectionCopy & { steps?: Step[] | null } }) {
  const c = withCopy(DEFAULTS, content);
  return (
    <section className="relative py-24 sm:py-32 bg-[#050505]">
      <Container>
        <SectionHeading
          eyebrow={c.eyebrow}
          title={<TwoTone heading={c.heading} accent={c.accent} />}
          description={c.intro}
        />

        <ol
          className={`mt-16 grid gap-0 border-y border-line/80 ${c.steps.length % 3 === 0 ? "md:grid-cols-3" : c.steps.length % 2 === 0 ? "md:grid-cols-2" : "md:grid-cols-3"}`}
        >
          {c.steps.map((s, i) => (
            <Reveal
              as="li"
              key={i}
              delay={i * 0.12}
              className={`group relative overflow-hidden px-4 py-12 md:px-10 md:py-16 transition-colors duration-500 hover:bg-surface/50 ${
                i > 0 ? "border-t border-line/80 md:border-l md:border-t-0" : ""
              }`}
            >
              {/* Subtle hover background radial glow */}
              <div
                aria-hidden="true"
                className="pointer-events-none absolute -bottom-10 -right-10 size-48 rounded-full bg-gold/5 blur-2xl opacity-0 transition-opacity duration-500 group-hover:opacity-100"
              />

              <div className="flex items-baseline justify-between">
                <span className="font-serif text-7xl font-light text-gold-gradient transition-transform duration-700 ease-[var(--ease-luxe)] group-hover:scale-105 group-hover:translate-x-1 sm:text-8xl">
                  {String(i + 1).padStart(2, "0")}
                </span>
                <span className="text-[10px] font-semibold uppercase tracking-[0.3em] text-muted-dark group-hover:text-gold transition-colors">
                  {s.subtitle}
                </span>
              </div>

              <h3 className="mt-7 font-serif text-2xl font-medium tracking-tight text-white sm:text-3xl">
                {s.title}
              </h3>
              <p className="mt-3.5 max-w-sm text-sm leading-relaxed text-foreground/70 sm:text-base">
                {s.body}
              </p>
            </Reveal>
          ))}
        </ol>
      </Container>
    </section>
  );
}
