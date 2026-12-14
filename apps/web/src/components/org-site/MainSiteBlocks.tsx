"use client";

import { Suspense, type ReactNode } from "react";
import { Container } from "@/components/ui/Container";
import { Button } from "@/components/ui/Button";
import { Breadcrumb } from "@/components/ui/Breadcrumb";
import { Eyebrow, TwoTone, withCopy } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";
import { PartnerGridSkeleton } from "@/components/ui/Skeleton";
import { MembershipCard } from "@/components/membership/MembershipCard";
import { CardArtProvider } from "@/components/3d/ThreeCardCanvas";
import { MembershipPlans } from "@/components/membership/MembershipPlans";
import { Hero } from "@/components/sections/Hero";
import { Stats } from "@/components/sections/Stats";
import { Discover } from "@/components/sections/Discover";
import { FeaturedPartners } from "@/components/sections/FeaturedPartners";
import { SpecialOffers } from "@/components/sections/SpecialOffers";
import { Experiences } from "@/components/sections/Experiences";
import { MembershipSection } from "@/components/sections/MembershipSection";
import { HowItWorks } from "@/components/sections/HowItWorks";
import { QrExperience } from "@/components/sections/QrExperience";
import { PartnerCta } from "@/components/sections/PartnerCta";
import { PageHero } from "@/components/sections/PageHero";
import { PartnerDirectory } from "@/components/partners/PartnerDirectory";
import { OffersView } from "@/components/offers/OffersView";
import type { ApiPlan } from "@/lib/api/public";
import { site as mainSite } from "@/lib/data/site";
import type { MainSiteBlock as Block, SiteImage, SiteLink } from "@/lib/org-site/types";
import type { BlockContext } from "./Blocks";
import { safeHref } from "./Blocks";

/**
 * The `cr_*` blocks: the Ceylon Rewards website's own sections on an organization website, with
 * the text, images and links its administrators set (any left out keep the main site's). They keep
 * the main site's look rather than the organization theme; the membership card shows the
 * organization's own card design (Branding) when it has one. Links to Home, Partners, Offers,
 * Membership and How it works stay on the organization website (SiteLinksProvider in Blocks).
 */

export const isMainSiteBlock = (b: { type: string }): b is Block => b.type.startsWith("cr_");

/** Plain-text copy from block props, in the shape the sections take. */
function copy(p: {
  eyebrow?: string | null;
  heading?: string | null;
  heading_accent?: string | null;
  intro?: string | null;
}) {
  return { eyebrow: p.eyebrow, heading: p.heading, accent: p.heading_accent, intro: p.intro };
}

/** A link that passed the safety check, or nothing (the section then keeps its own). */
function link(l: SiteLink | null | undefined): SiteLink | null {
  const href = safeHref(l?.href);
  return l && href ? { label: l.label, href } : null;
}

function url(media: Record<string, SiteImage>, id: string | null | undefined): string | null {
  return (id && media[id]?.url) || null;
}

function MembershipHero({ block }: { block: Extract<Block, { type: "cr_membership_hero" }> }) {
  const c = withCopy(
    {
      eyebrow: "Private Club",
      heading: "Membership that pays you back in",
      accent: "experiences.",
      intro:
        "Twelve months of unmatched privileges at Sri Lanka's finest dining rooms, boutique hotels, Ayurvedic retreats, and island experiences.",
    },
    copy(block.props),
  );
  return (
    <section className="relative isolate overflow-hidden bg-[#050505] pb-20 pt-24 sm:pt-28">
      <div
        aria-hidden="true"
        className="absolute inset-0 -z-20 bg-[radial-gradient(ellipse_at_top_right,rgba(212,175,55,0.15),transparent_65%)]"
      />
      <LuxuryParticles quantity={45} className="-z-10 opacity-70" />
      <Container className="grid items-center gap-14 lg:grid-cols-2 lg:gap-16">
        <div>
          {block.props.crumb && (
            <div className="mb-8">
              <Breadcrumb items={[{ name: block.props.crumb, path: "#" }]} />
            </div>
          )}
          <Eyebrow>{c.eyebrow}</Eyebrow>
          <h1 className="text-balance text-4xl font-semibold leading-[1.04] tracking-tight sm:text-6xl lg:text-7xl">
            <TwoTone heading={c.heading} accent={c.accent} />
          </h1>
          <p className="mt-6 max-w-lg text-base leading-relaxed text-foreground/80 sm:text-lg">
            {c.intro}
          </p>
        </div>
        <Reveal>
          <MembershipCard priority flippable className="mx-auto max-w-[540px]" showFlipHint />
        </Reveal>
      </Container>
    </section>
  );
}

