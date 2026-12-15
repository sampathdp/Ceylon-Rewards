"use client";

import { useActionState, useState } from "react";
import { Download, Layers } from "lucide-react";
import { Button, LinkButton } from "@/admin/components/ui/Button";
import { Alert, FormCard, FormSection, Full, SelectField } from "@/admin/components/ui/Form";
import { Card } from "@/admin/components/ui/Card";
import { Field } from "@/admin/components/ui/Field";
import type { ActionState } from "@/admin/lib/api/action-state";
import { adminDownload } from "@/admin/lib/api/client";
import { ApiError } from "@/admin/lib/api/errors";
import { generateBatchAction } from "./actions";
import type { CardBatch, CardBatchOrganization } from "./types";

type State = ActionState<{ batch: CardBatch; ticket: string }>;

/** Fetches the one-time manufacturer CSV and hands it to the browser as a file download. */
async function saveExport(batchId: string, ticket: string): Promise<void> {
  const { blob, filename } = await adminDownload(
    `/admin/card-batches/${encodeURIComponent(batchId)}/export`,
    { ticket },
  );
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}

type Props = {
  maxQuantity: number;
  /** Organizations the admin may make cards for; empty when they cannot list organizations (platform only). */
  organizations: CardBatchOrganization[];
  /** Preselected organization public id, e.g. from an organization page link. */
  defaultOrganization?: string;
};

export function BatchForm({ maxQuantity, organizations, defaultOrganization }: Props) {
  const [state, action, pending] = useActionState<State, FormData>(generateBatchAction, {});

  const [downloading, setDownloading] = useState(false);
  const [downloadError, setDownloadError] = useState<string | null>(null);

  if (state.ok && state.data) {
    const { batch, ticket } = state.data;
    return (
      <Card className="max-w-2xl space-y-4">
        <div className="flex items-center gap-3">
          <span className="grid size-10 place-items-center rounded-xl border border-[var(--ok)] bg-[var(--ok-dim)] text-[var(--ok)]">
            <Layers className="size-5" aria-hidden />
          </span>
          <div>
            <p className="eyebrow">Batch generated</p>
            <h2 className="text-lg font-semibold">
              <span className="num">{batch.batch_code}</span> ·{" "}
              {batch.generated_count.toLocaleString("en-LK")} cards
            </h2>
            {batch.organization && (
              <p className="text-[13px] text-[var(--tx-2)]">
                For members of {batch.organization.name}
              </p>
            )}
          </div>
        </div>
        <Alert tone="warn">
          Download the manufacturer file now. Card secrets and each card&apos;s registration link
          are shown once and cannot be exported again. The download link works for 30 minutes and
          only for you. If you lose the file, generate a new batch.
        </Alert>
        {downloadError && <Alert>{downloadError}</Alert>}
        <Button
          type="button"
          loading={downloading}
          onClick={async () => {
            setDownloading(true);
            setDownloadError(null);
            try {
              await saveExport(batch.id, ticket);
            } catch (error) {
              setDownloadError(
                error instanceof ApiError ? error.message : "Export failed. Try again.",
              );
            } finally {
              setDownloading(false);
            }
          }}
        >
          {!downloading && <Download className="size-4" aria-hidden />}
          Download {batch.batch_code}.csv
        </Button>
      </Card>
    );
  }

  return (
    <FormCard
      action={action}
      banner={state.error && <Alert>{state.error}</Alert>}
      footer={
        <>
          <LinkButton href="/card-batches" variant="ghost">
            Cancel
          </LinkButton>
          <Button type="submit" loading={pending}>
            {!pending && <Layers className="size-4" aria-hidden />}
            Generate batch
          </Button>
        </>
      }
    >
      <FormSection title="Production run">
        <Full>
          {organizations.length > 0 ? (
            <SelectField
              label="Organization"
              name="organization"
              defaultValue={
                defaultOrganization ??
                organizations.find((o) => o.is_platform)?.id ??
                organizations[0]?.id
              }
              required
              hint="Cards carry this organization's prefix and are only given to its members."
              error={state.fieldErrors?.organization?.[0]}
            >
              {organizations.map((o) => (
                <option key={o.id} value={o.id}>
                  {o.name}
                  {o.is_platform ? " (platform)" : ""}
                </option>
              ))}
            </SelectField>
          ) : (
            <p className="text-[13px] text-[var(--tx-2)]">
              Cards are made for the platform organization.
            </p>
          )}
        </Full>
        <Field
          label="Quantity"
          name="quantity"
          type="number"
          min={1}
          max={maxQuantity}
          defaultValue={100}
          required
          hint={`Up to ${maxQuantity} cards per batch. All are created together or not at all.`}
          error={state.fieldErrors?.quantity?.[0]}
        />
        <Field
          label="Manufacturer (optional)"
          name="manufacturer"
          maxLength={120}
          error={state.fieldErrors?.manufacturer?.[0]}
        />
        <Full>
          <Field
            label="Notes (optional)"
            name="notes"
            maxLength={1000}
            error={state.fieldErrors?.notes?.[0]}
          />
        </Full>
      </FormSection>
    </FormCard>
  );
}
