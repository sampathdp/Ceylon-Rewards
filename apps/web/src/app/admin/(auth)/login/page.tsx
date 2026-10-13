import type { Metadata } from "next";
import { LoginView } from "@/admin/views/auth/LoginView";

export const metadata: Metadata = { title: "Sign in" };

export default function LoginPage() {
  return <LoginView />;
}
