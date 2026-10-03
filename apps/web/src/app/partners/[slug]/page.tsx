import Image from "next/image";
import { notFound } from "next/navigation";
import { Clock, MapPin, Sparkles } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { Breadcrumb } from "@/components/ui/Breadcrumb";
import { Monogram, Pill } from "@/components/ui/Badge";
import { Eyebrow } from "@/components/ui/SectionHeading";
import { PartnerCard } from "@/components/cards/PartnerCard";
import { RedeemButton } from "@/components/partners/RedeemButton";
import { JsonLd } from "@/components/seo/JsonLd";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";
import { activePartners, getPartner, similarPartners } from "@/lib/data/partners";
import { getCategory } from "@/lib/data/categories";
import { pageMetadata } from "@/lib/seo";
import { site } from "@/lib/data/site";

export const dynamicParams = false;
export const generateStaticParams = () => activePartners().map((p) => ({ slug: p.slug }));

export async function generateMetadata({ params }: PageProps<"/partners/[slug]">) {
  const { slug } = await params;
  const p = getPartner(slug);
  if (!p) return {};
  return pageMetadata({
    title: `${p.name} — ${p.discount}% member benefit`,
    description: `${p.offerDescription} ${p.location}.`,
    path: `/partners/${p.slug}`,
    image: p.coverImage,
  });
}

