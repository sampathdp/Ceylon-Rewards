import type { Branding, ColorKey } from "./types";

/**
 * Turns an organization's branding into CSS custom properties for its website. Every value is
 * re-checked here (HEX colours, known font keys, bounded numbers) so a bad API answer can never
 * inject CSS: anything unexpected falls back to the Ceylon Rewards defaults (the main website's
 * near-black and gold look, Cinzel headings and Manrope text).
 */

export const DEFAULT_COLORS: Record<ColorKey, string> = {
  primary: "#0B0C10",
  secondary: "#DFB74A",
  accent: "#DFB74A",
  background: "#050505",
  surface: "#0B0C10",
  text: "#F5F5F7",
  text_muted: "#8B8E96",
  button: "#DFB74A",
  link: "#F5DC8E",
};

/** Font keys of the API's controlled library mapped to the CSS variables `fonts.ts` declares. */
export const FONT_VARIABLES: Record<string, string> = {
  manrope: "var(--org-font-manrope)",
  inter: "var(--org-font-inter)",
  poppins: "var(--org-font-poppins)",
  montserrat: "var(--org-font-montserrat)",
  "dm-sans": "var(--org-font-dm-sans)",
  cinzel: "var(--org-font-cinzel)",
  "work-sans": "var(--org-font-work-sans)",
  nunito: "var(--org-font-nunito)",
  "playfair-display": "var(--org-font-playfair)",
  lora: "var(--org-font-lora)",
  merriweather: "var(--org-font-merriweather)",
  "cormorant-garamond": "var(--org-font-cormorant)",
  "source-serif": "var(--org-font-source-serif)",
  system: 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
};

const HEX = /^#[0-9a-fA-F]{6}$/;

export function safeColor(value: string | null | undefined, fallback: string): string {
  return typeof value === "string" && HEX.test(value) ? value : fallback;
}

function fontStack(key: string | null | undefined, fallback: string): string {
  const family = key ? FONT_VARIABLES[key] : undefined;
  return `${family ?? FONT_VARIABLES[fallback]}, system-ui, sans-serif`;
}

function bounded(value: number | null | undefined, min: number, max: number, fallback: number) {
  return typeof value === "number" && Number.isFinite(value) && value >= min && value <= max
    ? value
    : fallback;
}

/** Relative luminance check: dark text on light colours, white text on dark ones. */
export function readableOn(hex: string): string {
  const [r, g, b] = [1, 3, 5].map((i) => {
    const c = parseInt(hex.slice(i, i + 2), 16) / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.45 ? "#111111" : "#FFFFFF";
}

export const CONTAINER_WIDTHS = { narrow: "960px", standard: "1180px", wide: "1360px" } as const;

export function themeVars(branding: Branding | null | undefined): Record<string, string> {
  const colors = Object.fromEntries(
    (Object.keys(DEFAULT_COLORS) as ColorKey[]).map((key) => [
      key,
      safeColor(branding?.colors?.[key], DEFAULT_COLORS[key]),
    ]),
  ) as Record<ColorKey, string>;
  const t = branding?.typography;
  const a = branding?.appearance;
  const width = a?.container_width && CONTAINER_WIDTHS[a.container_width];

  return {
    "--org-primary": colors.primary,
    // Prices and figures use the primary colour, unless it would disappear on the page background
    // (a dark primary on a dark site): then the accent stands in.
    "--org-emphasis":
      readableOn(colors.primary) !== readableOn(colors.background) ? colors.primary : colors.accent,
    "--org-on-primary": readableOn(colors.primary),
    "--org-secondary": colors.secondary,
    "--org-on-secondary": readableOn(colors.secondary),
    "--org-accent": colors.accent,
    "--org-bg": colors.background,
    "--org-surface": colors.surface,
    "--org-text": colors.text,
    "--org-muted": colors.text_muted,
    "--org-button": colors.button,
    "--org-on-button": readableOn(colors.button),
    "--org-link": colors.link,
    "--org-heading-font": fontStack(t?.heading_font, "cinzel"),
    "--org-body-font": fontStack(t?.body_font, "manrope"),
    "--org-nav-font": fontStack(t?.nav_font ?? t?.body_font, "manrope"),
    "--org-base-size": `${bounded(t?.base_font_size, 14, 20, 16)}px`,
    "--org-heading-scale": String(bounded(t?.heading_scale, 1.1, 1.6, 1.25)),
    "--org-heading-weight": String(bounded(t?.heading_weight, 500, 800, 600)),
    "--org-body-weight": String(bounded(t?.body_weight, 300, 500, 400)),
    "--org-radius": `${bounded(a?.border_radius, 0, 24, 16)}px`,
    "--org-container": width ?? CONTAINER_WIDTHS.standard,
  };
}
