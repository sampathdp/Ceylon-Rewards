import { Container } from "@/components/ui/Container";
import { Reveal } from "@/components/ui/Reveal";
import { site } from "@/lib/data/site";

export function Stats() {
  return (
    <section
      aria-label="Membership at a glance"
      className="relative border-y border-line/80 bg-[#080808]/90 backdrop-blur-md"
    >
      {/* Subtle top/bottom gold hairline highlight */}
      <div
        aria-hidden="true"
        className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/30 to-transparent"
      />
      <div
        aria-hidden="true"
        className="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-gold/30 to-transparent"
      />

      <Container>
        <dl className="grid grid-cols-2 divide-y divide-line/60 sm:divide-y-0 sm:grid-cols-2 lg:grid-cols-4 lg:divide-x lg:divide-line/60">
          {site.stats.map((s, i) => (
            <Reveal
              key={s.label}
              delay={i * 0.08}
              className="relative px-6 py-10 text-center sm:py-14"
            >
              {/* Diamond accent mark */}
              <div aria-hidden="true" className="mx-auto mb-3 flex items-center justify-center">
                <span className="size-1 rotate-45 bg-gold/50" />
              </div>

              <dt className="sr-only">{s.label}</dt>
              <dd>
                <div className="font-serif text-4xl font-normal tracking-tight text-gold-gradient sm:text-5xl lg:text-6xl">
                  {s.value}
                  {s.unit && (
                    <span className="ml-2 font-serif text-2xl font-light text-gold-light/90 sm:text-3xl">
                      {s.unit}
                    </span>
                  )}
                </div>
                <span
                  aria-hidden="true"
                  className="mt-3 block text-[11px] font-semibold uppercase tracking-[0.28em] text-muted-dark/90 sm:text-xs sm:tracking-[0.3em] text-foreground/70"
                >
                  {s.label}
                </span>
              </dd>
            </Reveal>
          ))}
        </dl>
      </Container>
    </section>
  );
}
