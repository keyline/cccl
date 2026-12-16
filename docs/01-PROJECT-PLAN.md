# Project Plan: Miami Dance Fundraiser

**Site:** GoodTakesACrowd.org/miami-dance
**Event:** 48th Miami Lebanese Festival, live dance competition, Sunday, January 31, 2027
**Stack:** Laravel + MySQL
**Plan date:** December 16, 2026 (46 days before the event)
**Read with:** [02-DESIGN-GUIDELINES.md](02-DESIGN-GUIDELINES.md)

## 1. What we are building

A visitor scans one QR code, picks a dancer, donates with PayPal, and the dancer gets votes. Every dollar helps the Children's Cancer Center of Lebanon (CCCL) through CCCL USA. Blinders Vision Foundation's PayPal account receives the payments.

**The main path has four steps:** Scan QR → Pick a dancer → Choose an amount → Pay.

**The build is a success when:**

1. A first-time visitor can donate from a phone without help.
2. A total never includes money that PayPal has not confirmed.
3. An organizer can add or approve a dancer without training.
4. The scoreboard shows a confirmed donation within about 10 seconds.

## 2. Questions to settle first

### Answered on December 16, 2026

| # | Question | Decision | What it means for the build |
|---|---|---|---|
| **Q1** | Vote price | **$1 = 1 vote for now. It may change later.** | The vote rule lives in one class, `VoteCalculator`. No other code may work out votes. A new rule applies to new donations only, so past votes do not change. |
| **Q2** | Paying by card without a PayPal account | **Left to the payment gateway.** | We show whatever choices PayPal offers. We do not build or promise a card option. |
| **Q3** | Tax | **Tax-exempt.** | The site has a tax text setting, shown in the footer and on the thank-you page. It stays hidden until the client sends the wording (see below). |
| **Q4** | Florida fundraising and paid voting rules | **The client has checked them.** If a problem comes up later, voting and payment will be separated. | Votes and payments are separate parts from day one (section 5.4), so voting can be turned off without touching payments. |

**Still needed for Q3:** the exact tax sentence, plus the legal name and EIN of the tax-exempt organization. "Tax-exempt" describes the organization. "Tax-deductible" is a promise to the donor, so do not write it unless the client's wording says it.

### Still open

Each question has a default so work can start.

| # | Question | Why it matters | Default until answered |
|---|---|---|---|
| Q5 | Can children enter? | We would be publishing a child's name and photo. | Yes, with a parent or guardian's consent recorded |
| Q6 | When does donating close, and what happens in a tie? | This decides the winner. | Super admin closes donations by hand; ties are shown as ties |
| Q7 | Should cash gifts at the event count as votes? | It changes the totals and needs extra controls. | No, online donations only |
| Q8 | Is there a prize or a fundraising goal? | It would change the landing page. | Neither is shown |
| Q9 | Is Spanish needed? | The church holds Mass in English, Spanish and Arabic. | English at launch, with text kept in language files so Spanish can be added |
| Q10 | Where will the site be hosted? | It needs HTTPS, scheduled tasks and the right PHP version. | See section 10 |

### Conflicts already decided in this plan

| Conflict in the requirement | Decision |
|---|---|
| Google Form or phone call (section 1) vs. a registration form on the site (client note 1) | Use the site form, because the client's note adds detail to the original scope. Admins can still enter phone registrations. |
| Show the dancer right after registration (client note 1) vs. admin approves (your instruction) | Public sign-ups wait for approval. Dancers added by an admin go live at once. This stops bad photos or fake names from appearing. |
| "Cancer Society" (section 7) vs. CCCL (client notes) | CCCL. The site must not mention the Cancer Society, which is a different organization. |
| Scoreboard is mentioned in sections on tracking and design, but not in the scope list | Included. |
| "Name of caption in case of a team" | Read as "captain". The form asks for team name and captain name separately. |

### Security: do this today

The PayPal **password is written in the requirement PDF**. Anyone with that file can reach the account.

- Ask the client to change the password and turn on two-step login.
- The website does not need the password. It needs a **Client ID, Secret and Webhook ID** from the PayPal Developer Dashboard.
- Keep those keys only in the server's `.env` file, never in Git, email or chat.
- Remove the password from the PDF before sharing it again.

