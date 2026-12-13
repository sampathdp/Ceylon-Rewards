"use client";

import { useRouter } from "next/navigation";
import Link from "@/admin/components/ui/Link";
import { submitFilters } from "@/admin/lib/get-form";
import { inputClass, labelClass } from "@/admin/components/ui/Field";

export type FilterInput = {
  name: string;
  label: string;
  type?: "text" | "date" | "select";
  placeholder?: string;
  options?: readonly string[];
};

type Props = {
  basePath: string;
  inputs: FilterInput[];
  values: Record<string, string | undefined>;
};

const control = `${inputClass} border-[var(--line)]`;

/** A GET form: filters live in the URL so a filtered view can be shared or bookmarked. */
export function FilterForm({ basePath, inputs, values }: Props) {
  const router = useRouter();
  const active = inputs.some((input) => values[input.name]);

  return (
    <form
      onSubmit={submitFilters(basePath, router.push)}
      className="adm-card mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] p-4"
    >
      {inputs.map((input) => (
        <div key={input.name} className="min-w-40 flex-1 space-y-1">
          <label htmlFor={`filter-${input.name}`} className={labelClass}>
            {input.label}
          </label>
          {input.type === "select" ? (
            <select
              id={`filter-${input.name}`}
              name={input.name}
              defaultValue={values[input.name] ?? ""}
              className={control}
            >
              <option value="">Any</option>
              {input.options?.map((option) => (
                <option key={option} value={option}>
                  {option.replace(/_/g, " ")}
                </option>
              ))}
            </select>
          ) : (
            <input
              id={`filter-${input.name}`}
              name={input.name}
              type={input.type ?? "text"}
              defaultValue={values[input.name] ?? ""}
              placeholder={input.placeholder}
              className={control}
            />
          )}
        </div>
      ))}
      <button
        type="submit"
        className="min-h-9 rounded-lg border border-transparent bg-[var(--ac)] px-3.5 text-[13.5px] font-semibold text-[var(--on-ac)] hover:brightness-110"
      >
        Apply
      </button>
      {active && (
        <Link
          href={basePath}
          prefetch={false}
          className="py-2 text-[13px] text-[var(--tx-2)] hover:text-[var(--tx-0)]"
        >
          Clear filters
        </Link>
      )}
    </form>
  );
}
