import Image from "next/image";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif, Eyebrow } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { PartnerCta } from "@/components/sections/PartnerCta";
import { images } from "@/lib/images";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "About",
  description:
    "Ceylon Rewards is a membership that opens doors to Sri Lanka's best places, and a way to discover them.",
  path: "/about",
});

const blocks = [
  {
    eyebrow: "What it is",
    title: "One card, an island of privileges.",
    body: "Ceylon Rewards is an annual membership that unlocks exclusive benefits at carefully chosen restaurants, hotels, spas, salons, cafés and boutiques across Sri Lanka.",
    img: images.hotels2,
  },
  {
    eyebrow: "Why it exists",
    title: "Because the best places deserve to be found.",
    body: "Great local businesses are everywhere, but easy to overlook. We exist to connect people who love to explore with the places worth knowing, and to reward both for it.",
    img: images.cafes2,
  },
  {
    eyebrow: "The ecosystem",
    title: "Partners we would visit ourselves.",
    body: "Every partner is chosen for quality and character. Members enjoy real benefits, partners welcome guests who return.",
    img: images.restaurants2,
  },
];

export default function AboutPage() {
  return (
    <>
      <PageHero
        eyebrow="About"
        title={
          <>
            More than a card. <Serif>A way to discover Sri Lanka.</Serif>
          </>
        }
        crumbs={[{ name: "About", path: "/about" }]}
      />
      <Container className="space-y-24 py-24 sm:space-y-32">
        {blocks.map((b, i) => (
          <Reveal
            key={b.eyebrow}
            className={`grid items-center gap-10 lg:grid-cols-2 lg:gap-20 ${i % 2 ? "lg:[&>*:first-child]:order-2" : ""}`}
          >
            <div className="relative aspect-[4/5] overflow-hidden rounded-3xl border border-line sm:aspect-[5/4]">
              <Image
                src={b.img}
                alt=""
                fill
                sizes="(min-width:1024px) 50vw, 100vw"
                className="object-cover"
              />
              <div
                aria-hidden
                className="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"
              />
            </div>
            <div>
              <Eyebrow>{b.eyebrow}</Eyebrow>
              <h2 className="text-balance font-serif text-4xl font-medium leading-tight sm:text-5xl">
                {b.title}
              </h2>
              <p className="mt-6 max-w-md text-lg leading-relaxed text-foreground/70">{b.body}</p>
            </div>
          </Reveal>
        ))}
        <Reveal className="mx-auto max-w-3xl border-y border-line py-16 text-center">
          <Eyebrow>Our vision</Eyebrow>
          <p className="font-serif text-3xl font-medium leading-snug sm:text-5xl">
            A Sri Lanka where every outing feels a little more{" "}
            <em className="text-gold-gradient">rewarding.</em>
          </p>
        </Reveal>
      </Container>
      <PartnerCta />
    </>
  );
}
