/** RFC 9457 problem+json as produced by the API (API-ARCHITECTURE §4). */
export type Problem = {
  type?: string;
  title?: string;
  status?: number;
  detail?: string;
  code?: string;
  request_id?: string | null;
  errors?: Record<string, string[]>;
};

export class ApiError extends Error {
  readonly status: number;
  readonly code: string;
  readonly requestId: string | null;
  readonly errors: Record<string, string[]>;

  constructor(status: number, problem: Problem = {}) {
    super(problem.detail ?? problem.title ?? `Request failed with status ${status}`);
    this.name = "ApiError";
    this.status = status;
    this.code = problem.code ?? "unknown_error";
    this.requestId = problem.request_id ?? null;
    this.errors = problem.errors ?? {};
  }
}
