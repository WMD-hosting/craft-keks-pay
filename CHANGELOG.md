# Release Notes for KEKS Pay

## 1.1.1 - 2026-12-28 [CRITICAL]

> {warning} The bank callback now needs the **Callback token** setting (the Authorization token KEKS Pay issued). A store without one answers every callback with 403 and logs an error, so set it before updating.

- The bank callback refused nothing when no Authorization token was configured. It now fails closed: no token means every callback is refused. The settings can no longer be saved without a token.
- Two "paid" callbacks for one order arriving together could both record a success. Callbacks are serialised per order, and a "paid" callback for an order that already has a KEKS Pay success records nothing. A callback that cannot get the order's lock within 15 seconds gets a 503, so the bank retries it.
- `completePurchase()` reported success without looking at the order, so Commerce's complete-payment URL could record a payment KEKS Pay never confirmed, or count a confirmed one twice. It now records nothing: "processing" when the callback has already recorded the payment, a failure otherwise.
- The callback's success transaction is a child of the checkout's redirect transaction, as Commerce expects, instead of a separate one.

## 1.1.0 - 2026-10-15

- New **Payment page** setting. When set (e.g. `checkout/keks-pay?number={number}`), "Pay" sends the customer to that site page instead of straight into the app, so desktop customers get a QR code to scan. Empty keeps the old redirect into the app.
- `craft.keks.payment(order)` returns the QR code, the app link and the poll URL, for a payment page that renders its own markup.
- The payment poll looks orders up by number instead of id. Ids are sequential, and a paid order's poll answer leads to its confirmation page.
- The poll reports a failed payment (`failed: true` and the order's cancel URL) instead of waiting forever.
- The app's success and fail URLs are absolute. Commerce stores the order's return URL relative to the site, which the app could not open.

## 1.0.1 - 2026-10-15

- `getPaymentFormHtml()` returns nothing when no order is passed, instead of a Twig error. A checkout that renders every gateway's form before payment (`getPaymentFormHtml({})`) no longer fails with a 500.

## 1.0.0 - 2026-09-20

First public release, after two years installed on Croatian stores.

- QR code and app deep link on the checkout, GET redirect into the KEKS Pay app from the Commerce payment form.
- Bank callback at `keks-pay/keks/processing` and at Commerce's webhook URL: token check, amount matched to the order, idempotent for repeated callbacks.
- Checkout page polls the order every five seconds and moves on once it is paid.
- Refund from the order's Transactions tab with the 3DES request hash.
- Settings accept environment variables; Croatian translations for the control panel and the checkout strings.
