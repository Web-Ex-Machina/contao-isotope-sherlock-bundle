# CHANGELOG
Main changes and versions about Isotope Sherlock bundle

## 2.0.0 - unreleased
Requires Contao 5.7, Isotope 3 and PHP 8.3. Use 1.x for older sites.

### Security
- Test mode no longer trusts responses sealed with Sherlock's public simulation keys: such orders are never marked as paid. Shops can enter their own test keys.
- A refused or cancelled payment no longer checks out the order. The transaction gets the failed status and the customer can pay again.
- Coming back on the success URL no longer validates the order: only a sealed Sherlock response does, after checking merchant ID, amount and currency.
- A response with a bad seal no longer loads the order.
- No more server-side call with TLS certificate checks disabled: the customer's browser posts the form to Sherlock directly.
- The return URL is signed, so it cannot be turned into an open redirect.

### Fixed
- The customer's e-mail is now sent to Sherlock (`customerContact.email`).
- The amount is sent as an integer in minor units, using the order currency (no more hard-coded EUR).
- `transactionReference` was always generated: the check used `in_array` instead of `array_key_exists`.

### Changed
- Ported to Isotope 3: `#[AsPayment]` payment type, Isotope transactions, processing/paid/failed statuses, Isotope's debug flag.
- The Sherlock mode (DEV/PROD) field is replaced by Isotope's debug flag. A migration ticks debug on payments that were in DEV mode.
- Success and error pages are dropped: Isotope 3's order page shows the result.
- Seal computation extracted to `Sherlock\Seal`, reusable by other Sips payment bundles.
- Logs go to the `isotope.payment.sherlock` Monolog channel.
- Twig template `@Contao/isotope/payment/sherlock.html.twig`.
- Unit tests for the seal, request and response.

## 1.0.1 - 2025-09-24
- Fix warnings

## 1.0.0 - 2025-04-29
* Bundle Creation
* Basic Sherlock features
