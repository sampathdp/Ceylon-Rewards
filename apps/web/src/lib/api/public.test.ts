import { afterEach, describe, expect, it, vi } from "vitest";

vi.mock("server-only", () => ({}));

afterEach(() => {
  vi.unstubAllGlobals();
  vi.unstubAllEnvs();
});

async function load() {
  vi.stubEnv("API_INTERNAL_URL", "http://api.test/api/v1");
  return import("./public");
}

function stub(response: Response) {
  const fn = vi.fn().mockResolvedValue(response);
  vi.stubGlobal("fetch", fn);
  return fn;
}

const page = (data: unknown[]) =>
  Response.json({
    success: true,
    data,
    meta: { current_page: 1, last_page: 1, per_page: 12, total: data.length },
  });

describe("public API readers", () => {
  it("builds the query from filters, dropping empty ones, and tags the cache", async () => {
    const { getPartners } = await load();
    const fn = stub(page([]));

    await getPartners({
      q: "spa",
      category: "spas",
      district: "",
      featured: true,
      page: 2,
      perPage: 12,
    });

    const [url, init] = fn.mock.calls[0];
    expect(url).toBe(
      "http://api.test/api/v1/public/partners?q=spa&category=spas&featured=1&page=2&per_page=12",
    );
    expect(init.next).toEqual({ revalidate: 60, tags: ["partners"] });
  });

  it("returns items with page meta", async () => {
    const { getPartners } = await load();
    stub(page([{ id: "p1" }]));

    const result = await getPartners();

    expect(result.items).toHaveLength(1);
    expect(result.meta.total).toBe(1);
  });

  it("returns null for an unknown partner but throws on other failures", async () => {
    const { getPartner } = await load();

    stub(new Response(JSON.stringify({ code: "not_found" }), { status: 404 }));
    await expect(getPartner("nope")).resolves.toBeNull();

    stub(new Response("bad gateway", { status: 502 }));
    await expect(getPartner("nope")).rejects.toMatchObject({ status: 502 });
  });

  it("encodes the slug so it cannot change the path", async () => {
    const { getPartner } = await load();
    const fn = stub(Response.json({ data: { id: "p1" } }));

    await getPartner("a/../b?x=1");

    expect(fn.mock.calls[0][0]).toBe("http://api.test/api/v1/public/partners/a%2F..%2Fb%3Fx%3D1");
  });

  it("orFallback returns the fallback and never throws", async () => {
    const { orFallback } = await load();
    const spy = vi.spyOn(console, "error").mockImplementation(() => {});

    await expect(orFallback(Promise.reject(new Error("boom")), [], "things")).resolves.toEqual([]);
    expect(spy).toHaveBeenCalledWith(expect.stringContaining("things unavailable"));
    await expect(orFallback(Promise.resolve(5), 0, "n")).resolves.toBe(5);
  });
});
