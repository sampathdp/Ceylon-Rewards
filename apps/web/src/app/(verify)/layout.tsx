import type { Metadata } from "next";

/**
 * Card verification has no navigation, search or footer: the page a partner opens by
 * scanning must be on screen as fast as the network allows. It is private by nature:
 * never indexed, never cached, and it sends no Referer to anything it links or loads.
 */
export const metadata: Metadata = {
  title: "Card verification",
  robots: { index: false, follow: false },
  referrer: "no-referrer",
};

export default function VerifyLayout({ children }: LayoutProps<"/">) {
  return children;
}