## 3. Users and permissions

There are three types of user. **Public users have no login or password**, because an account would make donating harder.

| Action | User (public) | Admin | Super admin |
|---|:---:|:---:|:---:|
| See dancers, totals and scoreboard | Yes | Yes | Yes |
| Donate and vote, as many times as they like | Yes | Yes | Yes |
| Register as a dancer | Yes | Yes | Yes |
| Add a dancer (live at once) | | Yes | Yes |
| Approve, decline, edit or hide a dancer | | Yes | Yes |
| See and download the donation list | | Yes | Yes |
| Download the QR code | | Yes | Yes |
| Create or turn off admins | | | Yes |
| Change campaign text, dates and amounts | | | Yes |
| Open or close donations | | | Yes |
| Turn voting on or off | | | Yes |
| See the activity log | | | Yes |

Rules:

- The super admin enters an admin's name and email. The new admin gets an email link to set their own password.
- Admins are turned off, not deleted, so the activity log stays complete.
- The last active super admin cannot be turned off.
- **Nobody can edit a donation, a vote or a total by hand.** Refunds are made in PayPal and the site updates itself.

## 4. Pages

### Public

| Page | Address | Purpose |
|---|---|---|
| Landing | `/miami-dance` | Story, total raised, dancer list, search |
| Dancer | `/miami-dance/dancers/{number}-{name}` | Photo, bio, votes, donate box |
| Thank you | `/miami-dance/thank-you/{reference}` | Amount, votes, dancer, PayPal reference, share |
| Register | `/miami-dance/register` | Dancer sign-up; the link can be shared |
| Scoreboard | `/miami-dance/scoreboard` | Large-screen live ranking |
| Privacy and terms | `/miami-dance/privacy`, `/miami-dance/terms` | Client supplies or approves the text |

The home address `/` redirects to `/miami-dance`.

### Admin

| Page | Purpose | Who |
|---|---|---|
| Log in, forgot password, set password | Access | All staff |
| Home | Waiting approvals, total raised, latest donations | All staff |
| Dancers | List, search, add, edit, approve, decline, hide | All staff |
| Donations | List, filter by dancer and date, download | All staff |
| QR code | Download for print and screen | All staff |
| Admins | Invite, turn off | Super admin |
| Settings | Campaign text, tax text, dates, amounts, open or close donations, voting on or off | Super admin |
| Activity | Who did what, and when | Super admin |

## 5. How the main flows work

### 5.1 Register a dancer

1. The person fills in: individual or team, name (or team name and captain name), email, short bio (or team members), one photo, and consent.
2. The system saves the dancer as **Waiting** and gives the next number. Numbers are never reused, even if a dancer is declined.
3. Two emails go out: "We got your registration" to the dancer, and "New dancer to check" to the admins.
4. An admin opens the dancer and presses **Approve** or **Decline**.
5. On approval, the dancer appears on the landing page and gets an email with their personal fundraising link.

If an admin adds the dancer, steps 2 and 5 happen together. The dancer still gets an email and the admins are still notified.

### 5.2 Donate and vote

1. The visitor opens a dancer's page and chooses $10, $20, $50, $100, $500, $1,000, or another amount.
2. The page says clearly: **"You are giving $50 to Maya Haddad (No. 12). Maya gets 50 votes."**
3. The visitor pays with PayPal or a card in PayPal's window.
4. **Our server**, not the visitor's browser, asks PayPal to complete the payment and checks the result.
5. The thank-you page appears and the totals update.

Rules for custom amounts: whole dollars only, minimum $1, maximum $10,000. The super admin can change the limits.

### 5.3 Donation status

| Status | Meaning | Counted? |
|---|---|:---:|
| `created` | Visitor started but has not paid | No |
| `pending` | PayPal is still checking the payment | No |
| `completed` | PayPal confirmed the money | **Yes** |
| `failed` | Payment was refused | No |
| `expired` | Visitor left without paying | No |
| `partially_refunded` | Some money was returned | Only the part kept |
| `refunded` / `reversed` | Money was returned or disputed | No |