export default async function PartnerPage({ params }: PageProps<"/partners/[slug]">) {
  const { slug } = await params;
  const p = getPartner(slug);
  if (!p) notFound();
  const cat = getCategory(p.category);
  const similar = similarPartners(p);

  const ld = {
    "@context": "https://schema.org",
    "@type": "LocalBusiness",
    name: p.name,
    description: p.description,
    image: p.coverImage,
    url: `${site.url}/partners/${p.slug}`,
    address: {
      "@type": "PostalAddress",
      addressLocality: p.location,
      addressRegion: p.district,
      addressCountry: "LK",
    },
    makesOffer: {
      "@type": "Offer",
      name: p.offerTitle,
      description: p.offerDescription,
    },
  };

  return (
    <>
      <JsonLd data={ld} />

      {/* Cinematic Partner Hero */}
      <section className="relative isolate flex min-h-[75svh] items-end overflow-hidden pt-36 pb-16 bg-[#050505]">
        <Image
          src={p.coverImage}
          alt={`${p.name} — ${cat?.name}`}
          fill
          priority
          sizes="100vw"
          className="-z-30 object-cover filter brightness-[0.75] contrast-[1.08]"
        />

        {/* Cinematic Vignettes */}
        <div
          aria-hidden="true"
          className="absolute inset-0 -z-20 bg-gradient-to-t from-[#050505] via-[#050505]/60 to-[#050505]/40"
        />
        <div
          aria-hidden="true"
          className="absolute inset-0 -z-20 bg-gradient-to-r from-[#050505]/90 via-[#050505]/50 to-transparent"
        />

        <LuxuryParticles quantity={35} className="-z-10 opacity-70" />

        <Container className="w-full">
          <Breadcrumb
            items={[
              { name: "Partners", path: "/partners" },
              { name: p.name, path: `/partners/${p.slug}` },
            ]}
          />

          <div className="mt-8 flex flex-col justify-between gap-10 lg:flex-row lg:items-end">
            <div>
              <Monogram text={p.logoText} className="mb-6 size-16 text-xl" />
              <div className="flex flex-wrap gap-2.5">
                <Pill>{cat?.name}</Pill>
                <Pill>{p.district}</Pill>
                <span className="inline-flex items-center gap-1 rounded-full border border-gold/40 bg-gold/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-gold-light">
                  <Sparkles className="size-2.5 text-gold" />
                  Verified Partner
                </span>
              </div>

              <h1 className="mt-5 text-balance text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl text-white">
                {p.name}
              </h1>

              <p className="mt-4 flex items-center gap-2 text-foreground/80 sm:text-lg">
                <MapPin aria-hidden="true" className="size-4 text-gold" strokeWidth={1.75} />
                {p.location}, {p.district}
              </p>
            </div>

            {/* Prominent Member Benefit Seal & Redeem CTA */}
            <div className="flex items-center gap-8 rounded-[28px] border border-gold/40 bg-[#0b0b0b]/85 p-8 shadow-[0_30px_70px_-20px_rgba(0,0,0,0.95),0_0_40px_-10px_rgba(212,175,55,0.2)] backdrop-blur-2xl">
              <div>
                <p className="font-serif text-6xl font-medium leading-none text-gold-gradient sm:text-7xl">
                  {p.discount}%
                </p>
                <p className="mt-2 text-[10px] font-semibold uppercase tracking-[0.28em] text-gold-light sm:text-[11px]">
                  Member Privilege
                </p>
              </div>
              <RedeemButton partner={p.name} discount={p.discount} />
            </div>
          </div>
        </Container>
      </section>

      {/* Details & Sidebar */}
      <Container className="grid gap-16 py-20 lg:grid-cols-[1.5fr_1fr]">
        <div className="space-y-16">
          <section>
            <Eyebrow>About the Establishment</Eyebrow>
            <p className="max-w-2xl text-xl leading-relaxed text-foreground/90 font-light">
              {p.description}
            </p>
          </section>

          <section>
            <Eyebrow>Offer Details</Eyebrow>
            <h2 className="font-serif text-3xl font-medium text-white sm:text-4xl">
              {p.offerTitle}
            </h2>
            <p className="mt-4 max-w-2xl text-base leading-relaxed text-foreground/75 sm:text-lg">
              {p.offerDescription}
            </p>
          </section>

          <section>
            <Eyebrow>Privilege Terms & Conditions</Eyebrow>
            <ul className="max-w-2xl space-y-3.5 text-sm text-foreground/75 sm:text-base">
              {p.terms.map((t) => (
                <li key={t} className="flex items-start gap-3">
                  <span
                    aria-hidden="true"
                    className="mt-2 size-1.5 shrink-0 rounded-full bg-gold shadow-[0_0_6px_rgba(212,175,55,0.8)]"
                  />
                  <span>{t}</span>
                </li>
              ))}
            </ul>
          </section>
        </div>

        {/* Sidebar Information */}
        <aside className="space-y-6 self-start lg:sticky lg:top-28">
          <div className="rounded-[28px] border border-gold/30 bg-[#0b0b0b] p-8 shadow-xl">
            <h2 className="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.28em] text-gold">
              <Clock aria-hidden="true" className="size-4" strokeWidth={1.75} />
              Opening Hours
            </h2>
            <dl className="mt-6 space-y-3.5 text-sm">
              {p.openingHours.map((h) => (
                <div
                  key={h.day}
                  className="flex justify-between gap-4 border-b border-line/60 pb-3 last:border-0 last:pb-0"
                >
                  <dt className="text-muted">{h.day}</dt>
                  <dd className="font-medium text-foreground">{h.hours}</dd>
                </div>
              ))}
            </dl>
          </div>

          <div className="rounded-[28px] border border-gold/30 bg-[#0b0b0b] p-8 shadow-xl">
            <h2 className="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.28em] text-gold">
              <MapPin aria-hidden="true" className="size-4" strokeWidth={1.75} />
              Location & Directions
            </h2>
            <p className="mt-5 text-xl font-medium text-white">{p.location}</p>
            <p className="text-sm text-muted">{p.district}, Sri Lanka</p>
            <a
              href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(
                `${p.name} ${p.location} Sri Lanka`,
              )}`}
              target="_blank"
              rel="noopener noreferrer"
              className="mt-6 inline-flex items-center gap-2 rounded-full border border-gold/40 bg-gold/10 px-5 py-2 text-xs font-semibold uppercase tracking-wider text-gold-light hover:bg-gold/20"
            >
              Open in Google Maps →
            </a>
          </div>
        </aside>
      </Container>

      {/* Similar Partners */}
      <Container className="border-t border-line/80 py-20">
        <div className="flex items-end justify-between">
          <div>
            <Eyebrow>Curated Recommendations</Eyebrow>
            <h2 className="font-serif text-3xl font-medium text-white sm:text-4xl">
              Similar establishments worth exploring
            </h2>
          </div>
        </div>
        <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          {similar.map((s) => (
            <PartnerCard key={s.id} partner={s} />
          ))}
        </div>
      </Container>
    </>
  );
}
