import { VerifyView } from "@/components/verify/VerifyView";

/**
 * Compatibility form `/verify/<token>` for tags written by other tools. The token is NOT
 * read here (it never enters the page); the browser reads it, removes it from the address bar
 * and sends it to the API. Prefer the fragment form, because a path reaches web-server access logs.
 *
 * Static export: only the `_` placeholder is built; the host serves it for every token.
 */
export const generateStaticParams = () => [{ token: "_" }];

export default function VerifyTokenPage() {
  return <VerifyView />;
}
