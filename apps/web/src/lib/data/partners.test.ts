import { describe, expect, it } from "vitest";
import type { ApiDiscount, ApiPartner } from "@/lib/api/public";
import { formatHours, initials, mapOffer, mapPartner, toPrivilege } from "./partners";

const discount = (over: Partial<ApiDiscount> = {}): ApiDiscount => ({
  id: "d1",
  title: "15% off dining",
  description: "Enjoy 15% off.",
  type: "percentage",
  percent: 15,
  fixed: null,
  benefit: null,
  ends_at: null,
  ...over,
});

const partner = (over: Partial<ApiPartner> = {}): ApiPartner => ({
  id: "p1",
  slug: "the-gallery-cafe",
  name: "The Gallery Café",
  description: "Candlelit dining.",
  website_url: null,
  is_featured: true,
  logo: null,
  cover: null,
  categories: [{ slug: "restaurants", name: "Restaurants", is_primary: true }],
  discounts: [discount()],
  locations: [
    {
      id: "l1",
      name: "Main",
      address_line: null,
      city: "Colombo 03",
      district: { slug: "colombo", name: "Colombo" },
      latitude: null,
      longitude: null,
      phone: null,
      is_primary: true,
      hours: [1, 2, 3, 4, 5].map((weekday) => ({ weekday, opens_at: "09:00", closes_at: "18:00" })),
    },
  ],
  ...over,
});

describe("toPrivilege", () => {
  it("formats percentages, dropping a pointless .0", () => {
    expect(toPrivilege(discount())).toMatchObject({
      badge: "15% privilege",
      figure: "15%",
      text: "15% off",
      percent: 15,
    });
    expect(toPrivilege(discount({ percent: 12.5 }))?.figure).toBe("12.5%");
  });

  it("formats fixed amounts from minor units", () => {
    const p = toPrivilege(
      discount({
        type: "fixed_amount",
        percent: null,
        fixed: { amount: 150_000, currency: "LKR" },
      }),
    );
    expect(p).toMatchObject({ badge: "LKR 1,500 off", figure: "LKR 1,500", percent: null });
  });

  it("uses the partner's own words for a custom benefit", () => {
    const p = toPrivilege(
      discount({ type: "custom_benefit", percent: null, benefit: "Free dessert" }),
    );
    expect(p).toMatchObject({ badge: "Member benefit", text: "Free dessert" });
  });

  it("is null when there is no benefit", () => {
    expect(toPrivilege(undefined)).toBeNull();
    expect(toPrivilege(null)).toBeNull();
  });
});

describe("formatHours", () => {
  it("groups consecutive days with identical hours and marks the rest closed", () => {
    const rows = [1, 2, 3, 4, 5].map((weekday) => ({
      weekday,
      opens_at: "09:00",
      closes_at: "18:00",
    }));
    expect(formatHours(rows)).toEqual([
      { day: "Monday – Friday", hours: "9:00 – 18:00" },
      { day: "Saturday – Sunday", hours: "Closed" },
    ]);
  });

  it("shows split days and round-the-clock opening", () => {
    const rows = [
      { weekday: 1, opens_at: "08:00", closes_at: "12:00" },
      { weekday: 1, opens_at: "14:00", closes_at: "20:00" },
      ...[2, 3, 4, 5, 6, 7].map((weekday) => ({ weekday, opens_at: "00:00", closes_at: "23:59" })),
    ];
    expect(formatHours(rows)).toEqual([
      { day: "Monday", hours: "8:00 – 12:00, 14:00 – 20:00" },
      { day: "Tuesday – Sunday", hours: "Open 24 hours" },
    ]);
  });

  it("returns nothing when no hours are published", () => {
    expect(formatHours([])).toEqual([]);
  });
});

describe("initials", () => {
  it("takes the first letters of the first two words", () => {
    expect(initials("The Gallery Café")).toBe("TG");
    expect(initials("Cinnamon & Co. Roasters")).toBe("CC");
    expect(initials("Lotus")).toBe("LO");
  });
});

describe("mapPartner", () => {
  it("maps the API partner onto the card view model", () => {
    const p = mapPartner(partner());
    expect(p).toMatchObject({
      name: "The Gallery Café",
      slug: "the-gallery-cafe",
      category: "restaurants",
      categoryName: "Restaurants",
      location: "Colombo 03",
      district: "Colombo",
      featured: true,
      offerTitle: "15% off dining",
    });
    expect(p.privilege?.figure).toBe("15%");
    expect(p.openingHours).toHaveLength(2);
  });

  it("uses the uploaded cover and its alt text when present", () => {
    const p = mapPartner(
      partner({ cover: { url: "https://cdn.test/a.jpg", width: 1, height: 1, alt: "Terrace" } }),
    );
    expect(p.coverImage).toBe("https://cdn.test/a.jpg");
    expect(p.coverAlt).toBe("Terrace");
  });

  it("falls back to category photography, stably, when there is no cover", () => {
    const a = mapPartner(partner());
    const b = mapPartner(partner());
    expect(a.coverImage).toMatch(/^https:\/\/images\.unsplash\.com\//);
    expect(a.coverImage).toBe(b.coverImage);
    expect(a.coverAlt).toBe("The Gallery Café, Restaurants");
  });

  it("survives a partner with no category, outlet or benefit", () => {
    const p = mapPartner(partner({ categories: [], locations: [], discounts: [] }));
    expect(p).toMatchObject({
      categoryName: "Partner",
      location: "",
      district: "",
      privilege: null,
    });
    expect(p.coverImage).toBeTruthy();
  });
});

describe("mapOffer", () => {
  it("carries the partner summary and benefit", () => {
    const o = mapOffer({
      id: "o1",
      title: "Weekend brunch",
      summary: null,
      description: null,
      cta_label: null,
      cta_url: null,
      is_featured: false,
      starts_at: "2026-01-01T00:00:00Z",
      ends_at: null,
      partner: {
        slug: "the-barista-yard",
        name: "The Barista Yard",
        cover: null,
        categories: [{ slug: "cafes", name: "Cafés" }],
      },
      discount: discount({ description: "10% off brunch" }),
    });
    expect(o).toMatchObject({
      partnerSlug: "the-barista-yard",
      categoryName: "Cafés",
      summary: "10% off brunch",
    });
    expect(o.privilege?.badge).toBe("15% privilege");
  });
});
