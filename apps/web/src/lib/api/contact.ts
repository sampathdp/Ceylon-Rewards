import { apiFetch } from "./client";

export type ContactPayload = {
  kind: "general" | "partner_enquiry";
  name: string;
  email: string;
  phone?: string;
  subject?: string;
  message: string;
  /** Honeypot: stays empty for people. */
  website?: string;
};

/** Sends the public contact / partner-enquiry form (`POST /public/contact`). Throws ApiError on failure. */
export async function sendContactMessage(payload: ContactPayload): Promise<void> {
  await apiFetch("/public/contact", { method: "POST", body: payload });
}