**Total = confirmed money minus refunds.** It is always calculated from the donation records and never stored as a separate number, so it cannot drift. Totals show the full gift before PayPal fees. The fee is stored for reports.

### 5.4 Votes are separate from payments

This is a fixed rule for the whole build, so the client can change or remove voting later.

1. **Payment code knows nothing about votes.** When PayPal confirms money, `ConfirmDonation` marks the donation `completed` and sends a `DonationConfirmed` event.
2. **Voting code listens for that event.** `AwardVotes` asks `VoteCalculator` for the number and saves it in the `votes` table. A refund sends `DonationRefunded`, and the votes are adjusted.
3. **Money totals come from `donations`. Vote totals come from `votes`.** Neither is worked out from the other.
4. **One switch, `voting_enabled`, turns voting off.** Vote counts and vote wording disappear from every page. Donations keep working, and the scoreboard ranks by money raised.
5. **A problem in voting code must never block or undo a payment.** Missing votes are added by a repair task that is safe to run again.
6. A vote does not need a donation (`donation_id` can be empty), so votes that are not tied to payment can be added later.

## 6. Technology

| Part | Choice | Reason |
|---|---|---|
| Framework | Laravel 13 | Current version, with security fixes until March 2028 |
| PHP | 8.3 or newer | Required by Laravel 13 |
| Database | MySQL 8 | As requested |
| Pages | Blade, Tailwind CSS, a little Alpine.js | Fast on phones and simple to maintain |
| Admin panel | Custom Blade pages | Only about eight screens; ready-made panels show more options than these users need |
| Payment | PayPal JavaScript buttons + Orders API v2 | Shows PayPal and card choices without a PayPal library on the server |
| Live totals | Page asks for new totals on a timer | Meets the need without a WebSocket server |
| Email | Laravel Mail, queued, through an email service | A slow email never blocks a page |
| Images | Intervention Image | Resizes photos and removes hidden location data |
| QR code | `endroid/qr-code` | Makes PNG and SVG files |
| Tests | Pest or PHPUnit | Payment code must be tested automatically |

### Your computer: three things to know

Checked on December 16, 2026:

- **XAMPP's PHP is 8.2.4, which is too old for Laravel 13.** Your Homebrew PHP is 8.5.3 and works. Run the site with `php artisan serve` instead of XAMPP's Apache.
- **XAMPP's database is MariaDB 10.4, not MySQL.** It is fine for daily work, but run the full tests on the same MySQL version as the live server before launch.
- **Homebrew's Node is broken** (a missing `llhttp` library). Run `brew upgrade node`, or use the working Node 22 in `/usr/local/bin`.

## 7. Database

Money is stored in **cents as whole numbers**. Times are stored in UTC and shown in Miami time (`America/New_York`).

**users**: `id`, `name`, `email` (unique), `password`, `role` (`super_admin` or `admin`), `is_active`, `invited_by`, `last_login_at`, timestamps

**campaigns**: `id`, `slug` (`miami-dance`), `title`, `tagline`, `story`, `event_date`, `event_time`, `venue_name`, `venue_address`, `ticket_text`, `schedule` (one line each: time - what), `contact_phone`, `contact_email`, `details_final`, `preset_amounts_cents` (JSON), `min_amount_cents`, `max_amount_cents`, `votes_per_dollar` (now 1), `voting_enabled`, `registration_open`, `donations_open`, `next_number`, `legal_text`, `tax_text`, timestamps

> Only one campaign exists for now. This table holds the settings and keeps the `/miami-dance` address ready for later events. No multi-campaign screens are planned.

**participants**: `id`, `campaign_id`, `number` (unique per campaign), `type` (`individual` or `team`), `display_name`, `captain_name`, `email`, `bio`, `photo_path`, `is_minor`, `guardian_name`, `consent_at`, `status` (`waiting`, `approved`, `declined`, `hidden`), `source` (`public` or `admin`), `reviewed_by`, `reviewed_at`, `decline_reason`, timestamps

**donations**: `id`, `reference` (random public ID, unique), `campaign_id`, `participant_id`, `amount_cents`, `refunded_cents`, `fee_cents`, `currency`, `status`, `paypal_order_id` (unique), `paypal_capture_id` (unique), `donor_name`, `donor_email`, `completed_at`, timestamps

