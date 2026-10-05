import { afterEach, describe, expect, it, vi } from "vitest";
import { verifyCard } from "./client";

afterEach(() => {
  vi.unstubAllGlobals();
  vi.unstubAllEnvs();
});

function stub(response: Response | Error) {
  vi.stubEnv("NEXT_PUBLIC_API_URL", "http://api.test/api/v1");
  const fn =
    response instanceof Error
      ? vi.fn().mockRejectedValue(response)
      : vi.fn().mockResolvedValue(response);
  vi.stubGlobal("fetch", fn);
  return fn;
}

const TOKEN = "0123456789abcdef0123456789abcdef";

describe("verifyCard", () => {
  it("posts the secret in the body, never in the URL, and sends no cookies", async () => {
    const fn = stub(
      Response.json({
        data: { result: "invalid", valid: false, headline: "VERIFICATION INVALID", member: null },
      }),
    );

    await verifyCard(TOKEN, "nfc");

    const [url, init] = fn.mock.calls[0];
    expect(url).toBe("http://api.test/api/v1/verify");
    expect(url).not.toContain(TOKEN);
    expect(init.method).toBe("POST");
    expect(JSON.parse(init.body)).toEqual({ token: TOKEN, via: "nfc" });
    expect(init.credentials).toBe("omit");
    expect(init.cache).toBe("no-store");
  });

  it("returns the server verdict unchanged", async () => {
    const verdict = {
      result: "expired",
      valid: false,
      headline: "MEMBERSHIP EXPIRED",
      member: null,
    };
    stub(Response.json({ data: verdict }));

    await expect(verifyCard(TOKEN, "qr")).resolves.toEqual({ kind: "verdict", verdict });
  });

  it("reports a rate limit as throttled, not as a verdict", async () => {
    stub(new Response(JSON.stringify({ code: "rate_limited" }), { status: 429 }));

    await expect(verifyCard(TOKEN, "qr")).resolves.toMatchObject({ kind: "throttled" });
  });

  it("reports an outage or network failure as unavailable, never as an invalid card", async () => {
    stub(new Response("bad gateway", { status: 502 }));
    await expect(verifyCard(TOKEN, "qr")).resolves.toEqual({ kind: "unavailable" });

    stub(new TypeError("network down"));
    await expect(verifyCard(TOKEN, "qr")).resolves.toEqual({ kind: "unavailable" });
  });
});
