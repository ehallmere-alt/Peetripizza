# Peetri Pizza — Windows Print Agent (isolated prototype)

Status: **test-only prototype, not installed, not connected to kitchen API**.

Hardware target: Windows 10 Pro, USB POS-58 / Xprinter XP-58IIK (58 mm, ESC/POS).
Python standard library only; no packages, network, web server, API keys, or credentials.

## Behavior

- Default execution is safe preview, **no physical print**.
- Optional explicit demo print submits **one fixed ASCII demo receipt** using Windows RAW spooler.
- The spooler accepting bytes does **not** prove that the printer physically printed them.
- No real order IDs, payment details, names, addresses, phone numbers, or order data.
- No background polling, no auto-start, no request to the live Peetri Pizza site.
- No modification to the approved kitchen screen.

## Future integration — not implemented

1. Server creates print job **only after local confirmation** via `Võta vastu`.
2. Windows agent authenticates and polls a protected queue, with per-location isolation.
3. Agent sends order to printer and records spooler outcome distinctly from physical confirmation.
4. Idempotent job IDs, durable retry, bounded backoff, manually approved reprint, clear status UI.
5. Do not enable for real orders before operator test and independent verification.
6. Bolt Food / Wolt only after official integration authorization.

## Safety

The repo's `main` is behind deployed server v18.15.0. This standalone directory can be
reviewed independently, but must **not** be merged as an integrated solution or deployed
until synchronization and testing are complete.

No printer or Windows machine has been accessed by ChatGPT.
