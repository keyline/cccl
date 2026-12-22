# CCCL application security audit and VAPT report

**Assessment date:** 2026-12-21. **Scope:** local source, configuration, route inventory, automated tests, and dependency advisories. This was an authorized, non-destructive assessment. No staging URL, test accounts, PayPal Sandbox credentials, production host, or infrastructure access was supplied. Dynamic penetration testing, live server checks, and payment end-to-end validation are **NOT TESTED**. No application code or production data was changed.

## A. Executive security summary

**Overall risk: High, pending remediation and staging validation.** The most consequential source findings concern PayPal merchant identity validation and reversal accounting. Public registration photos are placed on a public disk before approval. These are source-level findings; successful exploitation against a deployed system has not been claimed. A production release also remains subject to the gates in `docs/03-APPLICATION-SECURITY.md` and `docs/04-SECURITY-IMPLEMENTATION.md`, including verified recovery.

The application is Laravel 13 on PHP 8.3, with MySQL intended for deployment. It uses server-rendered Blade pages, staff password plus email OTP authentication, public dancer registration, PayPal Orders API v2, verified webhook processing, and role-gated staff pages. The route inventory contains public registration, donation creation/capture, receipt and webhook endpoints, staff administration, Laravel health/storage routes, and no separate public API file. The route list and code review are snapshots of this worktree, which had pre-existing uncommitted changes.

**Verification completed:** `php artisan test` passed 84 tests and 519 assertions. `composer audit --locked --no-interaction` reported no advisories; `npm.cmd audit --package-lock-only --json` reported zero vulnerabilities. These scans do not establish that dependencies or the application are secure. Composer also warned that the installed Composer executable is outdated and missing security fixes; update the developer/build tool before release.

## B. Detailed vulnerability report

| ID | Severity | Affected module | Finding and evidence | Impact / safe verification |
|---|---|---|---|---|
| PAY-01 | High, provisional | PayPal confirmation | `app/Actions/ConfirmDonation.php:27-42` checks order, reference, amount and currency but does not compare PayPal payee/merchant identity with an expected merchant ID. `app/Services/PayPal.php` does not set an explicit payee. | An unintended recipient could be attributed to the campaign if such an order were returned. The practical attack path is **NOT TESTED**; server-held PayPal credentials constrain it. Use a mocked order with matching financial fields and a different payee, then a Sandbox merchant configuration check. |
| PAY-02 | High | Refund/reversal accounting | `app/Http/Controllers/PayPalWebhookController.php:92-142` accepts adjustments only from `Completed` or `PartiallyRefunded`, but sets `Reversed` after any reversal amount, including a partial amount. | A later valid adjustment can return 503 while retained money and votes remain overstated. Reproduce with a synthetic $100 capture, $20 reversal and $80 follow-up adjustment; verify final net amount and votes. |
| S-01 | Medium | Photo storage/privacy | `app/Actions/RegisterDancer.php:26`, `app/Support/DancerPhoto.php:35-47` place waiting registrations on the `public` disk. | Anyone with the URL can retrieve a photo before approval or after hiding. The random filename limits discovery, but the policy requires private preapproval storage. Test with a synthetic photo and known path on staging. |
| S-02 | Medium, provisional | Registration availability | `app/Http/Requests/DancerRequest.php:27` permits 10 MB/9000×9000 images; `app/Support/DancerPhoto.php:26-29` raises worker memory to 512 MB for decoding. | Concurrent compressed images may exhaust workers. Load impact is **NOT TESTED**. Measure peak memory with synthetic maximum-size images in isolated staging. |
| AA-01 | Medium, provisional | Donation CSV export | `app/Http/Controllers/Admin/DonationController.php:45-79,156-159` only protects formula-leading strings when the formula marker is the first character. | Spreadsheet-ignored leading control/whitespace may allow a formula when staff opens a donor CSV. Spreadsheet behavior is **NOT TESTED**. Export a synthetic name containing a leading tab followed by `=1+1`; do not use network formulas. |
| S-03 | Low | Browser CSP | `app/Http/Middleware/SecurityHeaders.php:24` permits `unsafe-inline` scripts. | Weakens protection if HTML injection exists; no exploitable XSS was found. Verify nonce or external-asset migration in staging. |
| S-04 | Low | Public receipt privacy | `routes/web.php:29`, `app/Http/Controllers/Public/DonationController.php:96-100` expose receipts to holders of random references. `resources/views/public/thank-you.blade.php` shows amount, dancer and PayPal capture ID, but no donor name or email. | Shared URLs reveal transaction details. Reference enumeration was not demonstrated. Test a synthetic shared URL and confirm the intended disclosure policy. |