**votes**: `id`, `campaign_id`, `participant_id`, `donation_id` (unique, can be empty), `quantity`, `rule` (the vote rule used, such as `1 per $1`), timestamps

**paypal_events**: `id`, `event_id` (unique), `type`, `payload` (JSON), `processed_at`, `error`, timestamps

**activity_logs**: `id`, `user_id`, `action`, `subject_type`, `subject_id`, `details` (JSON), `created_at`

Add indexes on `donations (participant_id, status)` and `votes (participant_id)`. A participant who has donations can be hidden but not deleted.

## 8. PayPal design

This is the riskiest part of the project, so the rules are strict.

### Normal flow

1. The browser sends the dancer and amount to our server.
2. The server checks that the dancer is approved, donations are open and the amount is allowed. It saves a `created` donation.
3. The server creates a PayPal order with the amount and our `reference` in `custom_id`. The same reference is sent as `PayPal-Request-Id`, so a retry cannot create a second order.
4. The visitor approves the payment.
5. The server captures the order, then checks status, amount, currency and `custom_id` against our record.
6. If everything matches, the donation becomes `completed`.

### When something goes wrong

| Problem | Protection |
|---|---|
| Visitor closes the browser after paying | PayPal's webhook message confirms the donation |
| Return page and webhook arrive together | Both use one `ConfirmDonation` action with a database lock |
| PayPal sends the same message twice | `event_id` and `paypal_capture_id` are unique |
| Someone sends a fake webhook | Check PayPal's signature before doing anything |
| Webhook never arrives | A task runs every 5 minutes and asks PayPal about unfinished donations |
| Refund or dispute | `REFUNDED` and `REVERSED` webhooks lower the total |
| Visitor changes the amount in the browser | The server's saved amount is the only one used |
| Donations close while someone is paying | A payment started before closing still counts |
| PayPal is down | Plain message: "Payment is not working right now. You were not charged. Please try again." Show it only when the server knows no payment was taken. |

**Webhooks to turn on:** `CHECKOUT.ORDER.APPROVED`, `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.PENDING`, `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.REFUNDED`, `PAYMENT.CAPTURE.REVERSED`.

### Needed from the client

- Client ID and Secret, for both test and live
- Webhook set up for the live address
- Nonprofit status confirmed with PayPal. PayPal's site lists 1.99% + $0.49 for confirmed charities and 2.89% + $0.49 for others. Check the current rates.

## 9. Security and privacy

- Admin access is checked on the server for every request, not only by hiding buttons.
- Login is limited to 5 tries per minute. Passwords need at least 12 characters.
- Registration and donation forms have request limits and a hidden spam trap field.
- Photos: JPG, PNG or WebP. The person crops the photo to a square, the phone makes it smaller before sending it, and the server accepts up to 10 MB. Each file is re-saved by the server, which removes location data and harmful content.
- Dancer emails, guardian names and donor details never appear on public pages.
- The site never sees or stores card numbers.
- `APP_DEBUG=false` on the live server. HTTPS everywhere.
- Database backup every day, and every hour on event day. Test one restore before launch.

## 10. Hosting and email

**The server needs:** PHP 8.3 or newer with GD and EXIF, an upload limit of at least 12 MB (`upload_max_filesize` and `post_max_size`), MySQL 8, HTTPS, scheduled tasks (cron), a background worker for emails, and SSH access. A small cloud server (VPS) is recommended over shared hosting, because event-day traffic arrives all at once.

**Email:** use a sending service, and add SPF, DKIM and DMARC records for GoodTakesACrowd.org in Namecheap. Without them, emails may land in spam.

**Two copies of the site:** a password-protected test site using PayPal sandbox, and the live site.

## 11. Step-by-step build

The dates are **latest finish dates**, counted back from the event. They are targets, not effort estimates. Launching on January 18 leaves about two weeks for dancers to raise money before the event.

### Phase 0: Prepare (by Dec 18)

