import {
  BadgeCheck,
  BarChart3,
  Building2,
  CreditCard,
  FileText,
  Gauge,
  Globe,
  History,
  Image as ImageIcon,
  Landmark,
  Layers,
  Megaphone,
  ScrollText,
  Settings,
  ShieldCheck,
  Tags,
  UserCog,
  Users,
  type LucideIcon,
} from "lucide-react";
import type { Permission } from "@/admin/lib/auth/permissions";

export type NavItem = {
  label: string;
  href: string;
  icon: LucideIcon;
  /** Permission required to *see* the item. The API still enforces access. */
  permission: Permission;
  /** Flip to true when the route exists. Planned modules stay hidden until then. */
  enabled: boolean;
};

export type NavSection = { title: string; items: NavItem[] };

/**
 * Single source of truth for the sidebar. Adding an admin feature means adding
 * its route and flipping `enabled`; no layout code changes (ARCHITECTURE §4).
 */
export const navigation: NavSection[] = [
  {
    title: "Overview",
    items: [
      { label: "Dashboard", href: "/", icon: Gauge, permission: "dashboard.view", enabled: true },
      {
        label: "Reports",
        href: "/reports",
        icon: BarChart3,
        permission: "reports.view",
        enabled: false,
      },
    ],
  },
  {
    title: "Organizations",
    items: [
      {
        label: "Organizations",
        href: "/organizations",
        icon: Landmark,
        permission: "organizations.view",
        enabled: true,
      },
      {
        label: "Organization websites",
        href: "/organization-websites",
        icon: Globe,
        permission: "organization-websites.view",
        enabled: true,
      },
    ],
  },
  {
    title: "Members",
    items: [
      {
        label: "Applications",
        href: "/applications",
        icon: FileText,
        permission: "applications.view",
        enabled: true,
      },
      {
        label: "Customers",
        href: "/customers",
        icon: Users,
        permission: "customers.view",
        enabled: true,
      },
      {
        label: "Memberships",
        href: "/memberships",
        icon: BadgeCheck,
        permission: "memberships.view",
        enabled: true,
      },
      {
        label: "Cards",
        href: "/cards",
        icon: CreditCard,
        permission: "cards.view",
        enabled: true,
      },
      {
        label: "Card batches",
        href: "/card-batches",
        icon: Layers,
        permission: "cards.view",
        enabled: true,
      },
    ],
  },
  {
    title: "Network",
    items: [
      {
        label: "Partners",
        href: "/partners",
        icon: Building2,
        permission: "partners.view",
        enabled: true,
      },
      { label: "Offers", href: "/offers", icon: Tags, permission: "offers.view", enabled: true },
      {
        label: "Agreements",
        href: "/agreements",
        icon: FileText,
        permission: "agreements.view",
        enabled: false,
      },
    ],
  },
  {
    title: "Content",
    items: [
      {
        label: "Banners",
        href: "/banners",
        icon: Megaphone,
        permission: "content.update",
        enabled: false,
      },
      {
        label: "Pages",
        href: "/cms",
        icon: ScrollText,
        permission: "content.update",
        enabled: false,
      },
      {
        label: "Media",
        href: "/media",
        icon: ImageIcon,
        permission: "media.manage",
        enabled: false,
      },
    ],
  },
  {
    title: "System",
    items: [
      {
        label: "Verification logs",
        href: "/verification-logs",
        icon: ShieldCheck,
        permission: "verification-logs.view",
        enabled: true,
      },
      {
        label: "Audit logs",
        href: "/audit-logs",
        icon: History,
        permission: "audit-logs.view",
        enabled: true,
      },
      {
        label: "Admin users",
        href: "/admin-users",
        icon: UserCog,
        permission: "users.view",
        enabled: true,
      },
      {
        label: "Settings",
        href: "/settings",
        icon: Settings,
        permission: "settings.view",
        enabled: false,
      },
    ],
  },
];

const matches = (href: string, pathname: string) =>
  href === "/" ? pathname === "/" : pathname === href || pathname.startsWith(`${href}/`);

/** The sidebar entry a page belongs to. Longest match wins, so /card-batches is not claimed by /cards. */
export function activeHref(pathname: string): string | undefined {
  return navigation
    .flatMap((s) => s.items)
    .filter((i) => i.enabled && matches(i.href, pathname))
    .sort((a, b) => b.href.length - a.href.length)[0]?.href;
}
