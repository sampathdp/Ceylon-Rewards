import { ApiError } from "./errors";

/** Result of a server action that a form shows back to the user. */
export type ActionState<T = undefined> = {
  ok?: boolean;
  error?: string;
  fieldErrors?: Record<string, string[]>;
  data?: T;
};

/** Run a mutation in the browser and turn failures into form state. */
export async function runAction<T>(work: () => Promise<T>): Promise<ActionState<T>> {
  try {
    return { ok: true, data: await work() };
  } catch (error) {
    if (error instanceof ApiError) {
      return { error: error.message, fieldErrors: error.errors };
    }
    console.error("[admin] request failed", error);
    return { error: "The service is unreachable. Try again." };
  }
}
