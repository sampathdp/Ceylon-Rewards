import { VerifyView } from "@/components/verify/VerifyView";

/** `/verify#<token>` (QR) and `/verify?via=nfc#<token>` (NFC). Static shell; the token is read in the browser. */
export default function VerifyPage() {
  return <VerifyView />;
}
