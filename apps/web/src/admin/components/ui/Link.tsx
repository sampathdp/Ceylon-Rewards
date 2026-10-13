import NextLink from "next/link";
import type { ComponentProps } from "react";
import { adminHref } from "@/admin/lib/paths";

type Props = Omit<ComponentProps<typeof NextLink>, "href"> & { href: string };

/** next/link for the admin panel: routes are written without the /admin prefix, which is added here. */
export default function Link({ href, ...props }: Props) {
  return <NextLink prefetch={false} {...props} href={adminHref(href)} />;
}
