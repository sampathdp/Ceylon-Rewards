import {
  Cinzel,
  DM_Sans,
  Cormorant_Garamond,
  Inter,
  Lora,
  Manrope,
  Merriweather,
  Montserrat,
  Nunito,
  Playfair_Display,
  Poppins,
  Source_Serif_4,
  Work_Sans,
} from "next/font/google";

/**
 * The controlled font library for organization websites (the API's `organizations.fonts`).
 * next/font downloads every face at build time and serves it from this site: no request ever
 * goes to a font CDN, and organizations cannot load arbitrary fonts. `preload: false` keeps the
 * faces a website does not use from being fetched; the browser loads only the families the
 * theme's CSS variables actually reference.
 */
// next/font needs literal options in every call (no shared object or spread).
const manrope = Manrope({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-manrope",
});
const inter = Inter({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-inter",
});
const poppins = Poppins({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  weight: ["300", "400", "500", "600", "700", "800"],
  variable: "--org-font-poppins",
});
const montserrat = Montserrat({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-montserrat",
});
const dmSans = DM_Sans({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-dm-sans",
});
const workSans = Work_Sans({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-work-sans",
});
const nunito = Nunito({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-nunito",
});
const cinzel = Cinzel({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  weight: ["400", "500", "600", "700", "800"],
  variable: "--org-font-cinzel",
});
const playfair = Playfair_Display({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-playfair",
});
const lora = Lora({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-lora",
});
const merriweather = Merriweather({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-merriweather",
});
const cormorant = Cormorant_Garamond({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  weight: ["400", "500", "600", "700"],
  variable: "--org-font-cormorant",
});
const sourceSerif = Source_Serif_4({
  subsets: ["latin"],
  display: "swap",
  preload: false,
  variable: "--org-font-source-serif",
});

/** Class names that declare every `--org-font-*` variable; put them on the website's root element. */
export const orgFontVariables = [
  manrope,
  inter,
  poppins,
  montserrat,
  dmSans,
  workSans,
  nunito,
  cinzel,
  playfair,
  lora,
  merriweather,
  cormorant,
  sourceSerif,
]
  .map((font) => font.variable)
  .join(" ");
