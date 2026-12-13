"use client";

import { useState } from "react";
import Image from "next/image";
import { ImagePlus, Trash2 } from "lucide-react";
import { Button } from "@/admin/components/ui/Button";
import { Card } from "@/admin/components/ui/Card";
import { Field } from "@/admin/components/ui/Field";
import { Alert } from "@/admin/components/ui/Form";
import { Modal, ModalFooter } from "@/admin/components/ui/Modal";
import { StatusBadge } from "@/admin/components/ui/StatusBadge";
import { adminApi } from "@/admin/lib/api/client";
import { can, useAdminSession } from "@/admin/lib/auth/session";
import { Spinner, orgPath, useAction, useResource, type MediaItem } from "./shared";

/**
 * The organization's own media library. Uploads are re-encoded by the API (metadata stripped);
 * pages and branding may only reference images from this library.
 */
export function MediaLibrary({
  id,
  onPick,
}: {
  id: string;
  /** Picker mode: clicking an image chooses it. */
  onPick?: (media: MediaItem) => void;
}) {
  const session = useAdminSession();
  const manage = can(session, "organization-media.manage");
  const list = useResource<MediaItem[]>(orgPath(id, "/media"));
  const action = useAction();
  const [editing, setEditing] = useState<MediaItem | null>(null);

  async function upload(file: File) {
    const form = new FormData();
    form.append("file", file);
    form.append("title", file.name.replace(/\.[^.]+$/, "").slice(0, 120));
    const created = await action.run(
      () => adminApi.post<{ data: MediaItem }>(orgPath(id, "/media"), form),
      "Image uploaded.",
    );
    if (created) list.reload();
  }
  async function remove(media: MediaItem) {
    if (!window.confirm(`Delete “${media.title ?? "this image"}”? This cannot be undone.`)) return;
    const done = await action.run(
      () => adminApi.delete(orgPath(id, `/media/${media.id}`)),
      "Image deleted.",
    );
    if (done !== null) list.reload();
  }
  async function save() {
    if (!editing) return;
    const done = await action.run(
      () =>
        adminApi.put(orgPath(id, `/media/${editing.id}`), {
          title: editing.title,
          alt_text: editing.alt_text,
        }),
      "Image details saved.",
    );
    if (done !== null) {
      setEditing(null);
      list.reload();
    }
  }

  return (
    <div className="space-y-3">
      {action.error && <Alert>{action.error}</Alert>}
      {action.success && !onPick && <Alert tone="ok">{action.success}</Alert>}
      {list.error && <Alert>{list.error}</Alert>}
      {manage && (
        <label className="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-[var(--line)] bg-[var(--bg-3)] px-4 py-5 text-[13px] font-semibold text-[var(--tx-1)] hover:border-[var(--ac-line)]">
          <ImagePlus className="size-5 text-[var(--ac-bright)]" aria-hidden />
          {action.busy ? "Uploading…" : "Upload an image (JPG, PNG or WebP, up to 5 MB)"}
          <input
            type="file"
            accept="image/jpeg,image/png,image/webp"
            className="sr-only"
            disabled={action.busy}
            onChange={(e) => {
              const file = e.target.files?.[0];
              if (file) void upload(file);
              e.target.value = "";
            }}
          />
        </label>
      )}
      {!list.data && !list.error && <Spinner />}
      {list.data && list.data.length === 0 && (
        <p className="py-6 text-center text-[13px] text-[var(--tx-2)]">No images yet.</p>
      )}
      <ul
        className="grid gap-3"
        style={{ gridTemplateColumns: "repeat(auto-fill, minmax(150px, 1fr))" }}
      >
        {list.data?.map((m) => (
          <li key={m.id}>
            <Card pad="p-2" className="flex h-full flex-col gap-2">
              <button
                type="button"
                disabled={!onPick}
                onClick={() => onPick?.(m)}
                className="block aspect-[4/3] overflow-hidden rounded-lg bg-[var(--bg-3)] enabled:hover:ring-2 enabled:hover:ring-[var(--ac)]"
                aria-label={onPick ? `Choose ${m.title ?? "image"}` : undefined}
              >
                {m.url && (
                  <Image
                    src={m.url}
                    alt={m.alt ?? ""}
                    width={m.width ?? 300}
                    height={m.height ?? 200}
                    unoptimized
                    className="size-full object-cover"
                  />
                )}
              </button>
              <span className="truncate text-[12px] font-semibold text-[var(--tx-0)]">
                {m.title ?? "Untitled"}
              </span>
              <span className="flex items-center justify-between gap-1">
                {m.in_use ? (
                  <StatusBadge status="in use" tone="info" />
                ) : (
                  <span className="text-[11px] text-[var(--tx-3)]">unused</span>
                )}
                {manage && !onPick && (
                  <span className="flex">
                    <Button size="sm" variant="ghost" onClick={() => setEditing({ ...m })}>
                      Edit
                    </Button>
                    <Button
                      size="sm"
                      variant="ghost"
                      aria-label="Delete"
                      disabled={m.in_use}
                      onClick={() => remove(m)}
                    >
                      <Trash2 className="size-3.5" aria-hidden />
                    </Button>
                  </span>
                )}
              </span>
            </Card>
          </li>
        ))}
      </ul>
      {editing && (
        <Modal open title="Image details" onClose={() => setEditing(null)}>
          <div className="space-y-4">
            <Field
              label="Title"
              maxLength={120}
              value={editing.title ?? ""}
              onChange={(e) => setEditing({ ...editing, title: e.target.value })}
            />
            <Field
              label="Alternative text"
              maxLength={250}
              hint="Describes the image for screen readers. Leave empty for decorative images."
              value={editing.alt_text ?? ""}
              onChange={(e) => setEditing({ ...editing, alt_text: e.target.value })}
            />
            <ModalFooter>
              <Button variant="ghost" onClick={() => setEditing(null)}>
                Cancel
              </Button>
              <Button loading={action.busy} onClick={save}>
                Save
              </Button>
            </ModalFooter>
          </div>
        </Modal>
      )}
    </div>
  );
}