function Faq({ block }: { block: Extract<Block, { type: "cr_faq" }> }) {
  const c = withCopy(
    {
      eyebrow: "FAQ",
      heading: "Frequently asked",
      accent: "inquiries.",
      intro: "",
      items: mainSite.faqs.map((f) => ({ question: f.q, answer: f.a })),
    },
    { ...copy(block.props), items: block.props.items },
  );
  return (
    <section className="border-t border-line/80 bg-[#050505] py-24 sm:py-32">
      <Container className="grid gap-14 lg:grid-cols-[1fr_1.6fr]">
        <div>
          <Eyebrow>{c.eyebrow}</Eyebrow>
          <h2 className="font-serif text-4xl font-medium tracking-tight text-white sm:text-5xl">
            <TwoTone heading={c.heading} accent={c.accent} />
          </h2>
          {c.intro && <p className="mt-4 text-sm leading-relaxed text-muted">{c.intro}</p>}
        </div>
        <div className="divide-y divide-line/60 border-y border-line/60">
          {c.items.map((f, i) => (
            <details key={i} className="group py-6">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-6 text-lg font-medium text-foreground transition-colors group-hover:text-gold-light [&::-webkit-details-marker]:hidden">
                <span>{f.question}</span>
                <span
                  aria-hidden="true"
                  className="font-serif text-2xl text-gold transition-transform duration-300 group-open:rotate-45"
                >
                  +
                </span>
              </summary>
              <p className="mt-4 max-w-xl whitespace-pre-line text-sm leading-relaxed text-foreground/75 sm:text-base">
                {f.answer}
              </p>
            </details>
          ))}
        </div>
      </Container>
    </section>
  );
}

/** The organization's plans in the shape of the main site's. */
function orgPlans(ctx: BlockContext): ApiPlan[] | null {
  return (
    ctx.membership?.plans.map((p) => ({
      id: p.id,
      code: p.id,
      name: p.name,
      description: p.description,
      duration_months: p.duration_months,
      price: p.price,
      benefits: p.benefits,
    })) ?? null
  );
}

function Pending() {
  return <section aria-busy="true" className="min-h-64 bg-[#090807]" />;
}

