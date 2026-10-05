import { Eye, Gem, Globe2, Users } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif, Eyebrow } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import { EnquiryForm } from "@/components/ui/EnquiryForm";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Become a Partner",
  description:
    "Join the Ceylon Rewards network and put your business in front of members who love to discover.",
  path: "/become-a-partner",
});

const perks = [
  {
    icon: Eye,
    title: "Increased visibility",
    body: "Be featured to members actively looking for new places.",
  },
  { icon: Users, title: "Member traffic", body: "Welcome guests who return, and bring others." },
  {
    icon: Globe2,
    title: "Digital discovery",
    body: "A dedicated page, offer and location on our platform.",
  },
  {
    icon: Gem,
    title: "Premium positioning",
    body: "Sit alongside a curated network of quality businesses.",
  },
];
const requirements = [
  "Registered business in Sri Lanka",
  "Commitment to a clear member offer",
  "Quality service standards",
  "Staff briefed on QR verification",
];

export default function BecomePartnerPage() {
  return (
    <>
      <PageHero
        eyebrow="For businesses"
        title={
          <>
            Put your business in front of people who <Serif>love to discover.</Serif>
          </>
        }
        crumbs={[{ name: "Become a Partner", path: "/become-a-partner" }]}
      />
      <Container className="py-20">
        <div className="grid gap-px overflow-hidden rounded-3xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
          {perks.map((p, i) => {
            const Icon = p.icon;
            return (
              <Reveal key={p.title} delay={i * 0.06} className="bg-surface p-8">
                <Icon aria-hidden className="size-7 text-gold" strokeWidth={1.25} />
                <h2 className="mt-6 text-lg font-semibold">{p.title}</h2>
                <p className="mt-2 text-sm leading-relaxed text-foreground/65">{p.body}</p>
              </Reveal>
            );
          })}
        </div>
      </Container>
      <Container className="grid gap-16 pb-20 lg:grid-cols-[1fr_1.4fr]">
        <div>
          <Eyebrow>Requirements</Eyebrow>
          <ul className="space-y-4">
            {requirements.map((r) => (
              <li key={r} className="flex gap-3 text-foreground/80">
                <span aria-hidden className="mt-2.5 size-1 shrink-0 rounded-full bg-gold" />
                {r}
              </li>
            ))}
          </ul>
        </div>
        <div id="apply" className="scroll-mt-28">
          <Eyebrow>Apply</Eyebrow>
          <EnquiryForm
            kind="partner_enquiry"
            submitLabel="Become a Partner"
            successTitle="Application received."
            successBody="Our partnerships team will be in touch shortly."
            fields={[
              { name: "business", label: "Business name", required: true, half: true },
              { name: "contact", label: "Contact person", required: true, half: true },
              { name: "email", label: "Email", type: "email", required: true, half: true },
              { name: "phone", label: "Phone", type: "tel", required: true, half: true },
              { name: "location", label: "Location", half: true },
              { name: "category", label: "Business type", half: true },
              { name: "offer", label: "Proposed member offer", type: "textarea" },
            ]}
          />
        </div>
      </Container>
    </>
  );
}
