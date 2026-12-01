# Peetri Pizza Service App 18.44.0

PHP + MySQL + vanilla JavaScript/CSS. Estonian kitchen interface; the agreed light kitchen layout is unchanged.

## 18.44 safety changes

- LIVE remains read-only. Local kitchen status never updates official Peetri Pizza orders.
- Dough sending persists a local sending marker before the official POST. Success is marked only after the final local write succeeds. Any timeout, non-2xx or uncertain persistence result is blocked from automatic retry and must be reconciled against the official supplier list.
- Dough sending is allowed only for new local orders in Tellitud / Salvestatud state. Production weekday, age and 15:05 rules remain unchanged.
- Bonus customer lookup sends the QR identifier in a CSRF-protected POST body, not a URL.
- Bonus operations verify the correct closed/open invoice list, reject already-used invoices, and check the available slice balance before spending.
- A per-pizzeria operation ledger stores only one-way hashes and operation states (no customer IDs, names or raw receipt numbers). Completed and uncertain operations cannot be submitted again automatically.
- Both official write switches remain OFF by default. No real supplier or bonus operation is executed by the test suite.

## Testing

The release-check workflow runs tests/api/battery.py and tests/api/v1844.py against a copied app and a local fake upstream server. The harness rewrites the upstream origin inside the copy and enables its schedule bypass only under PHP's local loopback test server. It never contacts production.

## Deployment safety

Do not deploy or enable either switch until the PR is reviewed and the owner approves a separate controlled kitchen test. Keep private_data, external auth/location configs and session files protected and backed up.