/** A small "choose image" control backed by the library. */
export function MediaPicker({
  id,
  label,
  value,
  preview,
  onChange,
}: {
  id: string;
  label: string;
  value: string | null;
  preview?: { url: string | null; alt?: string | null } | null;
  onChange: (media: MediaItem | null) => void;
}) {
  const [open, setOpen] = useState(false);
  return (
    <div className="space-y-1.5">
      <span className="block text-[11.5px] font-semibold uppercase tracking-[0.06em] text-[var(--tx-2)]">
        {label}
      </span>
      <div className="flex items-center gap-2">
        <span className="grid size-12 shrink-0 place-items-center overflow-hidden rounded-lg border border-[var(--line)] bg-[var(--bg-3)]">
          {preview?.url ? (
            <Image
              src={preview.url}
              alt=""
              width={48}
              height={48}
              unoptimized
              className="size-full object-contain"
            />
          ) : (
            <ImagePlus className="size-4 text-[var(--tx-3)]" aria-hidden />
          )}
        </span>
        <Button type="button" size="sm" variant="secondary" onClick={() => setOpen(true)}>
          {value ? "Change" : "Choose"}
        </Button>
        {value && (
          <Button type="button" size="sm" variant="ghost" onClick={() => onChange(null)}>
            Remove
          </Button>
        )}
      </div>
      {open && (
        <Modal
          open
          wide
          title={label}
          description="Choose an image from this organization's library."
          onClose={() => setOpen(false)}
        >
          <MediaLibrary
            id={id}
            onPick={(media) => {
              onChange(media);
              setOpen(false);
            }}
          />
        </Modal>
      )}
    </div>
  );
}
