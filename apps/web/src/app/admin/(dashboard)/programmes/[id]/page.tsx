import type { Metadata } from "next";
import { MovedToOrganizations } from "@/admin/views/organizations/MovedToOrganizations";

export function generateStaticParams() {
  return [{ id: "_" }];
}
export const metadata: Metadata = { title: "Organizations" };
export default function Page() {
  return <MovedToOrganizations />;
}
