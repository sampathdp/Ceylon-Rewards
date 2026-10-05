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
  compact?: boolean;
};

export function PageHero({
  eyebrow,
  title,
  description,
  crumbs,
  children,
  compact = false,
}: Props) {
  return (
    <section
      className={`relative isolate border-b border-white/10 overflow-hidden bg-black ${compact ? "pb-6 pt-24 sm:pt-28" : "pb-10 pt-28 sm:pt-36"}`}
    >
      {/* Subtle ambient light & particles */}
      <div
        aria-hidden="true"
        className="absolute inset-x-0 top-0 -z-20 h-full bg-[radial-gradient(ellipse_at_top_right,rgba(223,183,74,0.04),transparent_65%)]"
      />
      <LuxuryParticles quantity={15} className="-z-10 opacity-30" />

      <Container>
        {crumbs && (
          <div className={compact ? "mb-4" : "mb-6"}>
            <Breadcrumb items={crumbs} />
          </div>
        )}
        {eyebrow && <Eyebrow>{eyebrow}</Eyebrow>}
        <h1
          className={`max-w-4xl text-balance font-semibold leading-[1.05] tracking-tight ${compact ? "text-3xl sm:text-5xl lg:text-5xl" : "text-4xl sm:text-6xl lg:text-7xl"}`}
        >
          {title}
        </h1>
        {description && (
          <p
            className={`max-w-xl leading-relaxed text-foreground/75 ${compact ? "mt-2.5 text-sm sm:text-base" : "mt-4 text-base sm:text-lg"}`}
          >
            {description}
          </p>
        )}
        {children}
      </Container>
    </section>
  );
}
