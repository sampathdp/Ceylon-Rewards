import { describe, expect, it } from "vitest";
import { formatMoney, isoToLocal, localToIso } from "./format";

describe("format", () => {
  it("round-trips Sri Lanka local time", () => {
    const iso = localToIso("2026-10-08T14:30");
    expect(iso).toBe("2026-10-08T14:30:00+05:30");
    expect(isoToLocal("2026-10-08T09:00:00Z")).toBe("2026-10-08T14:30");
  });

  it("handles empty values", () => {
    expect(localToIso("")).toBeUndefined();
    expect(isoToLocal(null)).toBe("");
  });

  it("formats minor units", () => {
    expect(formatMoney({ amount: 250000, currency: "LKR" })).toMatch(/2,500/);
  });
});
