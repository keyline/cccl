# VAPT: public surface, uploads, configuration and dependencies

Scope: source review of this workspace on 2026-12-21. No staging or production host, database, or PayPal account was tested. These are source findings, not claims of successful exploitation.

## S-01: Uploaded photos are exposed before approval (Medium)

`app/Actions/RegisterDancer.php:26` stores every public submission before review. `app/Support/DancerPhoto.php:35-47` writes predictable-format derivative files to the `public` disk, and `config/filesystems.php:41-47,76-78` serves that disk from `/storage`. The random 40-character basename makes guessing impractical, but anyone who obtains the URL can view a waiting, declined, or hidden dancer's photo. The project security rule says private files must stay outside the public web root, and the approval workflow says names/photos are shown only after approval.

Safe PoC: submit a synthetic registration on staging, capture its generated `photo_path` from the test database, and request `/storage/{photo_path}-small.webp` before approval. Do not use a real child's photo. Impact: premature disclosure of a minor's image. Fix: store source and derivatives on a private disk; serve approved photos through a controller that checks status, or copy only approved derivatives to a public disk and remove them on hide/decline. Regression: staging request returns 404 before approval and after hide, and 200 while approved.

## S-02: Image decoding can consume excessive memory per public request (Medium)

`app/Http/Requests/DancerRequest.php:27` accepts up to 10 MB and dimensions up to 9000 by 9000. `app/Support/DancerPhoto.php:26-29` raises each PHP worker memory limit to 512 MB before decoding. `routes/web.php:32` allows 20 public registrations per minute per throttling key. A set of valid highly compressed images can tie up workers and memory. This is a source-level availability risk; load impact was not tested.

Safe PoC: in isolated staging with synthetic 9000×9000 images, measure peak memory and concurrent response times below the configured rate limit. Fix: lower pixel and byte limits to a measured safe bound, reject excessive dimensions before decoding, and use edge limits or a bounded image-processing queue. Verify acceptable peak memory under concurrent uploads.

## S-03: CSP permits inline scripts (Low)

`app/Http/Middleware/SecurityHeaders.php:24` includes `'unsafe-inline'` in `script-src`. This weakens CSP as a defense against an HTML injection elsewhere. Blade templates primarily use escaped interpolation, and no exploitable XSS was established. Fix: move inline scripts to versioned assets or use per-response nonces; remove `'unsafe-inline'`. Verify browser functionality and CSP violation reports in staging.

## S-04: Public payment receipt is a bearer URL (Low, privacy)

`routes/web.php:29` exposes `thank-you/{donation}` without authentication; `app/Http/Controllers/Public/DonationController.php:96-100` displays completed or pending records to whoever has the reference. Review `resources/views/public/thank-you.blade.php` for donor fields before launch and avoid putting identifying data on this page. The reference is random, so this is link-sharing exposure rather than enumeration. Test with synthetic records and shared links.

## Positive controls observed

- Upload validation restricts MIME, dimensions, and size (`DancerRequest.php:27`); the server re-encodes to WebP under a random name (`DancerPhoto.php:29-38`). No original executable upload is served.
- Public routes are enumerated in `routes/web.php:21-36`; no separate API route file was found. Developer preview routes are limited to `local` (`routes/web.php:90-95`).
- Security headers include `nosniff`, frame denial, referrer policy, and a CSP (`SecurityHeaders.php:14-30`). HTTPS/HSTS behavior requires deployed validation.
- CI pins action commits and runs Composer and npm audits before deployment (`.github/workflows/deploy.yml:41-80`).

## Not tested

Live dependency advisories (local audit command did not return during this review), server document root, `.env` exposure, TLS, MySQL network and privileges, backup access, deployed headers, directory listing, dynamic XSS/SQLi, load testing, and actual file retrieval. Inspect these on authorized staging before release.
