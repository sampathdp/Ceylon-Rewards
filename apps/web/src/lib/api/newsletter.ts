import { apiFetch } from "./client";

/** The API returns 202 only after the address has been accepted for storage. */
export async function subscribeNewsletter(email: string): Promise<void> {
  await apiFetch("/public/newsletter", { method: "POST", body: { email: email.trim() } });
}
