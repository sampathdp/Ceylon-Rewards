import { describe, expect, it } from "vitest";
import { cookiesFromResponse, parseSetCookie, toCookieHeader } from "./cookies";

describe("cookies", () => {
  it("parses name and raw value, ignoring attributes", () => {
    expect(parseSetCookie("cr_admin_session=abc%3D; path=/; HttpOnly")).toEqual({
      name: "cr_admin_session",
      value: "abc%3D",
    });
  });

  it("rejects lines without a name", () => {
    expect(parseSetCookie("=x")).toBeNull();
    expect(parseSetCookie("junk")).toBeNull();
  });

  it("collects cookies from a response and builds a header", () => {
    const headers = new Headers();
    headers.append("Set-Cookie", "XSRF-TOKEN=t1; path=/");
    headers.append("Set-Cookie", "cr_admin_session=s1; HttpOnly");
    const jar = cookiesFromResponse(new Response(null, { headers }));
    expect(jar).toEqual({ "XSRF-TOKEN": "t1", cr_admin_session: "s1" });
    expect(toCookieHeader(jar)).toBe("XSRF-TOKEN=t1; cr_admin_session=s1");
  });
});
