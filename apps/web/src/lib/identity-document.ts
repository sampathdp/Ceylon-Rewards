export type Nationality = "sri_lankan" | "foreign";

/** Uppercase, no spaces or dashes. */
export const normalizeDocument = (value: string) => value.replace(/[\s-]+/g, "").toUpperCase();

/** Sri Lankan NIC: old 9 digits + V/X or new 12 digits, with a real birth year and day-of-year. */
export function isValidNic(raw: string, now = new Date()): boolean {
  const nic = normalizeDocument(raw);
  let year: number;
  let days: number;
  let m = /^(\d{2})(\d{3})\d{4}[VX]$/.exec(nic);
  if (m) {
    year = 1900 + Number(m[1]);
    days = Number(m[2]);
  } else if ((m = /^(\d{4})(\d{3})\d{5}$/.exec(nic))) {
    year = Number(m[1]);
    days = Number(m[2]);
  } else {
    return false;
  }
  if (year < 1900 || year > now.getFullYear()) return false;
  if (days > 500) days -= 500;
  return days >= 1 && days <= 366;
}

/** Passport number: 6-9 letters/digits with at least one digit. */
export const isValidPassport = (raw: string) =>
  /^(?=.*\d)[A-Z0-9]{6,9}$/.test(normalizeDocument(raw));
