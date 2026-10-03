import type { ReactNode } from "react";
import { Container } from "@/components/ui/Container";
import { Breadcrumb, type Crumb } from "@/components/ui/Breadcrumb";
import { Eyebrow } from "@/components/ui/SectionHeading";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";

type Props = {
  eyebrow?: string;
  title: ReactNode;
  description?: string;
  crumbs?: Crumb[];
  children?: ReactNode;
};

export function PageHero({
  eyebrow,
  title,
  description,
  crumbs,
  children,
}: Props) {
  return (
    <section className="relative isolate border-b border-line/80 pb-16 pt-36 sm:pt-44 overflow-hidden bg-[#050505]">
      {/* Ambient background gold glow & particles */}
      <div
        aria-hidden="true"
        className="absolute inset-x-0 top-0 -z-20 h-full bg-[radial-gradient(ellipse_at_top_right,rgba(212,175,55,0.12),transparent_65%)]"
      />
      <LuxuryParticles quantity={30} className="-z-10 opacity-60" />

      <Container>
        {crumbs && (
          <div className="mb-10">
            <Breadcrumb items={crumbs} />
          </div>
        )}
        {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
        <h1 className="max-w-4xl text-balance text-4xl font-semibold leading-[1.05] tracking-tight sm:text-6xl lg:text-7xl">
          {title}
        </h1>
        {description && (
          <p className="mt-6 max-w-xl text-base leading-relaxed text-foreground/75 sm:text-lg">
            {description}
          </p>
        )}
        {children}
      </Container>
    </section>
  );
}
