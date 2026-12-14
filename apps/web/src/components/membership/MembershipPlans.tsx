"use client";

import { Check, ShieldCheck, Sparkles } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { Skeleton } from "@/components/ui/Skeleton";
import { getPlans, orFallback, type ApiPlan } from "@/lib/api/public";
import { useApi } from "@/lib/api/use-api";

/** "LKR 5,000" from minor units. */
function formatPrice(plan: ApiPlan): string {
  const value = plan.price.amount / 100;
  return `${plan.price.currency} ${value.toLocaleString("en-LK", { maximumFractionDigits: 2 })}`;
}

type Link = { label: string; href: string };

export type PlansContent = {
  button?: Link | null;
  label?: string | null;
  note?: string | null;
};

const DEFAULTS = {
  button: { label: "Get your membership", href: "/contact?topic=membership" } as Link,
  label: "Included Privileges",
  note: "Each card carries a personal QR code that partners verify instantly.",
};

/**
 * Every plan on sale, in the order set in the admin: durations and prices are data, not code.
 * An organization website passes its own plans and text.
 */
export function MembershipPlans({
  plans: given,
  content,
}: {
  plans?: ApiPlan[] | null;
  content?: PlansContent;
}) {
  const c = {
    ...DEFAULTS,
    ...Object.fromEntries(Object.entries(content ?? {}).filter(([, v]) => v)),
  };
  const { data, loading: fetching } = useApi(
    () => (given ? Promise.resolve(given) : orFallback(getPlans(), [], "membership plans")),
    given ? `plans-given-${given.map((p) => p.id).join(",")}` : "plans",
  );
  const loading = !given && fetching;
  const plans = given ?? data ?? [];

  if (loading) {
    return (
      <section className="bg-[#090807] py-20">
        <Container>
          <Skeleton className="mx-auto h-80 max-w-4xl rounded-[32px]" />
        </Container>
      </section>
    );
  }

  return (
    <section className="py-20 bg-[#090807]">
      <Container className="space-y-8">
        {(plans.length ? plans : [undefined]).map((plan) => {
          const benefits = plan?.benefits ?? [];
          return (
            <div
              key={plan?.id ?? "none"}
              className="mx-auto max-w-4xl overflow-hidden rounded-[32px] border border-gold/40 bg-gradient-to-b from-[#14110e] to-[#0a0908] p-1 shadow-[0_35px_80px_-20px_rgba(0,0,0,0.95),0_0_50px_-15px_rgba(212,175,55,0.15)]"
            >
              <div className="grid rounded-[30px] bg-[#0c0a08]/90 md:grid-cols-[1.1fr_1.3fr]">
                {/* Left Column: Price & Action */}
                <div className="flex flex-col justify-between border-b border-line/60 p-10 md:border-b-0 md:border-r">
                  <div>
                    <div className="inline-flex items-center gap-2 rounded-full border border-gold/30 bg-gold/10 px-3.5 py-1">
                      <Sparkles className="size-3 text-gold" />
                      <span className="text-[10px] font-semibold uppercase tracking-[0.24em] text-gold-light">
                        {plan?.name ?? "Membership"}
                      </span>
                    </div>

                    <p className="mt-7 font-serif text-5xl font-normal text-gold-gradient sm:text-6xl">
                      {plan ? formatPrice(plan) : "Price on request"}
                    </p>
                    <p className="mt-2 text-sm text-muted">
                      {plan
                        ? `${plan.duration_months} months of membership`
                        : "Contact us for current pricing"}
                    </p>
                  </div>

                  <div className="mt-10">
                    <Button
                      href={c.button.href}
                      size="lg"
                      arrow
                      className="w-full shadow-[0_0_30px_-5px_rgba(212,175,55,0.4)]"
                    >
                      {c.button.label}
                    </Button>
                  </div>
                </div>

                {/* Right Column: Privilege Breakdown */}
                <div className="p-10">
                  <p className="text-xs font-semibold uppercase tracking-[0.24em] text-gold">
                    {c.label}
                  </p>
                  <ul className="mt-6 space-y-4">
                    {benefits.map((b) => (
                      <li key={b} className="flex items-start gap-4">
                        <span className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border border-gold/60 bg-gold/10 text-gold">
                          <Check aria-hidden="true" className="size-3.5" strokeWidth={2.5} />
                        </span>
                        <span className="text-sm leading-relaxed text-foreground/85 sm:text-base">
                          {b}
                        </span>
                      </li>
                    ))}
                  </ul>

                  <div className="mt-8 flex items-center gap-2 rounded-2xl border border-line bg-black/40 p-4 text-xs text-muted">
                    <ShieldCheck aria-hidden="true" className="size-5 shrink-0 text-gold" />
                    <span>{c.note}</span>
                  </div>
                </div>
              </div>
            </div>
          );
        })}
      </Container>
    </section>
  );
}
