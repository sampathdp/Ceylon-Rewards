import { readdirSync, readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { describe, expect, it } from "vitest";
import { RESERVED_SLUGS, isOrganizationSlug, isReservedSlug } from "./reserved";
import { DEFAULT_COLORS, FONT_VARIABLES, readableOn, safeColor, themeVars } from "./theme";
import type { Branding } from "./types";

const root = (path: string) => fileURLToPath(new URL(`../../../${path}`, import.meta.url));

/** Top-level route folders of the app (route groups flattened, dynamic segments skipped). */
function topLevelRoutes(dir: string): string[] {
  return readdirSync(dir, { withFileTypes: true })
    .filter((entry) => entry.isDirectory() && !entry.name.startsWith("["))
    .flatMap((entry) =>
      entry.name.startsWith("(") ? topLevelRoutes(`${dir}/${entry.name}`) : [entry.name],
    );
}

describe("reserved organization slugs", () => {
  it("match the API's list exactly", () => {
    const php = readFileSync(root("../api/config/organizations.php"), "utf8");
    const block = /'reserved_slugs' => \[([\s\S]*?)\]/.exec(php)?.[1] ?? "";
    const api = [...block.matchAll(/'([^']+)'/g)].map((m) => m[1]).sort();
    expect(api.length).toBeGreaterThan(10);
    expect([...RESERVED_SLUGS].sort()).toEqual(api);
  });

  it("cover every top-level page and public folder of the website", () => {
    const paths = [...topLevelRoutes(root("src/app")), ...topLevelRoutes(root("public"))];
    expect(paths).toContain("partners");
    for (const path of paths) expect(isReservedSlug(path), path).toBe(true);
  });

  it("accept well-formed slugs and refuse reserved or malformed ones", () => {
    expect(isOrganizationSlug("acme-bank")).toBe(true);
    for (const bad of [
      "admin",
      "partners",
      "Acme",
      "acme--bank",
      "-acme",
      "ab",
      "acme_bank",
      "a/b",
    ])
      expect(isOrganizationSlug(bad), bad).toBe(false);
  });
});

describe("organization theme", () => {
  const branding = (overrides: Partial<Branding["colors"]> = {}): Branding => ({
    colors: { ...DEFAULT_COLORS, ...overrides },
    typography: {
      heading_font: "poppins",
      body_font: "not-a-font",
      nav_font: null,
      base_font_size: 99,
      heading_scale: 1.3,
      heading_weight: 700,
      body_weight: 400,
    },
    appearance: {
      header_style: "solid",
      footer_style: "dark",
      button_style: "pill",
      border_radius: 8,
      card_style: "shadow",
      container_width: "wide",
      nav_layout: "left",
    },
    assets: {
      logo: null,
      logo_alt: null,
      logo_dark: null,
      favicon: null,
      card_front: null,
      card_back: null,
    },
  });

  it("never lets a colour value inject CSS", () => {
    expect(safeColor("#AABBCC", "#000000")).toBe("#AABBCC");
    for (const bad of ["red", "#abc", "#AABBCC; background:url(x)", "url(x)", ""])
      expect(safeColor(bad, "#000000")).toBe("#000000");
    const vars = themeVars(branding({ primary: "red;}body{display:none" }));
    expect(vars["--org-primary"]).toBe(DEFAULT_COLORS.primary);
  });

  it("uses only fonts from the controlled library and bounded sizes", () => {
    const vars = themeVars(branding());
    expect(vars["--org-heading-font"]).toContain(FONT_VARIABLES.poppins);
    expect(vars["--org-body-font"]).toContain(FONT_VARIABLES.manrope);
    expect(vars["--org-base-size"]).toBe("16px");
    expect(vars["--org-container"]).toBe("1360px");
    expect(vars["--org-radius"]).toBe("8px");
  });

  it("falls back to defaults without branding and picks readable text colours", () => {
    expect(themeVars(null)["--org-primary"]).toBe(DEFAULT_COLORS.primary);
    expect(themeVars(null)["--org-heading-font"]).toContain(FONT_VARIABLES.cinzel);
    expect(readableOn("#FFFFFF")).toBe("#111111");
    expect(readableOn("#14263D")).toBe("#FFFFFF");
  });

  it("keeps prices and figures visible when the primary colour matches a dark background", () => {
    expect(themeVars(null)["--org-emphasis"]).toBe(DEFAULT_COLORS.accent);
    const light = themeVars(branding({ primary: "#14263D", background: "#FFFFFF" }));
    expect(light["--org-emphasis"]).toBe("#14263D");
  });
});
