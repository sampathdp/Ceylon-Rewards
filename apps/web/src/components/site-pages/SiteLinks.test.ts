import { describe, expect, it } from "vitest";
import { mapSiteHref } from "./SiteLinks";

const org = { base: "/acme", organization: "acme" };

describe("mapSiteHref", () => {
  it("leaves every link alone on the main site", () => {
    expect(mapSiteHref("/offers", null)).toBe("/offers");
    expect(mapSiteHref("/register", null)).toBe("/register");
  });

  it("keeps the shared pages on the organization website", () => {
    expect(mapSiteHref("/", org)).toBe("/acme");
    expect(mapSiteHref("/partners", org)).toBe("/acme/partners");
    expect(mapSiteHref("/offers?page=2", org)).toBe("/acme/offers?page=2");
    expect(mapSiteHref("/membership#faq", org)).toBe("/acme/membership#faq");
    expect(mapSiteHref("/how-it-works", org)).toBe("/acme/how-it-works");
  });

  it("registers for the organization", () => {
    expect(mapSiteHref("/register", org)).toBe("/register?organization=acme");
    expect(mapSiteHref("/register?plan=x", org)).toBe("/register?plan=x&organization=acme");
  });

  it("sends other links to the main site", () => {
    expect(mapSiteHref("/partners/some-hotel", org)).toBe("/partners/some-hotel");
    expect(mapSiteHref("/categories/spas", org)).toBe("/categories/spas");
    expect(mapSiteHref("/contact?topic=membership", org)).toBe("/contact?topic=membership");
    expect(mapSiteHref("https://example.com/offers", org)).toBe("https://example.com/offers");
    expect(mapSiteHref("//example.com/offers", org)).toBe("//example.com/offers");
  });
});
