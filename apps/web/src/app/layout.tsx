import type { Metadata, Viewport } from "next";
import { Manrope, Cinzel, Cinzel_Decorative, Cormorant_Garamond } from "next/font/google";
import "./globals.css";
import { site } from "@/lib/data/site";

const manrope = Manrope({
  variable: "--font-manrope",
  subsets: ["latin"],
  display: "swap",
});

const cinzel = Cinzel({
  variable: "--font-cinzel",
  subsets: ["latin"],
  weight: ["400", "500", "600", "700", "800"],
  display: "swap",
});

const cinzelDecorative = Cinzel_Decorative({
  variable: "--font-cinzel-decorative",
  subsets: ["latin"],
  weight: ["400", "700"],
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
    images: ["/brand/rewards-logo.png"],
  },
  twitter: {
    card: "summary_large_image",
    title: "Ceylon Rewards",
    description: site.description,
    images: ["/brand/rewards-logo.png"],
  },
};

export const viewport: Viewport = {
  themeColor: "#050505",
  colorScheme: "dark",
};

/**
 * The shell shared by every page: document, fonts, colours. The site's navigation,
 * footer and search live in `components/layout/SiteChrome` (used by the `(site)` route
 * group), so the card-verification page can ship none of that code and load instantly.
 */
export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html
      lang="en"
      className={`${manrope.variable} ${cinzel.variable} ${cinzelDecorative.variable} ${cormorant.variable}`}
    >
      <body className="relative min-h-screen bg-[#050505] text-[#f7f4ed]">{children}</body>
    </html>
  );
}
