import { AdminGate } from "@/admin/components/shell/AdminGate";

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
  return <AdminGate>{children}</AdminGate>;
}
