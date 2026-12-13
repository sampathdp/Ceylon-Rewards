import { Mail, Phone } from "lucide-react";
import { Container } from "@/components/ui/Container";
import { PageHero } from "@/components/sections/PageHero";
import { Serif } from "@/components/ui/SectionHeading";
import { EnquiryForm } from "@/components/ui/EnquiryForm";
import { site } from "@/lib/data/site";
import { pageMetadata } from "@/lib/seo";

export const metadata = pageMetadata({
  title: "Contact",
  description:
    "Questions about membership or partnerships? Get in touch with the Ceylon Rewards team.",
  path: "/contact",
});

export default function ContactPage() {
  return (
    <>
      <PageHero
        eyebrow="Contact"
        title={
          <>
            We&apos;d love to <Serif>hear from you.</Serif>
          </>
        }
        crumbs={[{ name: "Contact", path: "/contact" }]}
      />
      <Container className="grid gap-16 py-20 lg:grid-cols-[1fr_1.4fr]">
        <div className="space-y-6">
          {site.email && (
            <a
              href={`mailto:${site.email}`}
              className="flex items-center gap-4 text-lg transition-colors hover:text-gold-light"
            >
              <Mail aria-hidden className="size-5 text-gold" strokeWidth={1.5} />
              {site.email}
            </a>
          )}
          {site.phone && (
            <a
              href={`tel:${site.phone.replace(/\s/g, "")}`}
              className="flex items-center gap-4 text-lg transition-colors hover:text-gold-light"
            >
              <Phone aria-hidden className="size-5 text-gold" strokeWidth={1.5} />
              {site.phone}
            </a>
          )}
        </div>
        <EnquiryForm
          submitLabel="Send message"
          successTitle="Thank you."
          successBody="Your message is on its way. We will reply shortly."
          fields={[
            { name: "name", label: "Name", required: true, half: true },
            { name: "email", label: "Email", type: "email", required: true, half: true },
            { name: "phone", label: "Phone", type: "tel", half: true },
            { name: "subject", label: "Subject", half: true },
            { name: "message", label: "Message", type: "textarea", required: true },
          ]}
        />
      </Container>
    </>
  );
}
