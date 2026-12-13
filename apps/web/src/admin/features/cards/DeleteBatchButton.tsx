"use client";

import { useState, useTransition } from "react";
import { Trash2 } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { deleteBatchAction } from "./actions";

/** Deletes a batch and all its cards. The API refuses it once any card was assigned or used. */
export function DeleteBatchButton({
  id,
  code,
  cards,
}: {
  id: string;
  code: string;
  cards: number;
}) {
  const [error, setError] = useState<string | null>(null);
  const [pending, start] = useTransition();

  const onClick = () => {
    if (!window.confirm(`Delete batch ${code} and its ${cards} cards? This cannot be undone.`))
      return;
    setError(null);
    start(async () => {
      const result = await deleteBatchAction(id);
      if (!result.ok) setError(result.error ?? "Could not delete the batch.");
    });
  };

  return (
    <div className="space-y-1">
      <Button type="button" variant="danger" size="sm" loading={pending} onClick={onClick}>
        {!pending && <Trash2 className="size-3.5" aria-hidden />}
        Delete
      </Button>
      {error && (
        <p role="alert" className="max-w-xs text-xs text-[var(--bad)]">
          {error}
        </p>
      )}
    </div>
  );
}
