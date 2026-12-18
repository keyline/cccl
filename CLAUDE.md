# Miami dance fundraiser (Laravel 13, MySQL)

Read both before building anything:

- `docs/01-PROJECT-PLAN.md`: scope, permissions, database, PayPal rules, phases
- `docs/02-DESIGN-GUIDELINES.md`: mobile-first rules, wording, colors, animation
- `docs/03-APPLICATION-SECURITY.md`: security rules, verification and release gates

## Rules that must not be broken

- **Votes stay separate from payments** (plan, 5.4). Payment code must not mention votes. The vote rule may change, and voting can be switched off.
- A donation counts only after PayPal confirms it. Totals are calculated with `Donation::totalCents()`, never stored.
- Money is whole cents. Amounts, statuses, roles and `is_active` never come from form data.
- Every admin route uses the `staff` middleware. Super admin routes also use `can:super-admin`.
- A dancer's status changes only through `App\Actions\ReviewDancer`, and new dancers are added only through `RegisterDancer` (it gives out the number).
- Staff actions are written to the activity log with `ActivityLog::record()`, and new actions need words in `ActivityLog::sentence()`.
- Phone first: no sideways scroll at 320 px, text 16 px or larger, touch targets 48 px or larger.
- On screen, say "dancer", in simple words. Wrap text in `__()` so Spanish can be added later.
- Do not write "tax-deductible" or promise card payment. See plan, section 2.

## Commands

- PHP must be 8.3+. XAMPP's own PHP is too old, so use the Homebrew `php`.
- Homebrew's Node is broken on this computer: run `export PATH=/usr/local/bin:$PATH` first.
- `php artisan serve`, `npm run build`, `php artisan test`, `vendor/bin/pint`
- Tests use the separate `donation_test` database.
- `/design` shows every shared component (local only).