- [ ] Send questions Q5 to Q10 to the client, and ask for the tax wording
- [ ] Client changes the PayPal password and turns on two-step login
- [ ] Client starts the PayPal checks: account type and nonprofit status
- [ ] Get PayPal sandbox keys
- [ ] Collect logos: CCCL (received as PDF), church, Blinders Vision Foundation
- [x] Export the CCCL logos to SVG
- [ ] Choose hosting and an email service
- [ ] Fix local Node and create a Git repository

**Done when:** sandbox keys work and the client has the questions.

### Phase 1: Foundation (by Dec 22)

- [x] Install Laravel 13, connect MySQL, set up Tailwind
- [x] Add the colors, fonts and base components from the design guide
- [x] Create all tables, models and factories
- [x] Seed the Miami campaign, one super admin and sample dancers
- [x] Build login, logout, forgot password and set password
- [x] Add roles and server-side permission checks
- [ ] Put the test site online (waiting for hosting, Q10)

**Done when:** a super admin can log in on the test site, and an admin is blocked from super admin pages.

### Phase 2: Admin panel (by Dec 29)

- [x] Admin layout and Home page
- [x] Dancers: list, search, add, edit
- [x] Photo upload with crop, resize and preview
- [x] Automatic dancer number, with a lock so two dancers cannot get the same one
- [x] Approve, decline and hide
- [x] Admins: invite and turn off
- [x] Settings and activity log

**Done when:** an admin can add a dancer and approve another without instructions.

### Phase 3: Public pages (by Jan 4)

