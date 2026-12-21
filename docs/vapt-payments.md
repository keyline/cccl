# Payment security audit (source review)

Scope: local Laravel source only. No PayPal Sandbox or live transactions were performed. Findings below require staging verification.

## PAY-01 — PayPal merchant identity is not checked (High)

`app/Actions/ConfirmDonation.php` compares order ID, custom ID, capture amount and currency, but never verifies the payee or merchant account in the order/capture against the configured recipient. `app/Services/PayPal.php` also creates an order without an explicit payee. A PayPal response associated with an unintended merchant could be counted as a donation if the other fields match. Impact: false attribution of funds and votes. Safe verification: mock a PayPal order with matching ID/reference/amount/currency but an unexpected `purchase_units[0].payee.merchant_id`; confirm the action currently accepts it. Remedy: configure the expected PayPal merchant ID server-side, require it in the returned order/capture, and reject missing or mismatched payees. Add a regression test for the mismatch.

## PAY-02 — Reversal accounting can understate loss (High)

`app/Http/Controllers/PayPalWebhookController.php` `refund()` sets status `Reversed` while adding only the amount supplied by the reversal event to `refunded_cents`. A partial reversal therefore leaves a positive net amount, while subsequent refund/reversal events fail because only `Completed` and `PartiallyRefunded` are accepted. Safe verification: synthetic completed $100 donation, verified reversal of $20, then another reversal/refund of $80; the second event returns 503 and money/votes may remain overstated. Remedy: define reversal semantics from PayPal documentation and reconcile the capture's actual final state and remaining balance; permit valid subsequent adjustments with unique event/refund IDs. Test partial and repeated reversals.

## PAY-03 — Public donation reference is an access token for donor details (Medium)

`app/Http/Controllers/Public/DonationController.php` `thankYou()` loads any completed or pending donation by its route key and renders the view. Verify the view omits donor PII; otherwise anyone holding or discovering a reference can see it. Safe verification: request another synthetic donation's thank-you URL without authentication and inspect the response. Remedy: render only public-safe fields or require a separate short-lived, signed receipt token for private details.

## Positive controls observed

`ConfirmDonation` locks the donation row and validates order ID, reference, captured amount, currency, and capture status. Webhooks call PayPal signature verification before processing, and event IDs and refund IDs are deduplicated. Donation creation accepts only a server-validated integer amount; the browser cannot directly set status or votes. These observations are source review, not dynamic verification.

## Not tested

PayPal Sandbox behavior, webhook signature validity against real PayPal, concurrent capture/webhook races on MySQL, live merchant configuration, production secrets, and deployed infrastructure.
