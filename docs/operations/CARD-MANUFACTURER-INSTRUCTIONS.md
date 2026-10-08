# Card manufacturer instructions

## What you receive
One CSV per batch (for example `CR-BATCH-2026-001.csv`) with three columns:

| Column | Meaning |
|---|---|
| Card Number | The 16-digit number printed on the card. It is a label only. |
| URL (QR and NFC) | The address for this one card. |
| Status | Always `UNASSIGNED` at this point. |

## What to encode
- **QR code:** encode the URL from the CSV, exactly as written (including the `#` and everything after it).
- **NFC chip:** write the same URL as a single NDEF URI record.
- QR and NFC must carry the identical URL. Do not shorten, re-encode, add parameters, or change the case.
- Each row is one physical card. Never reuse a URL on a second card.

## Card number to URL
The Card Number in a row belongs to the URL in the same row. Print the Card Number on the card so staff can find it. Do not use the NFC chip serial number for anything.

## Test before shipping
1. Scan the QR of a sample of cards, and tap the NFC of the same cards, with a phone.
2. The page must open and show **"Ceylon Rewards Card — this card has not been activated yet."**
3. Any other screen (error, "VERIFICATION INVALID") means the URL was written wrongly. Re-check that card.
4. Check that the printed Card Number matches the row, and that QR and NFC of one card open the same page.

## Keep it private
The CSV is the only copy of the card secrets. Send it over a private channel, restrict who can open it, and delete it after production. Anyone holding a URL can scan that card.
