# VAPT workstream: authentication, access, registration, privacy

Scope: source review only. No staging URL or test accounts were supplied; dynamic exploitation and infrastructure checks are **NOT TESTED**. No production code or data was changed.

## Finding AA-01 — CSV formula injection in donor export (Medium, CVSS 6.1 estimated)

Location: `app/Http/Controllers/Admin/DonationController.php:45-79,156-159`.

The admin CSV includes donor-controlled names and email addresses. `safe()` prefixes a quote only when the first character is `=`, `+`, `-`, or `@`. A value beginning with tab, carriage return, newline, or other spreadsheet-ignored whitespace can put a formula trigger after that character. Spreadsheet interpretation varies, so exploitability in the staff's chosen spreadsheet is **NOT TESTED**. A malicious donor could target a staff member who opens the export; possible impact includes formula execution and data disclosure from the analyst's workstation.

Safe proof of concept: create a synthetic donor name with a leading tab followed by `=1+1`, export the CSV, and inspect whether the cell is treated as a formula in the supported spreadsheet. Do not use network-calling formulas or real donor data.

Remediation: before `fputcsv`, prefix a single quote for values whose first non-control/whitespace character is a spreadsheet formula trigger, and remove control characters that have no legitimate place in these fields. For example: `preg_match('/^[\\x00-\\x20]*[=+@-]/u', $value)` followed by a quote prefix. Apply to every attacker-influenced text column. Regression verification: export synthetic values with leading tab, CR, LF, spaces and direct formula prefixes, then check the CSV and spreadsheet behavior.

## Findings and coverage notes

- Admin routes are grouped under `staff` (`routes/web.php:55-87`); super admin routes additionally use `can:super-admin` (`:68-86`). Staff role bypass was not demonstrated in source review. Verify with guest, inactive admin, active admin and super admin accounts on staging.
- Login uses a 5-attempt per email and IP limiter (`LoginController.php:20,37-45`), checks active status, then requires a one-time code. OTP verification uses a row lock, a 120-second expiry and three attempts (`AdminLoginOtp.php:58-83`). Session ID is regenerated before pending OTP and after login (`LoginController.php:58`, `OtpController.php:50`). Replay/race testing is **NOT TESTED**.
- OTP plaintext preview is gated to `local`/`testing` and `ADMIN_OTP_DATABASE_PREVIEW` (`AdminLoginOtp.php:29-30,101-104`; `OtpController.php:25-33`). Ensure production environment is not labeled local and the preview flag is false. Deployment verification is **NOT TESTED**.
- Public registration uses validated fields and `Participant` fillable excludes status, source, ownership and approval fields (`DancerRequest.php:17-28,60-70`; `Participant.php:22-25`). It saves pending entries and requires admin review (`RegisterDancer.php:29-43`). Registration abuse and concurrent request behavior are **NOT TESTED**.
- Logout invalidates the session (`LoginController.php:68-75`). Password reset rotates the remember token and invalidates the current session (`NewPasswordController.php:46-73`), but revocation of other active session records after password reset was not established; verify configured session driver and all-device logout requirements before release.

## Safe staging validation

Run existing `LoginTest`, `PasswordTest`, `PermissionTest`, `DancerTest`, `DonationReportTest`, and `SecurityHeadersTest` with synthetic data. Manually test direct access to every admin URL by each role, OTP replay/expiry, password reset token reuse, disabled staff sessions, CSV export formulas, and public privacy fields. Do not infer deployment security from source tests.
