import type { ReactNode } from "react";
import { Inbox } from "lucide-react";

export type Column<Row> = {
  header: string;
  cell: (row: Row) => ReactNode;
  /** Right-align numeric columns. */
  align?: "right";
  className?: string;
};

type Props<Row> = {
  columns: Column<Row>[];
  rows: Row[];
  rowKey: (row: Row) => string;
  /** Shown when there are no rows. Say what to do next, not just "no data". */
  empty?: ReactNode;
  /** Rendered inside the card under the rows, e.g. the pager. */
  footer?: ReactNode;
};

/** Primary cell link: strong text that turns gold on hover. */
export const rowLink =
  "font-semibold text-[var(--tx-0)] transition-colors hover:text-[var(--ac-bright)]";
/** Secondary line under a primary cell value. */
export const subLine = "block text-xs font-normal text-[var(--tx-2)]";

/** Table inside a card: uppercase sticky header, soft row dividers, hover highlight. */
export function DataTable<Row>({
  columns,
  rows,
  rowKey,
  empty = "Nothing to show.",
  footer,
}: Props<Row>) {
  if (rows.length === 0) {
    return (
      <div className="adm-card flex flex-col items-center gap-2 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg-1)] px-4 py-12 text-center text-[13px] text-[var(--tx-2)]">
        <Inbox className="size-7 text-[var(--tx-3)]" aria-hidden />
        {empty}
        {footer && <div className="w-full">{footer}</div>}
      </div>
    );
  }

  return (
    <div className="adm-card overflow-x-auto rounded-2xl border border-[var(--line)] bg-[var(--bg-1)] shadow-[var(--sh-1)]">
      <table className="w-full min-w-[640px] border-collapse text-[13px]">
        <thead>
          <tr>
            {columns.map((column) => (
              <th
                key={column.header}
                scope="col"
                className={`sticky top-0 whitespace-nowrap border-b border-[var(--line)] bg-[var(--bg-1)] px-3.5 py-2.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-[var(--tx-2)] ${
                  column.align === "right" ? "text-right" : "text-left"
                }`}
              >
                {column.header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((row) => (
            <tr key={rowKey(row)} className="transition-colors duration-100 hover:bg-[var(--bg-2)]">
              {columns.map((column) => (
                <td
                  key={column.header}
                  className={`border-b border-[var(--line-soft)] px-3.5 py-[11px] align-middle leading-5 text-[var(--tx-1)] ${
                    column.align === "right" ? "num text-right" : ""
                  } ${column.className ?? ""}`}
                >
                  {column.cell(row)}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
      {footer}
    </div>
  );
}
