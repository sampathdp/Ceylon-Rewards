"use client";

import { useEffect, useState } from "react";
import { adminApi } from "./client";
import { ApiError } from "./errors";
import { useAdminDataVersion } from "./refresh";

export type Query<T> = {
  /** Undefined while loading or after a failure. Keeps the previous answer while reloading. */
  data: T | undefined;
  loading: boolean;
  error: Error | null;
  /** True when the API answered 404 (show a "not found" state instead of an error). */
  notFound: boolean;
};

type State<T> = { path: string; version: number; data?: T; error?: Error };

/**
 * Loads a GET from the admin API in the browser. Pass `null` to wait (for example until a route
 * id is known). It loads again when the path changes or after any change made by an action.
 */
export function useAdminQuery<T>(path: string | null): Query<T> {
  const version = useAdminDataVersion();
  const [state, setState] = useState<State<T> | null>(null);

  useEffect(() => {
    if (path === null) return;
    let live = true;
    adminApi.get<T>(path).then(
      (data) => live && setState({ path, version, data }),
      (error: unknown) => live && setState({ path, version, error: error as Error }),
    );
    return () => {
      live = false;
    };
  }, [path, version]);

  // While a refresh of the same path is in flight, keep showing the last answer.
  const current = state && state.path === path ? state : null;
  const error = current?.error ?? null;
  return {
    data: current?.data,
    loading: path === null || current === null,
    error,
    notFound: error instanceof ApiError && error.status === 404,
  };
}
