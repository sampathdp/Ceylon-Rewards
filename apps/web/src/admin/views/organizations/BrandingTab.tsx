"use client";

import { Fragment, useState, type FormEvent } from "react";
import { Button } from "@/admin/components/ui/Button";
import { Card } from "@/admin/components/ui/Card";
import { Field } from "@/admin/components/ui/Field";
import { Alert, SelectField } from "@/admin/components/ui/Form";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { Blocks } from "@/components/org-site/Blocks";
import { orgFontVariables } from "@/components/org-site/fonts";
import { SiteShell } from "@/components/org-site/SiteShell";
import type { Block, Branding, ColorKey, Site } from "@/lib/org-site/types";
import { DEFAULT_COLORS } from "@/lib/org-site/theme";
import { MediaPicker } from "./MediaLibrary";
import { Section, Spinner, orgPath, useAction, useResource, type BrandingResponse } from "./shared";

const COLOR_LABELS: Record<ColorKey, string> = {
  primary: "Primary",
  secondary: "Secondary",
  accent: "Accent",
  background: "Background",
  surface: "Surface",
  text: "Text",
  text_muted: "Muted text",
  button: "Buttons",
  link: "Links",
};

const FONT_LABELS: Record<string, string> = {
  manrope: "Manrope",
  inter: "Inter",
  poppins: "Poppins",
  montserrat: "Montserrat",
  "dm-sans": "DM Sans",
  "work-sans": "Work Sans",
  nunito: "Nunito",
  cinzel: "Cinzel",
  "playfair-display": "Playfair Display",
  lora: "Lora",
  merriweather: "Merriweather",
  "cormorant-garamond": "Cormorant Garamond",
  "source-serif": "Source Serif",
  system: "System font",
};

const SAMPLE: Block[] = [
  {
    id: "sample-hero",
    type: "hero",
    props: {
      heading: "Member privileges, made simple",
      subheading: "A preview of your colours, fonts and buttons.",
      primary_cta: { label: "Apply now", href: "#" },
      secondary_cta: { label: "Learn more", href: "#" },
      size: "compact",
      align: "left",
    },
  },
  {
    id: "sample-cards",
    type: "feature_cards",
    props: {
      heading: "Why join",
      items: [
        { title: "Exclusive offers", text: "Savings at partner venues.", icon: "gift" },
        { title: "Digital card", text: "Always on your phone.", icon: "card" },
        { title: "Trusted partners", text: "Verified across the island.", icon: "shield" },
      ],
    },
  },
  {
    id: "sample-cta",
    type: "cta",
    props: {
      heading: "Ready to join?",
      button: { label: "Register", href: "#" },
      style: "primary",
    },
  },
];

const HEX = /^#[0-9a-fA-F]{6}$/;

