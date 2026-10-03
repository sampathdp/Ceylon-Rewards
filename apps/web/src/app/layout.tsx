import type { Metadata, Viewport } from "next";
import { Manrope, Cormorant_Garamond } from "next/font/google";
import "./globals.css";
import { Navbar } from "@/components/layout/Navbar";
import { Footer } from "@/components/layout/Footer";
import { SearchProvider } from "@/components/search/SearchProvider";
import { JsonLd } from "@/components/seo/JsonLd";
import { CursorSpotlight } from "@/components/ui/CursorSpotlight";
import { activePartners } from "@/lib/data/partners";
import { site } from "@/lib/data/site";
import { organizationLd } from "@/lib/seo";

const manrope = Manrope({
  variable: "--font-manrope",
  subsets: ["latin"],
  display: "swap",
});

const cormorant = Cormorant_Garamond({
  variable: "--font-cormorant",
  subsets: ["latin"],
  weight: ["400", "500", "600"],
  style: ["normal", "italic"],
  display: "swap",
});

export const metadata: Metadata = {
  metadataBase: new URL(site.url),
  title: {
    default: "Ceylon Rewards — Discover the better side of Ceylon",
    template: "%s | Ceylon Rewards",
  },
  description: site.description,
  applicationName: site.name,
  alternates: { canonical: "/" },
  openGraph: {
    siteName: site.name,
    type: "website",
    locale: "en_LK",
    title: "Ceylon Rewards",
    description: site.description,
    images: ["/brand/logo.png"],
  },
  twitter: {
    card: "summary_large_image",
    title: "Ceylon Rewards",
    description: site.description,
    images: ["/brand/logo.png"],
  },
};

export const viewport: Viewport = {
  themeColor: "#050505",
  colorScheme: "dark",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  const items = activePartners().map(
    ({ slug, name, category, location, district, discount, tags, coverImage }) => ({
      slug,
      name,
      category,
      location,
      district,
      discount,
      tags,
      coverImage,
    }),
  );

  return (
    <html lang="en" className={`${manrope.variable} ${cormorant.variable}`}>
      <body className="min-h-screen relative bg-[#050505] text-[#f7f4ed]">
        <CursorSpotlight />
        <JsonLd data={organizationLd} />
        <a
          href="#main"
          className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:rounded-full focus:bg-gold focus:px-5 focus:py-3 focus:text-black font-semibold shadow-lg"
        >
          Skip to content
        </a>
        <SearchProvider items={items}>
          <Navbar />
          <main id="main">{children}</main>
          <Footer />
        </SearchProvider>
      </body>
    </html>
  );
}
