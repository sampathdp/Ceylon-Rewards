import { describe, expect, it } from "vitest";
import { Gauge } from "lucide-react";
import type { NavSection } from "@/admin/config/navigation";
import { visibleNavigation } from "./navigation";

const sections: NavSection[] = [
  {
    title: "A",
    items: [
      { label: "Dash", href: "/", icon: Gauge, permission: "dashboard.view", enabled: true },
      { label: "Planned", href: "/p", icon: Gauge, permission: "partners.view", enabled: false },
    ],
  },
  {
    title: "B",
    items: [
      {
        label: "Partners",
        href: "/partners",
        icon: Gauge,
        permission: "partners.view",
        enabled: true,
      },
    ],
  },
];

describe("visibleNavigation", () => {
  it("hides items without permission and empty sections", () => {
    const result = visibleNavigation(sections, ["dashboard.view"]);
    expect(result.map((s) => s.title)).toEqual(["A"]);
    expect(result[0]?.items.map((i) => i.label)).toEqual(["Dash"]);
  });

  it("hides routes that are not enabled even with permission", () => {
    const result = visibleNavigation(sections, ["dashboard.view", "partners.view"]);
    expect(result.flatMap((s) => s.items.map((i) => i.label))).toEqual(["Dash", "Partners"]);
  });

  it("shows nothing without permissions", () => {
    expect(visibleNavigation(sections, [])).toEqual([]);
  });
});
