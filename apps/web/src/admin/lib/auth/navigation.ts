import type { NavSection } from "@/admin/config/navigation";
import type { Permission } from "./permissions";

/** Keep only routes that exist and that the user may see; drop empty sections. */
export function visibleNavigation(
  sections: readonly NavSection[],
  permissions: readonly Permission[],
): NavSection[] {
  return sections
    .map((section) => ({
      ...section,
      items: section.items.filter((item) => item.enabled && permissions.includes(item.permission)),
    }))
    .filter((section) => section.items.length > 0);
}
