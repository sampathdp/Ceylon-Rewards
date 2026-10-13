/** Envelope shapes from docs/api/ENDPOINTS.md §2. Replaced by generated types per ADR-0011. */
export type Item<T> = { success: true; data: T };

export type PageMeta = { current_page: number; per_page: number; total: number; last_page: number };
export type Page<T> = { success: true; data: T[]; meta: PageMeta };

export type CursorMeta = {
  per_page: number;
  next_cursor: string | null;
  prev_cursor: string | null;
};
export type CursorPage<T> = { success: true; data: T[]; meta: CursorMeta };