export function BrandingTab({ id, name, slug }: { id: string; name: string; slug: string }) {
  const session = useAdminSession();
  const manage = can(session, "organization-branding.manage");
  const resource = useResource<BrandingResponse>(orgPath(id, "/branding"));
  const action = useAction();
  const [draft, setDraft] = useState<Branding | null>(null);
  const branding = draft ?? resource.data;

  if (resource.error) return <Alert>{resource.error}</Alert>;
  if (!branding || !resource.data) return <Spinner />;
  const { fonts, options } = resource.data;
  const update = (next: Branding) => setDraft(next);
  const colors = branding.colors;
  const invalidColor = (Object.keys(COLOR_LABELS) as ColorKey[]).find(
    (k) => !HEX.test(colors[k] ?? ""),
  );

  async function save(event: FormEvent) {
    event.preventDefault();
    if (!branding) return;
    const t = branding.typography;
    const a = branding.appearance;
    const saved = await action.run(
      () =>
        adminApi.put<{ data: BrandingResponse }>(orgPath(id, "/branding"), {
          colors: branding.colors,
          assets: Object.fromEntries(
            Object.entries(branding.assets).map(([k, v]) => [k, v?.id ?? null]),
          ),
          heading_font: t.heading_font,
          body_font: t.body_font,
          nav_font: t.nav_font,
          base_font_size: t.base_font_size,
          heading_scale: t.heading_scale,
          heading_weight: t.heading_weight,
          body_weight: t.body_weight,
          border_radius: a.border_radius,
          header_style: a.header_style,
          footer_style: a.footer_style,
          button_style: a.button_style,
          card_style: a.card_style,
          container_width: a.container_width,
          nav_layout: a.nav_layout,
        }),
      "Branding saved. Published pages use it immediately.",
    );
    if (saved) {
      resource.setData(saved.data);
      setDraft(null);
    }
  }

  const site: Site = {
    organization: { id, slug, name },
    website: {
      status: "draft",
      display_name: name,
      tagline: null,
      language: "en",
      contact: { email: null, phone: null, address: null },
      social_links: [],
      seo: { title: null, description: null },
      version: null,
    },
    branding,
    navigation: {
      header: [
        { label: "Partners", href: "#", external: false, new_tab: false },
        { label: "Offers", href: "#", external: false, new_tab: false },
        { label: "Membership", href: "#", external: false, new_tab: false },
      ],
      footer: [],
    },
    pages: [],
    registration: { open: true },
  };

  const select = (
    label: string,
    value: string | number | null,
    values: (string | number)[],
    onChange: (v: string) => void,
    names?: Record<string, string>,
  ) => (
    <SelectField label={label} value={value ?? ""} onChange={(e) => onChange(e.target.value)}>
      {values.map((v) => (
        <option key={v} value={v}>
          {names?.[String(v)] ?? String(v).replace(/_/g, " ")}
        </option>
      ))}
    </SelectField>
  );

  return (
    <div className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
      <Card>
        <form onSubmit={save}>
          {action.error && <Alert className="mb-4">{action.error}</Alert>}
          {action.success && (
            <Alert tone="ok" className="mb-4">
              {action.success}
            </Alert>
          )}
          <fieldset disabled={!manage || action.busy}>
            <Section title="Logos" sub="Images come from this organization's media library.">
              {(["logo", "logo_alt", "logo_dark", "favicon"] as const).map((key) => (
                <MediaPicker
                  key={key}
                  id={id}
                  label={
                    {
                      logo: "Main logo",
                      logo_alt: "Alternate logo",
                      logo_dark: "Logo on dark",
                      favicon: "Favicon",
                    }[key]
                  }
                  value={branding.assets[key]?.id ?? null}
                  preview={branding.assets[key]}
                  onChange={(media) =>
                    update({
                      ...branding,
                      assets: {
                        ...branding.assets,
                        [key]: media
                          ? {
                              id: media.id,
                              url: media.url,
                              alt: media.alt,
                              width: media.width,
                              height: media.height,
                            }
                          : null,
                      },
                    })
                  }
                />
              ))}
            </Section>
            <Section
              title="Membership card"
              sub="Front and back artwork of the card (about 1.59 : 1, like a bank card), shown in 3D on the website. Empty: the Ceylon Rewards card."
            >
              {(["card_front", "card_back"] as const).map((key) => (
                <MediaPicker
                  key={key}
                  id={id}
                  label={{ card_front: "Card front", card_back: "Card back" }[key]}
                  value={branding.assets[key]?.id ?? null}
                  preview={branding.assets[key]}
                  onChange={(media) =>
                    update({
                      ...branding,
                      assets: {
                        ...branding.assets,
                        [key]: media
                          ? {
                              id: media.id,
                              url: media.url,
                              alt: media.alt,
                              width: media.width,
                              height: media.height,
                            }
                          : null,
                      },
                    })
                  }
                />
              ))}
            </Section>
            <Section title="Colours" sub="HEX colours only. Check contrast in the preview.">
              {(Object.keys(COLOR_LABELS) as ColorKey[]).map((key) => (
                <div key={key} className="flex items-end gap-2">
                  <input
                    type="color"
                    aria-label={`${COLOR_LABELS[key]} colour picker`}
                    value={
                      HEX.test(colors[key] ?? "") ? (colors[key] as string) : DEFAULT_COLORS[key]
                    }
                    onChange={(e) =>
                      update({
                        ...branding,
                        colors: { ...colors, [key]: e.target.value.toUpperCase() },
                      })
                    }
                    className="h-[38px] w-12 shrink-0 cursor-pointer rounded-lg border border-[var(--line)] bg-[var(--bg-3)] p-1"
                  />
                  <div className="flex-1">
                    <Field
                      label={COLOR_LABELS[key]}
                      value={colors[key] ?? ""}
                      maxLength={7}
                      error={HEX.test(colors[key] ?? "") ? undefined : "Use #RRGGBB"}
                      onChange={(e) =>
                        update({
                          ...branding,
                          colors: { ...colors, [key]: e.target.value.toUpperCase() },
                        })
                      }
                    />
                  </div>
                </div>
              ))}
            </Section>
            <Section title="Typography">
              {select(
                "Heading font",
                branding.typography.heading_font,
                fonts,
                (v) =>
                  update({ ...branding, typography: { ...branding.typography, heading_font: v } }),
                FONT_LABELS,
              )}
              {select(
                "Body font",
                branding.typography.body_font,
                fonts,
                (v) =>
                  update({ ...branding, typography: { ...branding.typography, body_font: v } }),
                FONT_LABELS,
              )}
              {select(
                "Navigation font",
                branding.typography.nav_font ?? "",
                ["", ...fonts],
                (v) =>
                  update({
                    ...branding,
                    typography: { ...branding.typography, nav_font: v || null },
                  }),
                { "": "Same as body", ...FONT_LABELS },
              )}
              {select(
                "Base size (px)",
                branding.typography.base_font_size,
                [14, 15, 16, 17, 18, 19, 20],
                (v) =>
                  update({
                    ...branding,
                    typography: { ...branding.typography, base_font_size: Number(v) },
                  }),
              )}
              {select(
                "Heading scale",
                branding.typography.heading_scale,
                [1.1, 1.15, 1.2, 1.25, 1.3, 1.4, 1.5, 1.6],
                (v) =>
                  update({
                    ...branding,
                    typography: { ...branding.typography, heading_scale: Number(v) },
                  }),
              )}
              {select(
                "Heading weight",
                branding.typography.heading_weight,
                [500, 600, 700, 800],
                (v) =>
                  update({
                    ...branding,
                    typography: { ...branding.typography, heading_weight: Number(v) },
                  }),
              )}
              {select("Body weight", branding.typography.body_weight, [300, 400, 500], (v) =>
                update({
                  ...branding,
                  typography: { ...branding.typography, body_weight: Number(v) },
                }),
              )}
            </Section>
            <Section title="Appearance">
              {Object.entries(options).map(([field, values]) => (
                <Fragment key={field}>
                  {select(
                    field.replace(/_/g, " ").replace(/^\w/, (c) => c.toUpperCase()),
                    branding.appearance[field as keyof Branding["appearance"]] as string | null,
                    values,
                    (v) =>
                      update({ ...branding, appearance: { ...branding.appearance, [field]: v } }),
                  )}
                </Fragment>
              ))}
              {select(
                "Corner radius (px)",
                branding.appearance.border_radius,
                [0, 4, 8, 12, 16, 20, 24],
                (v) =>
                  update({
                    ...branding,
                    appearance: { ...branding.appearance, border_radius: Number(v) },
                  }),
              )}
            </Section>
          </fieldset>
          {manage && (
            <div className="flex justify-end gap-2">
              {draft && (
                <Button type="button" variant="ghost" onClick={() => setDraft(null)}>
                  Discard changes
                </Button>
              )}
              <Button type="submit" loading={action.busy} disabled={!!invalidColor}>
                Save branding
              </Button>
            </div>
          )}
        </form>
      </Card>
      <div className="xl:sticky xl:top-4 xl:self-start">
        <p className="eyebrow mb-2">Live preview{draft ? " · unsaved" : ""}</p>
        <div
          className={`${orgFontVariables} max-h-[78vh] overflow-auto rounded-2xl border border-[var(--line)]`}
          aria-label="Branding preview"
        >
          <SiteShell site={site}>
            <Blocks blocks={SAMPLE} ctx={{ site, media: {}, membership: null, preview: true }} />
          </SiteShell>
        </div>
      </div>
    </div>
  );
}
