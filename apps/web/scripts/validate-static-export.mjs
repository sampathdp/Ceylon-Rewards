import { readFileSync, existsSync } from "node:fs";
import { join } from "node:path";
import { fileURLToPath } from "node:url";

const out = new URL("../out/", import.meta.url);
const site = process.env.NEXT_PUBLIC_SITE_URL;
if (!site || !/^https:\/\/[^/]+\/?$/.test(site)) {
  throw new Error("NEXT_PUBLIC_SITE_URL must be an HTTPS origin for deployment.");
}

const required = [
  "index.html",
  "partners/index.html",
  "offers/index.html",
  "membership/index.html",
  "contact/index.html",
  "admin/index.html",
  "admin/login/index.html",
  "admin/mfa/index.html",
  "admin/programmes/index.html",
  "admin/programmes/_/index.html",
  "admin/applications/index.html",
  "admin/applications/_/index.html",
  "account/membership/index.html",
  "admin/cards/_/index.html",
  "admin/customers/_/index.html",
  "admin/memberships/_/index.html",
  "admin/offers/_/index.html",
  "admin/partners/_/index.html",
  ".htaccess",
  "sitemap.xml",
];
for (const relative of required) {
  if (!existsSync(join(fileURLToPath(out), relative)))
    throw new Error(`Missing static export route: ${relative}`);
}

const sitemap = readFileSync(join(fileURLToPath(out), "sitemap.xml"), "utf8");
for (const path of ["", "/partners", "/offers", "/membership", "/contact"]) {
  const url = `${site.replace(/\/$/, "")}${path}`;
  if (!sitemap.includes(`<loc>${url}</loc>`)) throw new Error(`Sitemap is missing ${path || "/"}`);
}
if (sitemap.includes("/_/")) throw new Error("Placeholder routes must not appear in the sitemap.");
process.stdout.write("Static export routes and sitemap validated.\n");
