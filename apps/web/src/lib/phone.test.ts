import { describe, expect, it } from "vitest";
import { toE164 } from "./phone";

describe("toE164", () => {
  it("normalises Sri Lankan numbers however they are typed", () => {
    for (const typed of ["0771234567", "077 123 4567", "+94771234567", "94771234567", "771234567"])
      expect(toE164("LK", typed)).toBe("+94771234567");
  });

  it("rejects Sri Lankan numbers of the wrong length or with letters", () => {
    for (const typed of ["077123456", "07712345678", "abc", ""])
      expect(toE164("LK", typed)).toBeNull();
  });

  it("combines the chosen country code with the national number", () => {
    expect(toE164("GB", "07911 123456")).toBe("+447911123456");
    expect(toE164("IN", "+91 98765 43210")).toBe("+919876543210");
    expect(toE164("AE", "50 123 4567")).toBe("+971501234567");
  });

  it("rejects numbers that are too short or too long", () => {
    expect(toE164("GB", "123")).toBeNull();
    expect(toE164("US", "2345678901234")).toBeNull();
  });
});
