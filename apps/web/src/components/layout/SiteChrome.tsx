import type { ReactNode } from "react";
import { Navbar } from "@/components/layout/Navbar";
import { Footer } from "@/components/layout/Footer";
import { SearchProvider } from "@/components/search/SearchProvider";
import { JsonLd } from "@/components/seo/JsonLd";
import { CursorSpotlight } from "@/components/ui/CursorSpotlight";
import { WelcomeGate } from "@/components/layout/WelcomeGate";
import { organizationLd } from "@/lib/seo";

/** Navigation, search, footer and the skip link around a normal website page. */
export function SiteChrome({ children }: { children: ReactNode }) {
  return (
    <>
      <CursorSpotlight />
      <JsonLd data={organizationLd} />
      <a
        href="#main"
        className="sr-only font-semibold shadow-lg focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:rounded-full focus:bg-gold focus:px-5 focus:py-3 focus:text-black"
      >
        Skip to content
      </a>
      <SearchProvider>
        <Navbar />
        <main id="main">{children}</main>
        <Footer />
      </SearchProvider>
      <WelcomeGate />
    </>
  );
}
