# Miami Dance Fundraiser

Website for GoodTakesACrowd.org/miami-dance. Plan, design, and security rules are in [docs](docs). See [security implementation and release gates](docs/04-SECURITY-IMPLEMENTATION.md) before any production deployment.

## Start it on this computer

1. Start MySQL in XAMPP.
2. In this folder, run `php artisan serve`.
3. Open http://localhost:8000

| Page | Address |
|---|---|
| Public holding page | http://localhost:8000/miami-dance |
| Admin | http://localhost:8000/admin |
| Design parts (local only) | http://localhost:8000/design |

Test logins, made only on a local computer. The password for both is `dance-miami-2027`:

- Super admin: `alolika@keylines.in`
- Admin: `admin@example.com`

## First setup on another computer

Needs PHP 8.3+, Composer, Node 22 and MySQL.

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan storage:link
    npm install
    npm run build

Create two empty databases, `donation` and `donation_test`, then:

    php artisan migrate --seed

## Admin email verification

After entering a correct password, both admin roles must enter a six-digit email code. The code expires after two minutes, can be used once, and can be resent after two minutes. Three incorrect entries end that code. SMTP settings live only in the local `.env` file and must be configured separately on each deployment. For local development, the current code is also available in the matching `users.admin_otp_code` row; production stores only a hash and does not expose the code in that column.

The local mail settings and `ADMIN_OTP_DATABASE_PREVIEW=true` were copied from the village_tourism installation. If SMTP rejects this computer, local login displays the code on the OTP page. Production fails closed when email delivery is unavailable. Test delivery with an address you control before relying on email login in another environment.

## PayPal webhooks

Set `PAYPAL_WEBHOOK_ID` to the ID of the registered PayPal webhook. The endpoint is `POST /paypal/webhook`; subscribe it to capture completed, refunded, and reversed events. It verifies each event with PayPal before changing donation records. Run Laravel's scheduler every minute so `paypal:reconcile` checks unfinished orders every five minutes. Verify the full flow with real sandbox transactions before enabling live payments.

## Useful commands

| Command | What it does |
|---|---|
| `npm run dev` | Updates styles while you work |
| `php artisan test` | Runs all tests |
| `php artisan queue:work` | Sends queued emails using the mailer configured in `.env`. |
| `php artisan staff:invite-super-admin "Name" email` | Makes a super admin and emails a link to set a password |
