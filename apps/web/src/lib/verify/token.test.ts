import { describe, expect, it } from "vitest";
import { looksLikeToken, readScan } from "./token";

const TOKEN = "0123456789abcdef0123456789abcdef";
const loc = (hash = "", pathname = "/verify", search = "") => ({ hash, pathname, search });

describe("readScan", () => {
  it("reads the secret from the URL fragment (the canonical address)", () => {
    expect(readScan(loc(`#${TOKEN}`))).toEqual({ token: TOKEN, via: "qr" });
  });

  it("knows an NFC tap from the via parameter", () => {
    expect(readScan(loc(`#${TOKEN}`, "/verify", "?via=nfc"))).toEqual({ token: TOKEN, via: "nfc" });
    expect(readScan(loc(`#${TOKEN}`, "/verify", "?via=carrier-pigeon")).via).toBe("qr");
  });

  it("falls back to the path form for tags written by other tools", () => {
    expect(readScan(loc("", `/verify/${TOKEN}`))).toEqual({ token: TOKEN, via: "qr" });
  });

  it("prefers the fragment over the path", () => {
    expect(readScan(loc("#aaaa", `/verify/${TOKEN}`)).token).toBe("aaaa");
  });

  it("reports no token for a bare /verify", () => {
    expect(readScan(loc()).token).toBeNull();
    expect(readScan(loc("#")).token).toBeNull();
  });

  it("survives undecodable input instead of throwing", () => {
    expect(() => readScan(loc("#%E0%A4%A"))).not.toThrow();
    expect(readScan(loc("#%E0%A4%A")).token).toBeNull();
  });
});

describe("looksLikeToken", () => {
  it("accepts exactly 32 lowercase hex characters", () => {
    expect(looksLikeToken(TOKEN)).toBe(true);
  });

  it.each([
    "",
    "abc",
    TOKEN.toUpperCase(),
    `${TOKEN}0`,
    TOKEN.slice(1),
    "g".repeat(32),
    "' OR 1=1 --",
  ])("rejects %j without a network call", (value) => {
    expect(looksLikeToken(value)).toBe(false);
  });
});
