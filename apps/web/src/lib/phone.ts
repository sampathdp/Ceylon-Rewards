/** Countries offered in the phone field: Sri Lanka first (the default), then the usual markets. */
export type Country = { iso: string; name: string; dial: string };

export const COUNTRIES: readonly Country[] = [
  { iso: "LK", name: "Sri Lanka", dial: "94" },
  { iso: "IN", name: "India", dial: "91" },
  { iso: "MV", name: "Maldives", dial: "960" },
  { iso: "PK", name: "Pakistan", dial: "92" },
  { iso: "BD", name: "Bangladesh", dial: "880" },
  { iso: "NP", name: "Nepal", dial: "977" },
  { iso: "GB", name: "United Kingdom", dial: "44" },
  { iso: "US", name: "United States", dial: "1" },
  { iso: "CA", name: "Canada", dial: "1" },
  { iso: "AU", name: "Australia", dial: "61" },
  { iso: "NZ", name: "New Zealand", dial: "64" },
  { iso: "AE", name: "United Arab Emirates", dial: "971" },
  { iso: "SA", name: "Saudi Arabia", dial: "966" },
  { iso: "QA", name: "Qatar", dial: "974" },
  { iso: "KW", name: "Kuwait", dial: "965" },
  { iso: "OM", name: "Oman", dial: "968" },
  { iso: "BH", name: "Bahrain", dial: "973" },
  { iso: "SG", name: "Singapore", dial: "65" },
  { iso: "MY", name: "Malaysia", dial: "60" },
  { iso: "TH", name: "Thailand", dial: "66" },
  { iso: "JP", name: "Japan", dial: "81" },
  { iso: "KR", name: "South Korea", dial: "82" },
  { iso: "CN", name: "China", dial: "86" },
  { iso: "HK", name: "Hong Kong", dial: "852" },
  { iso: "DE", name: "Germany", dial: "49" },
  { iso: "FR", name: "France", dial: "33" },
  { iso: "IT", name: "Italy", dial: "39" },
  { iso: "ES", name: "Spain", dial: "34" },
  { iso: "NL", name: "Netherlands", dial: "31" },
  { iso: "CH", name: "Switzerland", dial: "41" },
  { iso: "SE", name: "Sweden", dial: "46" },
  { iso: "NO", name: "Norway", dial: "47" },
  { iso: "DK", name: "Denmark", dial: "45" },
  { iso: "IE", name: "Ireland", dial: "353" },
  { iso: "RU", name: "Russia", dial: "7" },
  { iso: "ZA", name: "South Africa", dial: "27" },
  { iso: "BR", name: "Brazil", dial: "55" },
];

export const DEFAULT_COUNTRY = "LK";

export const countryByIso = (iso: string): Country =>
  COUNTRIES.find((c) => c.iso === iso) ?? COUNTRIES[0];

/**
 * What the member typed plus the chosen country, as E.164 (`+94771234567`), or null when it
 * cannot be a mobile number. A leading `0` (trunk prefix) and a repeated country code are dropped.
 * The API validates again; this only saves a round trip.
 */
export function toE164(iso: string, typed: string): string | null {
  const { dial } = countryByIso(iso);
  let digits = typed.replace(/[\s\-().]/g, "");
  if (digits.startsWith("+")) digits = digits.slice(1);
  else if (digits.startsWith("00")) digits = digits.slice(2);
  else digits = digits.replace(/^0+/, "");
  if (digits.startsWith(dial) && digits.length > dial.length + 6)
    digits = digits.slice(dial.length);
  if (!/^\d+$/.test(digits)) return null;

  const full = `${dial}${digits}`;
  // Sri Lankan mobiles are exactly nine digits after +94; other countries vary (6-12 digits).
  if (iso === "LK" ? digits.length !== 9 : digits.length < 6 || digits.length > 12) return null;
  return full.length <= 15 ? `+${full}` : null;
}
