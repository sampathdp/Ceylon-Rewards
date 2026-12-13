"use client";

import { useEffect, type ReactNode } from "react";
import { createPortal } from "react-dom";
import { X } from "lucide-react";

type Props = {
  open: boolean;
  title: string;
  description?: React.ReactNode;
  onClose: () => void;
  children: ReactNode;
  wide?: boolean;
};

export function Modal({ open, title, description, onClose, children, wide = false }: Props) {
  useEffect(() => {
    if (!open) return;
    const onKeyDown = (event: KeyboardEvent) => event.key === "Escape" && onClose();
    document.addEventListener("keydown", onKeyDown);
    document.body.style.overflow = "hidden";
    return () => {
      document.removeEventListener("keydown", onKeyDown);
      document.body.style.overflow = "";
    };
  }, [open, onClose]);

  if (!open || typeof document === "undefined") return null;
  return createPortal(
    <div
      className="fixed inset-0 z-50 flex items-end justify-center bg-black/60 p-0 backdrop-blur-[3px] sm:items-center sm:p-6"
      role="dialog"
      aria-modal="true"
      aria-labelledby="modal-title"
    >
      <button
        type="button"
        className="absolute inset-0 cursor-default"
        aria-label="Close dialog"
        onClick={onClose}
      />
      <div
        className={`relative flex max-h-[90vh] w-full flex-col overflow-hidden rounded-t-2xl border border-[var(--line)] bg-[var(--bg-1)] shadow-[var(--sh-3)] [animation:adm-fade-up_.25s_var(--ease)_both] sm:rounded-2xl ${wide ? "max-w-3xl" : "max-w-xl"}`}
      >
        <div className="flex items-start justify-between gap-4 border-b border-[var(--line)] px-[22px] py-[18px]">
          <div>
            <h2 id="modal-title" className="text-lg font-semibold tracking-tight">
              {title}
            </h2>
            {description && (
              <div className="mt-0.5 text-[12.5px] text-[var(--tx-2)]">{description}</div>
            )}
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close dialog"
            className="grid size-8 shrink-0 place-items-center rounded-lg border border-[var(--line)] bg-[var(--bg-2)] text-[var(--tx-1)] hover:bg-[var(--bg-3)] hover:text-[var(--tx-0)]"
          >
            <X className="size-4" aria-hidden />
          </button>
        </div>
        <div className="overflow-y-auto p-[22px]">{children}</div>
      </div>
    </div>,
    // Inside the panel wrapper, so the dialog gets the admin theme tokens (light/dark).
    document.querySelector(".admin-theme") ?? document.body,
  );
}

/** Button bar at the bottom of a dialog form, flush with the dialog edges. */
export function ModalFooter({ children }: { children: ReactNode }) {
  return (
    <div className="-mx-[22px] -mb-[22px] mt-5 flex justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg-2)]/40 px-[22px] py-3.5">
      {children}
    </div>
  );
}
