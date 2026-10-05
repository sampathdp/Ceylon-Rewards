import { afterEach, describe, expect, it, vi } from "vitest";
import { apiFetch } from "./client";
import { ApiError } from "./errors";

afterEach(() => vi.unstubAllGlobals());

function stubFetch(response: Response) {
  const fn = vi.fn().mockResolvedValue(response);
  vi.stubGlobal("fetch", fn);
  return fn;
}

describe("apiFetch", () => {
  it("returns parsed JSON on success", async () => {
    const fn = stubFetch(Response.json({ data: { status: "ok" } }));
    const result = await apiFetch<{ data: { status: string } }>("/health", {
      baseUrl: "http://api.test/api/v1/",
    });
    expect(result.data.status).toBe("ok");
    expect(fn).toHaveBeenCalledWith(
      "http://api.test/api/v1/health",
      expect.objectContaining({ method: "GET" }),
    );
  });

  it("maps problem+json to ApiError", async () => {
    stubFetch(
      new Response(
        JSON.stringify({
          code: "validation_failed",
          detail: "Bad",
          request_id: "r1",
          errors: { email: ["x"] },
        }),
        { status: 422, headers: { "Content-Type": "application/problem+json" } },
      ),
    );
    const error = await apiFetch("/x", { baseUrl: "http://api.test" }).catch((e: unknown) => e);
    expect(error).toBeInstanceOf(ApiError);
    expect(error).toMatchObject({
      status: 422,
      code: "validation_failed",
      requestId: "r1",
      errors: { email: ["x"] },
    });
  });

  it("survives non-JSON error bodies", async () => {
    stubFetch(new Response("<html>bad gateway</html>", { status: 502 }));
    const error = await apiFetch("/x", { baseUrl: "http://api.test" }).catch((e: unknown) => e);
    expect(error).toMatchObject({ status: 502, code: "unknown_error" });
  });

  it("returns undefined for 204", async () => {
    stubFetch(new Response(null, { status: 204 }));
    await expect(
      apiFetch("/x", { baseUrl: "http://api.test", method: "DELETE" }),
    ).resolves.toBeUndefined();
  });
});

describe("apiFetch bodies", () => {
  it("sends FormData untouched, without forcing a JSON content type", async () => {
    const fn = stubFetch(Response.json({ data: {} }));
    const form = new FormData();
    form.append("photo", new Blob(["x"], { type: "image/png" }), "a.png");

    await apiFetch("/me/photo", { method: "POST", body: form, baseUrl: "http://api.test" });

    const init = fn.mock.calls[0][1];
    expect(init.body).toBe(form);
    expect(init.headers).not.toHaveProperty("Content-Type");
  });

  it("sends plain objects as JSON", async () => {
    const fn = stubFetch(Response.json({ data: {} }));

    await apiFetch("/me", {
      method: "PATCH",
      body: { first_name: "A" },
      baseUrl: "http://api.test",
    });

    const init = fn.mock.calls[0][1];
    expect(init.body).toBe('{"first_name":"A"}');
    expect(init.headers["Content-Type"]).toBe("application/json");
  });
});
