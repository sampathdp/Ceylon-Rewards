"use client";

import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { signOutAndLeave } from "./UserMenu";

export function SignOutButton({ destination = "/" }: { destination?: string }) {
  const [busy, setBusy] = useState(false);

  return (
    <Button
      variant="outline"
      disabled={busy}
      onClick={() => {
        setBusy(true);
        void signOutAndLeave(destination);
      }}
    >
      {busy ? "Signing out…" : "Sign out"}
    </Button>
  );
}