- [x] Landing page with event details, story, total, search and dancer cards
- [x] Dancer page with photo, story and sharing
- [ ] Choose a landing page: the first one (`/miami-dance`) or the second look (`/miami-dance/look-2`, only on a developer's computer). Then remove the other one
- [ ] Donate box on the dancer page (payment not connected yet)
- [x] Registration form in three steps, for one dancer or a team, with emails and staff approval
- [x] Share buttons: text message, WhatsApp, Facebook, copy link
- [x] Share image and title for each dancer, so links look right in messages
- [x] Footer and a draft privacy page
- [ ] Client checks the privacy words and gives the terms
- [x] "Registration is not open" and "No dancers yet" versions

- [x] App-style parts: top bar and bottom tabs
- [ ] Donate bar and bottom sheet
- [ ] Client confirms the event times, ticket prices and plan for the day, and that the church allows its photos here
- [x] Touch animations, "dancing squares" background and the "Stop motion" button (design guide, section 13)

**Done when:** every page works on a real iPhone and Android phone, has no sideways scrolling at 320 px, runs smoothly on a low-cost phone, and passes the design checklist.

### Phase 4: PayPal (by Jan 8)

- [ ] PayPal service: create order, capture, look up, check webhook signature
- [ ] `ConfirmDonation` action with lock and checks
- [ ] Connect the donate box and thank-you page
- [ ] Webhook address and event table
- [ ] The 5-minute task for unfinished donations
- [ ] Refund and dispute handling
- [ ] Voting as a separate part: `VoteCalculator`, `AwardVotes`, the `votes` table and the repair task
- [ ] The `voting_enabled` switch on every page
- [ ] Automatic tests for every row in section 8's problem table

**Done when:** all payment tests pass and the sandbox total matches our total to the cent.

### Phase 5: Live totals, emails, reports (by Jan 12)

- [ ] Totals feed, cached for 3 seconds
- [ ] Scoreboard, updating every 5 seconds; other pages every 30 seconds
- [x] Emails: registration received, new dancer to check, approved, declined, admin invite, password reset (written; a real email service is still needed)
- [ ] Donations list with filters and CSV download
- [ ] QR code download as PNG and SVG

**Done when:** a sandbox donation appears on the scoreboard within 10 seconds.

### Phase 6: Test (by Jan 16)

- [ ] Run the test list in section 12
- [ ] Watch five non-technical people donate and two organizers approve a dancer, without helping them
- [ ] Fix every place where someone stops or asks a question
- [ ] Load test: 500 phones open at once
- [ ] Client reviews and approves all text

**Done when:** all five people finish a donation on their own and no serious bugs remain.

### Phase 7: Launch (by Jan 18)

- [ ] Point the domain to the live server and check HTTPS
- [ ] Add live PayPal keys and the live webhook
- [ ] Make one real $1 donation, check it, then refund it and check again
- [ ] Remove sample data
- [ ] Turn on backups, error alerts and uptime checks
- [ ] Print the QR code and scan it from paper with iPhone and Android
- [ ] Give organizers a one-page guide and a 30-minute walkthrough
- [ ] Open registration and donations

**Done when:** a real payment has passed through the live site and been refunded correctly.

### Phase 8: Event (Jan 18 to Jan 31)

- [ ] Compare our totals with PayPal every day
- [ ] **Jan 27:** stop adding features; urgent fixes only
- [ ] **Jan 29:** full practice with the real screen, venue internet and printed QR code
- [ ] **Jan 31:** live support, 8 am to 8 pm Miami time (6:30 pm to 6:30 am in India)
- [ ] Super admin closes donations and downloads the final result

**After the event:** compare the final total with PayPal, send the client the report, keep the site readable with donations closed, and agree when to delete personal data.

## 12. Test list

**Payments**
- [ ] Each preset amount, a custom amount, and blocked amounts ($0, $1.50, over the limit)
- [ ] Cancel, refused card, and browser closed straight after paying
- [ ] Return page and webhook together; the same webhook twice; a fake webhook
- [ ] Full refund, partial refund, dispute, and delayed payment
- [ ] Voting turned off: payments work and no vote wording appears on any page
- [ ] Vote rule changed: old votes stay the same and new donations use the new rule
- [ ] Voting code fails: the payment is still confirmed, and the repair task adds the votes once
- [ ] Same donor gives twice; two donors give to one dancer at the same moment

**Dancers**
- [ ] Individual, team, and child with guardian
- [ ] Waiting, declined and hidden dancers are not public, even by direct link
- [ ] Large photo, sideways phone photo, wrong file type
- [ ] iPhone photo in HEIC format: accepted, or a clear message

**Permissions**
- [ ] Each "no" in the section 3 table is blocked by direct address
- [ ] An admin who is turned off loses access at once

**Devices**
- [ ] iPhone Safari, Android Chrome, desktop Chrome, Edge and Safari
- [ ] Links opened inside Facebook, Instagram and WhatsApp, including payment
- [ ] Slow mobile connection
- [ ] Every public and admin page at 320, 360, 390, 430, 768, 1024 and 1440 px
- [ ] Phone held sideways, and with the keyboard open
- [ ] Animation on a low-cost Android phone, with "reduce motion" on, and with "Stop motion" pressed
- [ ] Text enlarged to 200%, and keyboard only

## 13. Main risks

| Risk | Action |
|---|---|
| PayPal account is limited or not ready for live API payments | Start the account checks in Phase 0. This is the biggest risk to the date. |
| PayPal holds the money after a sudden rise in payments | Client tells PayPal about the event in advance |
| Vote price changes late | The rule is in one class. A new price per dollar is a small change. Packages such as "10 votes for $20" also need new donate-box text. |
| Paid voting has to be separated or stopped | Turn off `voting_enabled`. Payments continue unchanged (section 5.4). |
| Venue internet fails | Scoreboard keeps the last totals on screen; bring a mobile hotspot |
| Bad photo or fake dancer | Nothing public appears without approval |
| Holiday delays in late December | Ask for all client items before December 18 |

## 14. Not included in this version

Donor accounts, dancer login, cash donations, monthly giving, multiple campaign screens, a mobile app, text messages, and tax receipts. PayPal sends donors its own payment receipt.

## 15. Sources

- Client requirement, "Donation Management for Cancer Fundraising", 15-Dec-26
- CCCL USA logo PDFs and the CCCL branding folder on Google Drive
- [Laravel 13 release notes](https://laravel.com/docs/13.x/releases)
- [PayPal webhook events](https://developer.paypal.com/api/rest/webhooks/event-names)
- [PayPal donation fees](https://www.paypal.com/us/digital-wallet/send-receive-money/giving)
- [Our Lady of Lebanon, Miami](https://www.ololmiami.org)

**Not reviewed:** the client's example voting page (tophost.org). The archive link could not be opened and the live site returned an error on December 16. Ask the client for screenshots.
