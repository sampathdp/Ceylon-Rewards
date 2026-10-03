import type { ReactNode } from "react";
import { SearchX } from "lucide-react";

type Props = { title: string; description: string; action?: ReactNode; icon?: ReactNode };

export function EmptyState({ title, description, action, icon }: Props) {
  return (
    <div className="flex flex-col items-center rounded-3xl border border-dashed border-line-strong px-6 py-20 text-center">
      <span className="mb-6 flex size-14 items-center justify-center rounded-full border border-line-strong text-gold">
        {icon ?? <SearchX aria-hidden className="size-6" strokeWidth={1.25} />}
      </span>
      <h3 className="font-serif text-3xl font-medium">{title}</h3>
      <p className="mt-2 max-w-sm text-muted">{description}</p>
      {action && <div className="mt-8">{action}</div>}
    </div>
  );
}
