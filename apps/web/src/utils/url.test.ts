import { describe, expect, it } from "vitest";
import { isSafeUrl } from "./url";

describe("isSafeUrl", () => {
  it.each(["https://example.com/a", "http://example.com", "mailto:a@b.lk", "tel:+94112345678"])(
    "accepts %s",
    (url) => expect(isSafeUrl(url)).toBe(true),
  );

  it.each(["javascript:alert(1)", "data:text/html,<b>x</b>", "/relative", "not a url", ""])(
    "rejects %s",
    (url) => expect(isSafeUrl(url)).toBe(false),
  );
});
