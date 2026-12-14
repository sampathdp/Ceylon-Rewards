"use client";

import { Container } from "@/components/ui/Container";
import { Reveal } from "@/components/ui/Reveal";
import { getDistricts, getOffers, getPartners, getPlans, orFallback } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";

export type Stat = { value: string; unit?: string | null; label: string };

/**
 * Membership at a glance. Every figure is counted from the live API, never typed in:
 * a number that is wrong on a luxury brand's homepage costs more trust than no number.
 * A figure that cannot be loaded (or is zero) is simply left out. An organization website may set
 * its own figures instead, which are then shown as written.
 */
export function Stats({ items }: { items?: Stat[] | null }) {
  const fixed = items && items.length > 0 ? items : null;
  const { data } = useApi(
    () =>
      fixed
        ? Promise.resolve(null)
        : Promise.all([
            orFallback(getPartners({ perPage: 1 }), null, "partner count"),
            orFallback(getOffers({ perPage: 1 }), null, "offer count"),
            orFallback(getDistricts(), [], "districts"),
            orFallback(getPlans(), [], "plans"),
          ]),
    fixed ? "home-stats-fixed" : "home-stats",
  );
  if (fixed) return <StatsStrip stats={fixed} />;
  if (!data) return null;
  const [partners, offers, districts, plans] = data;

  const stats: Stat[] = [];
  if (partners && partners.meta.total > 0)
    stats.push({ value: String(partners.meta.total), label: "Partners" });
  if (offers && offers.meta.total > 0)
    stats.push({ value: String(offers.meta.total), label: "Member offers" });
  if (districts.length > 0) stats.push({ value: String(districts.length), label: "Districts" });
  if (plans.length > 0)
    stats.push({
      value: String(Math.max(...plans.map((p) => p.duration_months))),
      unit: "Months",
      label: "Longest plan",
    });

  if (stats.length < 2) return null;
  return <StatsStrip stats={stats} />;
}

function StatsStrip({ stats }: { stats: Stat[] }) {
  return (
    <section
      aria-label="Membership at a glance"
      className="relative border-y border-white/10 bg-black backdrop-blur-md"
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
        <dl
          className={`grid grid-cols-2 divide-y divide-line/60 sm:divide-y-0 ${stats.length >= 4 ? "lg:grid-cols-4" : stats.length === 3 ? "lg:grid-cols-3" : "lg:grid-cols-2"} lg:divide-x lg:divide-line/60`}
        >
          {stats.map((s, i) => (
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
                  className="mt-3 block text-[11px] font-semibold uppercase tracking-[0.28em] text-foreground/70 sm:text-xs sm:tracking-[0.3em]"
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