CVSS scores are omitted because environmental exploitability and impact have not been established. The workstream reports contain fuller source notes: [authentication and access](vapt-auth-access.md), [payment](vapt-payments.md), and [public surface](vapt-surface.md).

## C. Code-level remediation

1. **PAY-01:** Configure an expected merchant ID as a server secret/config value. In `ConfirmDonation`, require the returned purchase unit/capture payee merchant ID to match it before marking a donation completed. Reject absent and mismatched identity. Add mocked mismatch and Sandbox tests.
2. **PAY-02:** In `PayPalWebhookController::refund`, reconcile reversal semantics with the verified PayPal capture/refund state. Permit valid later adjustments, deduplicate each PayPal event/refund ID, and derive net money and vote changes from the accumulated confirmed adjustment amount. Test partial reversal, later refund, duplicate and concurrent delivery.
3. **S-01:** Save registration photos to private storage and serve them through an approved-status check, or publish only approved derivatives and remove them when hidden/declined. Test waiting, approved, hidden and declined access.
4. **S-02:** Lower upload pixel limits according to measured worker capacity, check dimensions before full decode, and bound concurrent processing. Test peak memory and response behavior.
5. **AA-01:** Normalize or reject control characters in exported text and quote cells when the first non-control/whitespace character is `=`, `+`, `-` or `@`. Test the actual spreadsheet used by staff.
6. **S-03/S-04:** Move inline scripts into assets or use CSP nonces; document whether receipt amount/capture ID are intended to be visible to any URL holder.

## D. Security improvement roadmap

| Timing | Work | Owner / gate |
|---|---|---|
| Immediate | Resolve PAY-01 and PAY-02, then run PayPal Sandbox capture/refund/reversal and replay tests. | Application and PayPal owners; block release until validated. |
| Priority 1 | Move preapproval photos to private storage; verify no existing pending/hidden photos are publicly retrievable. | Application owner. |
| Priority 2 | Measure upload resource use; harden CSV export; decide receipt disclosure policy. | Application and operations owners. |
| Priority 3 | Remove CSP `unsafe-inline`; update Composer tooling and retain dependency scan evidence. | Application/build owners. |
| Release gates | Verify staging access matrix, OTP/session behavior, CSRF, uploads, headers, TLS, document root, secrets, database exposure, backups/restore, logging and monitoring. Record exceptions with owner, mitigation and expiry. | Host, operations and repository owners; see security rule documents. |

## E. Final security validation / closure status

**Local remediation completed on 2026-12-21:** PAY-01, PAY-02, S-01, S-02, AA-01, S-03, and S-04 have code changes. Regression coverage includes merchant mismatch, partial reversal followed by another adjustment, approved-only photo access, CSV formula prefixes, CSP nonce, and receipt privacy. The full local suite passed **88 tests / 535 assertions**, and `npm.cmd run build` passed. This is source and local automated validation, not closure of deployed risks.

**Deployment prerequisites:** Configure the actual receiving `PAYPAL_MERCHANT_ID` in the server environment. Run `php artisan dancers:privatize-photos` on the deployed data before the updated application serves traffic; this migrates existing derivatives off the public disk and removes public copies after size verification. Back up and verify the migration outcome. These actions were not run in this workspace against production data.

**Still open for staging/owner validation:** PayPal Sandbox capture, webhook replay, partial refund/reversal and merchant identity behavior; manual role and OTP/session tests; photo retrieval before approval and after hiding for existing records; upload memory/load measurement; spreadsheet CSV behavior; deployed CSP/browser checks; HTTPS, private document root, database and backup recovery checks. Staging DAST, production configuration, network/service checks, and backup restoration are **NOT TESTED**. This document is not a production release approval.

**CSP compatibility risk (December 22):** The app currently uses Alpine's standard build, which needs `unsafe-eval` to run attribute expressions. The CSP now permits it so the registration controls work; this weakens script injection defense. Replace the standard build with Alpine's CSP build and refactor unsupported inline expressions before treating the CSP release gate as complete. Browser verification and an owner decision on this temporary risk are still required.
