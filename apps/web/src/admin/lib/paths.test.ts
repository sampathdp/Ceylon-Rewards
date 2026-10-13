import { describe, expect, it } from "vitest";
import { adminHref, adminRoute } from "./paths";

describe("admin paths", () => {
  it("prefixes routes with /admin", () => {
    expect(adminHref("/")).toBe("/admin/");
    expect(adminHref("/cards")).toBe("/admin/cards");
    expect(adminHref("/cards?status=blocked")).toBe("/admin/cards?status=blocked");
  });

  it("does not double-prefix and leaves other addresses alone", () => {
    expect(adminHref("/admin/cards")).toBe("/admin/cards");
    expect(adminHref("https://example.com/x")).toBe("https://example.com/x");
    expect(adminHref("#top")).toBe("#top");
  });

  it("treats /admin-users as a route, not as the prefix", () => {
    expect(adminHref("/admin-users")).toBe("/admin/admin-users");
  });

  it("maps a browser pathname back to the route", () => {
    expect(adminRoute("/admin/")).toBe("/");
    expect(adminRoute("/admin")).toBe("/");
    expect(adminRoute("/admin/cards/")).toBe("/cards");
    expect(adminRoute("/admin/admin-users/roles")).toBe("/admin-users/roles");
  });
});
