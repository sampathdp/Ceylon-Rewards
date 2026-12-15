"use client";

import { useState } from "react";
import { Link2 } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Modal } from "@/admin/components/ui/Modal";
import { InviteLinkForm } from "@/admin/features/invites/InviteLinkForm";
import { invalidateAdminData } from "@/admin/lib/api/refresh";

/**
 * "Registration link" for one unassigned stock card: whoever registers with the link gets this
 * card when their membership gets a card. Until then the card is kept out of normal stock.
 */
export function CardInviteButton({
  cardId,
  cardNumber,
  organization,
  size = "sm",
}: {
  cardId: string;
  cardNumber: string;
  organization?: string | null;
  size?: "sm" | "md";
}) {
  const [open, setOpen] = useState(false);
  const [made, setMade] = useState(false);

  function close() {
    setOpen(false);
    // Refresh the lists only after the dialog closes, so the link stays on screen until then.
    if (made) invalidateAdminData();
    setMade(false);
  }

  return (
    <>
      <Button type="button" size={size} variant="secondary" onClick={() => setOpen(true)}>
        <Link2 className="size-4" aria-hidden /> Registration link
      </Button>
      <Modal
        open={open}
        onClose={close}
        title={`Registration link for ${cardNumber}`}
        description={organization ? `Joins ${organization}.` : undefined}
      >
        <InviteLinkForm
          stacked
          endpoint={`/admin/cards/${encodeURIComponent(cardId)}/invite`}
          onCreated={() => setMade(true)}
          intro={
            <>
              Give this link with card {cardNumber}. The customer who registers with it gets this
              card when their membership starts, and no one else can be given it meanwhile. The link
              works once and is shown only now. Manage or revoke it in the organization&apos;s
              Invites tab.
            </>
          }
        />
      </Modal>
    </>
  );
}
