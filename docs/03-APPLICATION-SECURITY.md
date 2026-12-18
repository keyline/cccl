# Application security rules for CCCL

Source: `D:\Application_Security_Roadmap.pdf`, supplied December 18, 2026. This is the project-specific baseline for the Laravel/MySQL fundraiser. It defines work to do, not a claim that every control already exists. Apply relevant controls throughout development and review them again before launch.

## 1. Plan and design

- Maintain an inventory of public endpoints, admin actions, PayPal, email, uploads, personal data, secrets, hosting, and backups. Classify data as public, internal, confidential, or restricted; document access, purpose, and retention.
- Threat-model registration, admin access, donation/payment confirmation, webhooks, uploads, exports, and the live scoreboard. Record the risk, owner, mitigation, and test for each significant threat.
- Use the permission matrix in the project plan. Deny access by default; verify roles and record ownership on the server and log privileged actions. Review critical files: `.env` handling, authentication, authorization, migrations, payment logic, lockfiles, CI, and deployment configuration.
- Identify applicable privacy, fundraising, and payment obligations with the client or qualified adviser. Select appropriate OWASP ASVS controls for this web app. Define release-blocking risks and an exception owner before launch.

## 2. Developer environment and repository

- Use patched devices, disk encryption, screen locks, endpoint protection, individual accounts, MFA, scoped tokens, and least privilege. Review IDE extensions and revoke departed access.
- Restrict agent filesystem and network access; review generated code. Do not provide production secrets or databases to coding agents. Require human approval for sensitive production actions.
- Protect the repository with branch review, checks, CODEOWNERS for critical files, and secret scanning. Expose only `public/` from the web server. Never commit `.env`, logs, uploads, or database dumps. Commit and review lockfiles.
- Review package publishers and install scripts. Scan Composer and npm dependencies and generate a software component inventory before release. Use Gitleaks, Semgrep or CodeQL, and Trivy or equivalent tooling where available; review findings rather than treating a scan result as proof of safety.

## 3. Rules for every feature

- Use Laravel's established authentication and password hashing. Rate-limit login and recovery, regenerate sessions at login, use secure cookies, expire and revoke sessions, and require reauthentication for critical actions where appropriate. Consider MFA for administrators before public launch.
- Authorize every action and record on the server. Test horizontal and vertical privilege escalation. Do not rely on hidden buttons, client-provided IDs, or role fields.
- Validate and allowlist inputs, including JSON, URLs, file paths, amounts, and dynamic query parameters. Reject unexpected fields for sensitive actions. Use parameterized queries; inspect raw SQL and allowlist any dynamic identifiers.
- Escape output for its context. Sanitize any allowed rich text and avoid unsafe DOM insertion. Apply CSRF protection to cookie-authenticated changes and keep GET requests read-only.
- Restrict CORS and API access, rate-limit costly requests, prevent mass assignment, and inventory endpoints. Protect queue and cache services from public access; validate job data and set retries and timeouts.
- Check upload extension, MIME type, file signature, and size; re-encode images, remove metadata, use safe names and private storage, and scan or quarantine files when an upload workflow requires it. Authorize downloads.
- Keep payment rules server-side. Validate PayPal responses, verify webhook signatures, prevent replay and duplicate transactions, and handle concurrent callbacks, delayed payments, refunds, and reversals. A failed vote update must not undo a confirmed payment. Never count an unconfirmed donation.
- Validate email recipients, protect provider keys, rate-limit sending, and configure SPF, DKIM, and DMARC before live email. Show generic errors; redact secrets and personal data from logs; audit authentication, permissions, exports, and staff actions.

## 4. Data and integrations

- Keep MySQL private. Use separate application and administrative accounts with minimum privileges and encrypted connections where the hosting setup supports them. Protect encryption keys separately and plan rotation.
- Collect only necessary personal data, give clear notices, record consent where needed, and define retention and deletion. Use synthetic or approved masked data in tests; protect and remove temporary exports and dumps.
- Define acceptable data loss and recovery time. Encrypt and isolate backups, monitor failures, and test a restore before launch and periodically thereafter.
- Review PayPal, email, hosting, and other vendors for security, privacy, retention, permissions, and revocation. Set timeouts and validate external responses. Inventory vendors and their credentials.
- Tenant isolation, mobile/desktop app controls, and AI/LLM/RAG/agent controls apply if those capabilities are added. They are not current CCCL features; design and test them before introducing them.

## 5. Verification and release gates

- During development, run relevant feature and security tests and scan source, dependencies, and secrets. Fix confirmed findings and add regression tests. Do not scan production or perform penetration testing without authorization.
- Before release, test the staging site, including authenticated routes, permissions, upload handling, session security, headers, payment edge cases, webhook signatures and replay, refunds, and reporting. Run approved dynamic and manual testing. Document findings, fixes, and time-limited exceptions.
- Protect CI: review workflow changes, pin trusted actions, limit runner permissions, use short-lived credentials, isolate builds, and keep secrets away from untrusted pull requests. Gate releases on tests and unacceptable security findings. Retain a verified rollback artifact and dependency inventory.
- Before production traffic, verify HTTPS, `APP_DEBUG=false`, private files and services, secure cookies, CSP, HSTS after HTTPS verification, `nosniff`, referrer and permissions policies, frame protection, cache controls, firewall rules, backups, monitoring, email authentication, and PayPal live configuration. Smoke-test the deployed release and rollback path.
- A production release is blocked by an exposed credential, unauthorized access, unverified payment or webhook handling, confirmed high-impact vulnerability, or missing recovery capability. Record any other exception with an owner, reason, mitigation, and expiry.

## 6. Operations and retirement

- Monitor login failures, privilege changes, large exports, API abuse, payment anomalies, uptime, backup failures, and critical file changes. Assign alert owners and a containment procedure. Add edge rate limits and resource protection suited to the host.
- Review alerts and backups daily; scan dependencies and findings weekly; review patches, privileged access, and sample restores monthly; exercise incident response and recovery periodically. Respond immediately to urgent advisories.
- Maintain an incident process: detect, assess, contain, preserve evidence, investigate, eradicate, recover, and learn; meet any applicable notification duties. Keep patch, access review, recovery, and audit records.
- On retirement, disable endpoints, jobs, and webhooks; revoke credentials; remove obsolete DNS and servers; provide authorized exports; delete data according to retention rules; and verify decommissioning.
