# CCCL second-pass VAPT report

**Assessment date:** 2026-12-22. **Scope:** repository source and configuration review, local automated tests, Composer and npm advisory checks. Three independent review tracks covered payments, identity/privacy, and deployment/browser security. This was a non-destructive local assessment. The live site, cPanel, database contents, PayPal account, mail provider, and infrastructure were **not tested**. This report is not production release approval.

## Findings

| ID | Severity | Evidence and impact | Required action |
| --- | --- | --- | --- |
| V2-01 | Medium, confirmed | `composer.lock` pins `league/commonmark` at 2.10.15. `composer audit` reports advisory `PKSA-pfdn-kcbw-n4m7` / `GHSA-3jp3-hwvj-8g9p`, affecting versions below 2.11.1. No direct application Markdown rendering was found, so exploitability in this app is unconfirmed. | Update the locked dependency to a non-affected compatible version, review the advisory and transitive constraints, rerun tests and `composer audit`. |
| V2-02 | Medium, confirmed | `app/Http/Middleware/SecurityHeaders.php` permits `unsafe-eval` globally so the standard Alpine build can evaluate HTML expressions. This reduces the CSP's protection if script injection occurs. The policy also permits `blob:` images for the local photo preview; that narrower allowance is intentional. | Migrate to `@alpinejs/csp`, refactor unsupported inline expressions, remove `unsafe-eval`, and verify registration and admin interactions in a browser under the production CSP. Record an owner decision if deployment proceeds before this work. |
| V2-03 | Medium, validation gap | `app/Http/Controllers/PayPalWebhookController.php:86-117` applies signed refund/reversal event amounts against the capture record without an independent PayPal refund/capture lookup. Signature verification and event/refund ID deduplication exist, but real partial-reversal and out-of-order payload behavior remains unverified. | Run PayPal Sandbox cases for partial refund, later refund, reversal, replay, and out-of-order delivery. Reconcile with PayPal's capture/refund state where needed before live donations. |
| V2-04 | Low, validation gap | `app/Http/Controllers/PayPalWebhookController.php:63` and `app/Actions/ConfirmDonation.php:24` use the first capture in an order response. The app creates a single purchase unit, but multiple-capture response behavior has not been validated. | Verify real Sandbox response shapes or explicitly reject unexpected multiple captures; keep donation totals tied to confirmed captures. |

## Operational observations and release gates

- The local mail queue had 9 pending jobs at the time of review. Queued admin invitations need a running worker and delivery monitoring; a success banner only confirms enqueueing. This is a delivery issue, not evidence of unauthorized access.
- A local admin invitation bearer link was displayed in the conversation during troubleshooting. Rotate that invitation token before relying on it, and keep future setup links out of reports and logs.
- Previous screenshots showed detailed Laravel exceptions on a public domain. Verify `APP_DEBUG=false` and clear cached configuration on the deployed server. This report did not inspect the current live setting.
- Verify the actual domain document root exposes only `public/`. The root `.htaccess` intentionally denies access when the Laravel project directory is web served.
- Verify the live CI/CD target, remote `public/build/manifest.json`, PHP version, HTTPS, database permissions, private storage, backups, queue worker, PayPal live webhook and merchant settings, and rollback path. Do not treat a successful build as a production smoke test.

## Verification performed

- Sequential local PHP suite: **88 passed**. An initial parallel run had database-test interference; the standalone rerun passed.
- Focused PayPal review: **11 tests passed, 64 assertions**.
- `npm.cmd audit --audit-level=high`: **0 advisories**.
- `composer audit`: **1 medium advisory** (V2-01).
- No browser interaction test, PayPal Sandbox transaction, webhook delivery, production dynamic scan, or live infrastructure test was performed.

**Release status:** Open. Resolve V2-01 and V2-02, validate V2-03 and the operational gates, and record owner decisions for any remaining exceptions under `docs/03-APPLICATION-SECURITY.md`.
