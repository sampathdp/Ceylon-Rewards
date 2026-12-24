import { apiFetch } from "@/lib/api/client";
import type { MyProfile } from "@/lib/account/types";

/**
 * Browser side of customer authentication and account actions (ADR-0005/0016):
 * cookie sessions with a double-submit XSRF token. The session cookie is HttpOnly and
 * never readable here; only the XSRF cookie is, and it is echoed back as a header on
 * every state-changing request. Every endpoint is "me": nothing here sends a user id.
 */

export type Customer = {
  id: string;
  email: string;
  email_verified: boolean;
  first_name: string | null;
  last_name: string | null;
};

function xsrfToken(): string {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : "";
}

/** Starts the session and receives the XSRF cookie. Safe to call repeatedly. */
async function ensureCsrf(): Promise<void> {
  await apiFetch("/auth/csrf", { credentials: "include" });
}

export async function send<T>(
  method: "POST" | "PATCH" | "PUT" | "DELETE",
  path: string,
  body?: unknown,
): Promise<T> {
  await ensureCsrf();
  return apiFetch<T>(path, {
    method,
    body,
    credentials: "include",
    headers: { "X-XSRF-TOKEN": xsrfToken() },
  });
}

export async function signIn(email: string, password: string, remember = false): Promise<Customer> {
  return (await send<{ data: Customer }>("POST", "/auth/login", { email, password, remember })).data;
}

/** Sends a login code by SMS. The API answers the same whether or not the number has an account. */
export const requestLoginCode = (phone: string) => send("POST", "/auth/otp/request", { phone });

export async function verifyLoginCode(phone: string, code: string, remember = false): Promise<Customer> {
  const body = { phone, code, remember };
  return (await send<{ data: Customer }>("POST", "/auth/otp/verify", body)).data;
}

export async function signOut(): Promise<void> {
  await send("POST", "/auth/logout");
}

export type RegistrationInput = {
  /** Slug of the organization the customer registers into (omitted: Ceylon Rewards). */
  organization?: string;
  /** Secret from a single-use invite link (`/register?invite=…`). */
  invite?: string;
  first_name: string;
  last_name: string;
  nationality: "sri_lankan" | "foreign";
  /** Sri Lankan NIC (nationality sri_lankan). */
  national_id?: string;
  /** Passport number (nationality foreign). */
  passport_number?: string;
  /** `YYYY-MM-DD`; members must be at least 13. */
  date_of_birth: string;
  address_line: string;
  /** District slug. */
  district: string;
  email: string;
  phone: string;
  password: string;
  password_confirmation: string;
  /** From `verifyPhoneCode`: proof that this number received and entered its SMS code. */
  phone_verification_token: string;
  terms_accepted: boolean;
  marketing_opt_in: boolean;
};

/** Texts a code to a number that is about to register. Always answers the same, whoever owns the number. */
export const requestPhoneCode = (phone: string) => send("POST", "/auth/phone/request", { phone });

/** Checks the code and returns the proof registration needs for that number. */
export async function verifyPhoneCode(phone: string, code: string): Promise<string> {
  return (
    await send<{ data: { phone_verification_token: string } }>("POST", "/auth/phone/verify", {
      phone,
      code,
    })
  ).data.phone_verification_token;
}

/** The API answers identically whether or not the email was already registered. */
export function register(input: RegistrationInput, photo?: Blob | null) {
  if (!photo) return send("POST", "/auth/register", input);

  // The live selfie travels with the form, so the request is multipart.
  const form = new FormData();
  for (const [key, value] of Object.entries(input)) {
    form.append(key, typeof value === "boolean" ? (value ? "1" : "0") : String(value));
  }
  form.append("photo", photo, "selfie.jpg");
  return send("POST", "/auth/register", form);
}

export const requestPasswordReset = (email: string) =>
  send("POST", "/auth/forgot-password", { email });

export const resetPassword = (input: {
  token: string;
  email: string;
  password: string;
  password_confirmation: string;
}) => send("POST", "/auth/reset-password", input);

export const resendVerification = () => send("POST", "/auth/email/verification-notification");

/** Self-service profile edit: only the fields given are changed (PATCH /me). */
export const updateProfile = async (input: {
  first_name?: string;
  last_name?: string;
  phone?: string | null;
  date_of_birth?: string | null;
  address_line?: string | null;
  district?: string | null;
  marketing_opt_in?: boolean;
}): Promise<MyProfile> => (await send<{ data: MyProfile }>("PATCH", "/me", input)).data;

/** Changes the password; the current one is re-checked by the API (PUT /me/password). */
export const changePassword = (input: {
  current_password: string;
  password: string;
  password_confirmation: string;
}) => send("PUT", "/me/password", input);

export const uploadPhoto = (file: File) => {
  const form = new FormData();
  form.append("photo", file);
  return send("POST", "/me/photo", form);
};

export const removePhoto = () => send("DELETE", "/me/photo");

export const submitApplication = (answers: Record<string, string>) =>
  send("POST", "/me/applications", { answers });

export const resubmitApplication = (id: string, answers: Record<string, string>) =>
  send("PUT", `/me/applications/${id}`, { answers });

export const uploadApplicationDocument = (
  id: string,
  kind: string,
  file: File,
  replaces?: string,
) => {
  const form = new FormData();
  form.append("kind", kind);
  form.append("file", file);
  if (replaces) form.append("replaces", replaces);
  return send("POST", `/me/applications/${id}/documents`, form);
};

export const requestEmailChange = (input: { email: string; current_password: string }) =>
  send("POST", "/me/email", input);

/** A fresh QR credential. Showing one retires the previous one, so call it only when the member asks. */
export async function issueQr(): Promise<string> {
  return (await send<{ data: { qr_payload: string } }>("POST", "/me/card/qr")).data.qr_payload;
}
