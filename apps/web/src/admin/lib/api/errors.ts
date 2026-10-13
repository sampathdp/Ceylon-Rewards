/** One error class for the whole app: the shared fetch wrapper throws it, so `instanceof` works in admin code. */
export { ApiError, type Problem } from "@/lib/api/errors";
