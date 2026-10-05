import { describe, expect, it } from "vitest";
import { PERMISSIONS } from "./permissions";
import { toAdminSession } from "./session-mapper";

const me = (overrides: Record<string, unknown> = {}) => ({
  data: {
    id: "01J9ZK0000000000000000000A",
    type: "admin",
    email: "ada@example.test",
    name: "Ada",
    abilities: ["dashboard.view", "customers.view"],
    ...overrides,
  },
});

describe("toAdminSession", () => {
  it("maps identity and abilities", () => {
    expect(toAdminSession(me())).toEqual({
      user: { id: "01J9ZK0000000000000000000A", name: "Ada", email: "ada@example.test" },
      permissions: ["dashboard.view", "customers.view"],
    });
  });

  it("falls back to the email when the admin has no display name", () => {
    expect(toAdminSession(me({ name: null }))?.user.name).toBe("ada@example.test");
  });

  it("drops abilities this build does not know", () => {
    expect(toAdminSession(me({ abilities: ["customers.view", "made.up"] }))?.permissions).toEqual([
      "customers.view",
    ]);
  });

  it("refuses anything that is not an admin", () => {
    expect(toAdminSession(me({ type: "customer" }))).toBeNull();
  });

  it("knows every permission as a unique, well-formed name", () => {
    expect(new Set(PERMISSIONS).size).toBe(PERMISSIONS.length);
    for (const p of PERMISSIONS) expect(p).toMatch(/^[a-z-]+\.[a-z-]+$/);
  });
});