function Body({ block, ctx }: { block: Block; ctx: BlockContext }): ReactNode {
  switch (block.type) {
    case "cr_hero": {
      const props = block.props;
      const slides = (props.slides ?? []).flatMap((s, i) => {
        const image = url(ctx.media, s.image);
        if (!image) return [];
        const label = s.label || s.title || `Slide ${i + 1}`;
        return [
          {
            id: `${s.image}-${i}`,
            image,
            shortTitle: label,
            title: s.title || label,
            region: s.region || "",
            category: label,
            highlight: s.highlight || "",
          },
        ];
      });
      return (
        <Hero
          content={{
            ...copy(props),
            primary: link(props.primary_cta),
            secondary: link(props.secondary_cta),
            rating: props.rating,
            members: props.members,
            slides,
          }}
        />
      );
    }
    case "cr_stats":
      return <Stats items={block.props.items} />;
    case "cr_categories":
      return <Discover content={copy(block.props)} />;
    case "cr_partners":
      return (
        <FeaturedPartners content={{ ...copy(block.props), button: link(block.props.button) }} />
      );
    case "cr_offers":
      return <SpecialOffers content={{ ...copy(block.props), button: link(block.props.button) }} />;
    case "cr_experiences":
      return (
        <Experiences
          content={{
            ...copy(block.props),
            tag: block.props.tag,
            items: block.props.items?.map((e) => ({
              title: e.title,
              note: e.text,
              img: url(ctx.media, e.image),
              href: link(e.link)?.href,
            })),
          }}
        />
      );
    case "cr_membership": {
      if (!ctx.membership) return <Pending />;
      const plan = [...ctx.membership.plans].sort(
        (a, b) => b.duration_months - a.duration_months,
      )[0];
      const button = link(block.props.button);
      return (
        <MembershipSection
          showCta={button !== null}
          content={{
            ...copy(block.props),
            note: block.props.note,
            button,
          }}
          benefits={plan?.benefits ?? ctx.membership.benefits.map((b) => b.title)}
        />
      );
    }
    case "cr_steps":
      return (
        <HowItWorks
          content={{
            ...copy(block.props),
            steps: block.props.items?.map((s) => ({
              subtitle: s.label,
              title: s.title,
              body: s.text,
            })),
          }}
        />
      );
    case "cr_qr":
      return (
        <QrExperience
          content={{
            ...copy(block.props),
            stages: block.props.items?.map((s) => ({ title: s.title, body: s.text })),
            result: block.props.result,
            resultLabel: block.props.result_label,
            resultNote: block.props.result_note,
          }}
        />
      );
    case "cr_partner_cta":
      return (
        <PartnerCta
          content={{
            ...copy(block.props),
            button: link(block.props.button),
            note: block.props.note,
            image: url(ctx.media, block.props.image),
          }}
        />
      );
    case "cr_page_hero": {
      const c = copy(block.props);
      return (
        <PageHero
          compact={block.props.size !== "large"}
          eyebrow={c.eyebrow ?? undefined}
          title={<TwoTone heading={c.heading} accent={c.accent} />}
          description={c.intro ?? undefined}
          crumbs={block.props.crumb ? [{ name: block.props.crumb, path: "#" }] : undefined}
        />
      );
    }
    case "cr_partner_directory":
      return (
        <Container className="py-6 sm:py-10">
          <Suspense fallback={<PartnerGridSkeleton />}>
            <PartnerDirectory basePath={ctx.path ?? `/${ctx.site.organization.slug}/partners`} />
          </Suspense>
        </Container>
      );
    case "cr_offer_list":
      return (
        <Suspense
          fallback={
            <Container className="py-16">
              <PartnerGridSkeleton />
            </Container>
          }
        >
          <OffersView />
        </Suspense>
      );
    case "cr_membership_hero":
      return <MembershipHero block={block} />;
    case "cr_plans": {
      const plans = orgPlans(ctx);
      if (!plans) return <Pending />;
      const open = ctx.membership?.registration_open;
      const button =
        link(block.props.button) ??
        (open && ctx.membership
          ? { label: "Apply for membership", href: ctx.membership.register_path }
          : null);
      return (
        <MembershipPlans
          plans={plans}
          content={{ button, label: block.props.label, note: block.props.note }}
        />
      );
    }
    case "cr_faq":
      return <Faq block={block} />;
    case "cr_button": {
      const button = link(block.props.button);
      if (!button) return null;
      return (
        <Container className="pb-16 pt-4 text-center">
          <Button href={button.href} size="lg" arrow>
            {button.label}
          </Button>
          {block.props.note && (
            <p className="mt-6 whitespace-pre-line text-sm text-muted">{block.props.note}</p>
          )}
        </Container>
      );
    }
    default:
      return null;
  }
}

/** One main-site section, in the main site's colours and type whatever the organization theme. */
export function MainSiteBlockView({ block, ctx }: { block: Block; ctx: BlockContext }) {
  return (
    <div className="bg-[#050505] font-sans text-base font-normal text-[#f7f4ed]">
      <CardArtProvider
        front={ctx.site.branding.assets.card_front?.url}
        back={ctx.site.branding.assets.card_back?.url}
      >
        <Body block={block} ctx={ctx} />
      </CardArtProvider>
    </div>
  );
}
