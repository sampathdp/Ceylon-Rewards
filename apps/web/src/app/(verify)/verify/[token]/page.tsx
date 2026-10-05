import { VerifyView } from "@/components/verify/VerifyView";

/**
 * Compatibility form `/verify/<token>` for tags written by other tools. The token is NOT
 * read here on the server (it never enters the page or the render cache); the browser reads
 * it, removes it from the address bar and sends it to the API. Prefer the fragment form,
 * because a path reaches web-server access logs.
 */
export default function VerifyTokenPage() {
  return <VerifyView />;
}
