# CCCL security implementation and release gates

This is the working record for the 13-phase security roadmap in
`D:\Application_Security_Roadmap.pdf`. The roadmap covers development,
deployment, operations, and retirement. Code controls below are implemented;
hosting and organizational controls require owner verification. This document
is not a production approval.

## Assets and data

| Asset | Classification | Access and handling |
|---|---|---|
| Public campaign copy, approved dancer names and photos | Public | Published after approval and consent |
| Source code, deployment configuration, audit history | Internal | Individual developer access and reviewed changes |
| Dancer contact, guardian details, donor records, exports | Confidential | Staff only; no public search or response fields |
| Password hashes, sessions, OTP hashes, PayPal and SMTP keys | Restricted | Server environment and private database; never in Git or logs |

PayPal, SMTP, MySQL, the web host, and GitHub Actions are the current integration
and infrastructure inventory. There is no SaaS tenancy, mobile or desktop app,
AI inference, RAG, Redis worker, or public token API at present. Reassess their
roadmap controls before adding any of them.

## Threats and current controls

| Threat | Control and verification | Owner |
|---|---|---|
| Admin impersonation or privilege escalation | Password hashing, OTP, rate limits, role middleware, session regeneration, role tests; password reset returns to login | Application team |
| Fake or repeated PayPal event | PayPal signature postback, unique event ID, server order lookup, matching reference/capture/amount/currency, transaction lock, webhook tests | Application team |
| Refund or reversal changes totals | Verified capture lookup, bounded refund amount, idempotent event processing, vote adjustment; refund tests | Application team |
| Public input changes money or workflow | Server-side amount and state rules, validation, CSRF, scoped dancer lookup, payment tests | Application team |
| Malicious photo or private data disclosure | MIME/size/dimensions checks, image re-encoding and metadata removal, randomized filenames, approval before public display | Application team |
| Cross-site script, framing, cache leakage | Escaped Blade output, CSP, frame protection, nosniff, private no-store responses, header tests | Application team |
| Missing payment callback | Five-minute reconciliation command for unfinished PayPal orders; scheduler must run on host | Application team / host |
| Secret or dependency compromise | Ignored environment files, lockfiles, Composer and npm audits, CI test gate | Repository owner |

## Release blockers and owner verification

- **Repository owner:** Require pull request review, branch protection, CODEOWNERS
  for authentication, payment, deployment, and migration files; enable secret
  scanning and dependency alerts. Review Git history for exposed credentials and
  rotate any discovered secret. The requirement PDF contains a PayPal password:
  the account owner must rotate it and enable MFA.
- **PayPal account owner:** Supply live client ID, secret, and webhook ID through
  the host secret store. Subscribe the webhook to capture completion, refund, and
  reversal events. Verify a real sandbox transaction, duplicate event, partial
  refund, and reversal end to end. Reconcile opening and daily totals with PayPal.
- **Host owner:** Serve only `public/` over HTTPS; keep database, queue, cache,
  application source, and storage private. Use least-privilege database accounts,
  secure database transport where supported, firewall rules, patching, and
  restricted SSH. Set `APP_ENV=production`, `APP_DEBUG=false`,
  `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`,
  `PAYPAL_BASE_URL=https://api-m.paypal.com`, `PAYPAL_DEMO_MODE=false`, and
  `PAYPAL_WEBHOOK_ID`. Application boot rejects incomplete production settings.
  Run `schedule:run` every minute and monitor failures.
- **Operations owner:** Define data retention, access and deletion process, RPO
  and RTO; encrypt and isolate backups, test restores and rollback, configure
  SMTP SPF/DKIM/DMARC, centralize alerts, and assign incident contacts. Test
  staging with authorized DAST and manual payment, upload, session, and access
  checks. Do not send live traffic until recovery and monitoring work.
- **Compliance owner:** Confirm applicable fundraising, privacy, payment, child
  consent, and tax obligations and approve notices and retention.

Daily: review alerts, payment anomalies, and backup jobs. Weekly: review
dependency and source scan findings. Monthly: review patches, privileged
accounts, and a sample restore. Quarterly: rehearse incident response and
recovery. At retirement, revoke credentials and webhooks, disable endpoints,
remove DNS, and delete data and backups according to the approved schedule.

Record each exception with owner, reason, mitigation, and expiry. Exposed
credentials, unauthorized access, unverified payments or webhooks, a confirmed
high-impact vulnerability, or no tested recovery path block production release.
