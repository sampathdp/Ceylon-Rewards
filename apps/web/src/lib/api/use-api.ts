"use client";

import { useCallback, useEffect, useState } from "react";

type State<T> = { key: string; data?: T; failed: boolean };

export type Loaded<T> = {
  /** Undefined while loading or after a failure. */
  data: T | undefined;
  loading: boolean;
  failed: boolean;
  reload: () => void;
};

/**
 * Loads data in the browser (the site is a static export: there is no server to render it).
 * `key` identifies the request; the data loads again when it changes. A failure is reported as
 * `failed`, never thrown, so one broken section cannot take a page down.
 */
export function useApi<T>(load: () => Promise<T>, key: string): Loaded<T> {
  const [state, setState] = useState<State<T> | null>(null);
  const [nonce, setNonce] = useState(0);
  const reload = useCallback(() => setNonce((n) => n + 1), []);

  useEffect(() => {
    let live = true;
    load().then(
      (data) => live && setState({ key, data, failed: false }),
      (error: unknown) => {
        if (!live) return;
        console.error(`[api] ${key} unavailable: ${(error as Error).message}`);
        setState({ key, failed: true });
      },
    );
    return () => {
      live = false;
    };
    // `load` is a fresh closure every render; `key` is what identifies the request.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key, nonce]);

  // A reload (same key) keeps showing the previous data until the new answer arrives.
  const current = state?.key === key ? state : null;
  return {
    data: current?.data,
    loading: current === null,
    failed: current?.failed ?? false,
    reload,
  };
}
