/**
 * Shapes of the organization website API (`/public/sites/*` and the admin preview), mirroring
 * apps/api/app/Modules/Organizations/Services/SitePresenter.php. Content is structured JSON blocks:
 * every text field is plain text and is rendered as text, never as HTML.
 */

export type SiteImage = {
  id: string;
  url: string | null;
  alt: string | null;
  width: number | null;
  height: number | null;
};

export type SiteLink = { label: string; href: string };

export type ColorKey =
  | "primary"
  | "secondary"
  | "accent"
  | "background"
  | "surface"
  | "text"
  | "text_muted"
  | "button"
  | "link";

export type Branding = {
  colors: Record<ColorKey, string | null>;
  typography: {
    heading_font: string | null;
    body_font: string | null;
    nav_font: string | null;
    base_font_size: number | null;
    heading_scale: number | null;
    heading_weight: number | null;
    body_weight: number | null;
  };
  appearance: {
    header_style: "solid" | "transparent" | "minimal" | null;
    footer_style: "simple" | "columns" | "dark" | null;
    button_style: "solid" | "outline" | "pill" | null;
    border_radius: number | null;
    card_style: "flat" | "bordered" | "shadow" | null;
    container_width: "narrow" | "standard" | "wide" | null;
    nav_layout: "left" | "center" | "split" | null;
  };
  assets: Record<
    "logo" | "logo_alt" | "logo_dark" | "favicon" | "card_front" | "card_back",
    SiteImage | null
  >;
};

export type NavLink = { label: string; href: string; external: boolean; new_tab: boolean };

export type Site = {
  organization: { id: string; slug: string; name: string };
  website: {
    status: string | null;
    display_name: string;
    tagline: string | null;
    language: string;
    contact: { email: string | null; phone: string | null; address: string | null };
    social_links: { platform: string; url: string }[];
    seo: { title: string | null; description: string | null };
    version: number | null;
  };
  branding: Branding;
  navigation: { header: NavLink[]; footer: NavLink[] };
  pages: { slug: string; path: string; title: string; template: string }[];
  registration: { open: boolean };
};

export type RichNode =
  { type: "paragraph" | "heading" | "quote"; text: string } | { type: "list"; items: string[] };

type Props<T extends string, P> = { id: string; type: T; props: P };

type CatalogueProps = {
  heading?: string | null;
  intro?: string | null;
  mode?: "featured" | "all";
  limit?: number;
  show_search?: boolean;
};

export type Block =
  | Props<
      "hero",
      {
        heading: string;
        subheading?: string | null;
        image?: string | null;
        primary_cta?: SiteLink | null;
        secondary_cta?: SiteLink | null;
        size?: "full" | "compact";
        align?: "left" | "center";
      }
    >
  | Props<"rich_text", { heading?: string | null; content: RichNode[] }>
  | Props<"image", { image: string; caption?: string | null; width?: "contained" | "full" }>
  | Props<
      "image_text",
      {
        heading?: string | null;
        text?: string | null;
        image: string;
        image_side?: "left" | "right";
        cta?: SiteLink | null;
      }
    >
  | Props<
      "feature_cards",
      {
        heading?: string | null;
        intro?: string | null;
        items: { title: string; text?: string | null; icon?: string | null }[];
      }
    >
  | Props<"partner_grid", CatalogueProps>
  | Props<"offer_grid", CatalogueProps>
  | Props<
      "membership_plans",
      {
        heading?: string | null;
        intro?: string | null;
        show_eligibility?: boolean;
        show_register?: boolean;
      }
    >
  | Props<
      "cta",
      {
        heading: string;
        text?: string | null;
        button: SiteLink;
        style?: "primary" | "secondary" | "outline";
      }
    >
  | Props<"stats", { heading?: string | null; items: { value: string; label: string }[] }>
  | Props<
      "testimonials",
      { heading?: string | null; items: { quote: string; name: string; role?: string | null }[] }
    >
  | Props<
      "contact",
      {
        heading?: string | null;
        text?: string | null;
        show_email?: boolean;
        show_phone?: boolean;
        show_address?: boolean;
      }
    >
  | Props<"faq", { heading?: string | null; items: { question: string; answer: string }[] }>
  | Props<"spacer", { size?: "sm" | "md" | "lg" }>
  | MainSiteBlock;

/** Editable text shared by the main-site section blocks; anything left out uses the main site's. */
type Copy = {
  eyebrow?: string | null;
  heading?: string | null;
  /** The gold serif part of the heading. */
  heading_accent?: string | null;
  intro?: string | null;
};

/**
 * Blocks that render the Ceylon Rewards website's own sections (components/sections), with the
 * text, images and links an administrator sets. Their names start with `cr_`.
 */
export type MainSiteBlock =
  | Props<
      "cr_hero",
      Copy & {
        primary_cta?: SiteLink | null;
        secondary_cta?: SiteLink | null;
        rating?: string | null;
        members?: string | null;
        slides?: {
          image: string;
          label?: string | null;
          title?: string | null;
          region?: string | null;
          highlight?: string | null;
        }[];
      }
    >
  | Props<"cr_stats", { items?: { value: string; label: string }[] }>
  | Props<"cr_categories", Copy>
  | Props<"cr_partners", Copy & { button?: SiteLink | null }>
  | Props<"cr_offers", Copy & { button?: SiteLink | null }>
  | Props<
      "cr_experiences",
      Copy & {
        tag?: string | null;
        items?: {
          title: string;
          text?: string | null;
          image?: string | null;
          link?: SiteLink | null;
        }[];
      }
    >
  | Props<"cr_membership", Copy & { note?: string | null; button?: SiteLink | null }>
  | Props<
      "cr_steps",
      Copy & { items?: { label?: string | null; title: string; text?: string | null }[] }
    >
  | Props<
      "cr_qr",
      Copy & {
        items?: { title: string; text?: string | null }[];
        result?: string | null;
        result_label?: string | null;
        result_note?: string | null;
      }
    >
  | Props<
      "cr_partner_cta",
      Copy & { button?: SiteLink | null; note?: string | null; image?: string | null }
    >
  | Props<"cr_page_hero", Copy & { crumb?: string | null; size?: "compact" | "large" }>
  | Props<"cr_partner_directory", Record<string, never>>
  | Props<"cr_offer_list", Record<string, never>>
  | Props<"cr_membership_hero", Copy & { crumb?: string | null }>
  | Props<"cr_plans", { button?: SiteLink | null; label?: string | null; note?: string | null }>
  | Props<"cr_faq", Copy & { items?: { question: string; answer: string }[] }>
  | Props<"cr_button", { button: SiteLink; note?: string | null }>;

export type BlockType = Block["type"];

export type SitePage = {
  id: string;
  slug: string;
  path: string;
  template: string;
  title: string;
  seo: { title: string | null; description: string | null; image: SiteImage | null };
  blocks: Block[];
  media: Record<string, SiteImage>;
  updated_at: string | null;
};

export type SiteMembership = {
  registration_open: boolean;
  register_path: string;
  validity_months: number | null;
  landing: { heading?: string | null; body?: string | null } | null;
  benefits: { title: string; text?: string | null }[];
  terms: string | null;
  eligibility: { label: string; type: string; required: boolean }[];
  plans: {
    id: string;
    name: string;
    description: string | null;
    duration_months: number;
    price: { amount: number; currency: string };
    benefits: string[];
  }[];
};

/** Published website listing (sitemap). */
export type SiteSummary = {
  slug: string;
  name: string;
  pages: { slug: string; path: string; updated_at: string | null }[];
};
