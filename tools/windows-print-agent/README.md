# Peetri Pizza — Windows Print Agent (isolated prototype)

Status: **test-only prototype, not installed, not connected to kitchen API**.

Hardware target: Windows 10 Pro, USB POS-58 / Xprinter XP-58IIK (58 mm, ESC/POS).
Python standard library only; no packages, network, web server, API keys, or credentials.

## Test GUI (new, uninstalled)

`print_demo_gui.py` is a standard-library Tkinter window for Windows. It displays the fixed 58-mm demo receipt, permits setting the installed Windows queue name (default `POS-58`), and asks for an explicit confirmation before submitting **one** demo job. No downloads, installers, background services or credentials are supplied; this is source in GitHub only. It has **not** been tested on the owner's PC or physical printer.

## Offline acceptance queue prototype (uninstalled)

`offline_queue_gui.py` adds three **hard-coded** demonstration orders and a local SQLite record under the Windows user profile. It requires explicit opt-in for physical DEMO printing (off on every program start). Once enabled, clicking **Võta vastu** submits the corresponding DEMO receipt to POS-58 without a Windows dialog.

- **Only demo jobs**, no real order ingestion, APIs, network traffic or background services.
- The SQLite record is written **before** the call to the Windows spooler. After a crash or uncertain failure, it will not silently print again. These cases require manual investigation.
- "Submitted" means accepted by the Windows print spooler **not** proof of physical paper output.
- No UI in this prototype to delete/retry/reset queue entries. Avoid unsafe duplicate prints.
- `test_offline_queue_gui.py` contains offline tests for the acceptance record, restart behavior and ticket width.
- The Windows print flow has **not** yet been physically tested by the owner. This is source code only; nothing was installed.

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

The current GitHub `main` declares v18.17.0; the last owner-provided production archive showed v18.15.0. Actual production deployment has **not** been re-verified. This demo code is in `main` but is **not** installed as a Windows service and must not be used for live orders. See `docs/PEETRI-SHARED-STATUS.md` before further changes.

No printer or Windows machine has been accessed by ChatGPT.
