import { describe, expect, it } from "vitest";
import { STATUS, firstFieldError, formatDate, isUsable } from "./format";
import type { MembershipStatus } from "./types";

describe("formatDate", () => {
  it("shows Sri Lanka time regardless of the machine's zone", () => {
    // 20:00 UTC on 31 Dec is already 1 Jan in Colombo (UTC+5:30).
    expect(formatDate("2026-12-31T20:00:00Z")).toBe("1 January 2027");
    expect(formatDate("2026-06-15T10:00:00Z")).toBe("15 June 2026");
  });
});

describe("membership status copy", () => {
  it("has a label and message for every status the API can return", () => {
    const all: MembershipStatus[] = ["pending", "active", "expired", "suspended", "cancelled"];
    for (const s of all) {
      expect(STATUS[s].label).toBeTruthy();
      expect(STATUS[s].message.length).toBeGreaterThan(10);
    }
  });

  it("marks only an active membership as usable", () => {
    expect(isUsable("active")).toBe(true);
    for (const s of ["pending", "expired", "suspended", "cancelled"] as const) {
      expect(isUsable(s)).toBe(false);
    }
  });

  it("tells expired and suspended members what to do next, in neutral words", () => {
    expect(STATUS.expired.message).toMatch(/renew/i);
    expect(STATUS.suspended.message).toMatch(/contact us/i);
  });
});

describe("firstFieldError", () => {
  it("returns the first message for a field, or undefined", () => {
    expect(firstFieldError({ email: ["bad", "worse"] }, "email")).toBe("bad");
    expect(firstFieldError({}, "email")).toBeUndefined();
  });
});
