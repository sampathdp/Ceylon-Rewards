import { describe, expect, it } from "vitest";
import {
  organizationHref,
  resolveDestination,
  type MyOrganizationEntry,
  type MyOrganizations,
} from "./org-routing";

function org(
  slug: string,
  website = true,
  extra: Partial<MyOrganizationEntry> = {},
): MyOrganizationEntry {
  return {
    slug,
    name: slug.toUpperCase(),
    logo_url: null,
    website_path: website ? `/${slug}` : null,
    is_account_organization: false,
    membership_status: null,
    has_open_application: false,
    ...extra,
  };
}

const list = (data: MyOrganizationEntry[], active: string | null = null): MyOrganizations => ({
  data,
  meta: { active },
});

describe("resolveDestination", () => {
  it("sends a customer with one organization to its website", () => {
    const result = resolveDestination(list([org("euro")]));
    expect(result).toMatchObject({ kind: "organization", href: "/euro/" });
  });

  it("uses the default when the customer has no organization", () => {
    expect(resolveDestination(list([]))).toEqual({ kind: "default" });
  });

  it("uses the default when no organization has a published website", () => {
    expect(resolveDestination(list([org("euro", false), org("alpha", false)]))).toEqual({
      kind: "default",
    });
  });

  it("asks when several organizations have websites and none is active", () => {
    const result = resolveDestination(list([org("euro"), org("alpha"), org("beta", false)]));
    expect(result.kind).toBe("choose");
    if (result.kind === "choose") {
      expect(result.organizations.map((o) => o.slug)).toEqual(["euro", "alpha"]);
    }
  });

  it("prefers the active (account) organization over the others", () => {
    const result = resolveDestination(list([org("alpha"), org("euro")], "euro"));
    expect(result).toMatchObject({ kind: "organization", href: "/euro/" });
  });

  it("does not leave an active organization without a website for another one", () => {
    expect(resolveDestination(list([org("euro", false), org("alpha")], "euro"))).toEqual({
      kind: "default",
    });
  });

  it("honours a remembered choice only if the server lists it with a website", () => {
    const data = [org("euro"), org("alpha")];
    expect(resolveDestination(list(data), "alpha")).toMatchObject({ href: "/alpha/" });
    expect(resolveDestination(list(data), "someone-else").kind).toBe("choose");
    expect(
      resolveDestination(list([org("euro"), org("alpha"), org("gamma", false)]), "gamma").kind,
    ).toBe("choose");
  });

  it("ignores an active slug the list does not contain", () => {
    expect(resolveDestination(list([org("alpha")], "ghost"))).toMatchObject({ href: "/alpha/" });
  });
});

describe("organizationHref", () => {
  it("adds the trailing slash static hosting expects", () => {
    expect(organizationHref("/euro")).toBe("/euro/");
    expect(organizationHref("/euro/")).toBe("/euro/");
  });
});
