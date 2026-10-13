import type { Metadata } from "next";
import { ChangePasswordView } from "@/admin/views/account/ChangePasswordView";

export const metadata: Metadata = { title: "Change password" };

export default function ChangePasswordPage() {
  return <ChangePasswordView />;
}
