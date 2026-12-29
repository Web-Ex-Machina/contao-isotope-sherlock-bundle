# Isotope Sherlock's Interface

Adds LCL's Sherlock's payment (Paypage POST) to Isotope eCommerce.

| Version | Contao | Isotope | PHP  |
|---------|--------|---------|------|
| 2.x     | 5.7    | 3.x     | 8.3+ |
| 1.x     | 4.13   | 2.x     | 7.4+ |

Version 1.x stays available for older sites, but it has security issues (see the [CHANGELOG](CHANGELOG.md)). Upgrade to 2.x.

## Install

```bash
composer require webexmachina/contao-isotope-sherlock-bundle
```

Or use the Contao Manager. Then run the database migrations (`vendor/bin/contao-console contao:migrate`).

Credentials are stored encrypted with [plenta/contao-encryption](https://github.com/Plenta/contao-encryption). Set its encryption key before you enter them.

## Configuration

Create an Isotope payment method of type **Sherlock's (LCL)**:

- **Checkout**: the processing, paid and failed transaction statuses.
- **Sherlock's settings (production)**: merchant ID, secret key and key version from LCL. Tick *Send the transaction reference* only if your contract includes the `transactionReference` option.
- **Sherlock's test settings**: your own test keys, used when Isotope's **debug** checkbox is ticked.
- **Debug**: test mode, payments go to Sherlock's simulation environment.

### Test mode

With debug ticked:

- If you fill in test keys, they are used, and the order flow is the same as in production.
- If you leave them empty, Sherlock's **public** simulation keys are used. Anyone knows them, so anyone could forge a "payment accepted" response. Orders are then never marked as paid: they stay in the processing status. Use this only to try the payment page.

Test cards: [en](https://sherlocks-documentation.secure.lcl.fr/en/sherlocks-paypage-post.html#Testing-CB-VISA-MASTERCARD-and-AMEX-transactions_) / [fr](https://sherlocks-documentation.secure.lcl.fr/fr/sherlocks-paypage-post.html#Tester-CB-VISA-MASTERCARD-AMEX_).

## How a payment works

1. On the order page, the customer's browser posts a sealed form to Sherlock's `paymentInit`.
2. Sherlock's posts the sealed response twice: to the customer's browser (`/_sherlock/return`, signed URL) and server to server (`/_sherlock/notify`).
3. Each response is checked: seal, merchant ID, amount and currency. The first valid one updates the order, the second changes nothing.
   - Accepted: transaction paid, order gets the paid status and payment date.
   - Refused or cancelled: transaction cancelled, order gets the failed status. Nothing is checked out; the customer can pay again from the order page.
4. Coming back on Isotope's success URL alone never marks an order as paid.

Logs go to the `isotope.payment.sherlock` Monolog channel.

## Reusable seal

`ContaoIsotopeSherlockBundle\Sherlock\Seal` has no Contao or Isotope dependency. It computes and checks the HMAC seal of any Sips 2.0 Paypage (Sherlock's, Mercanet, Sogenactif…):

```php
use ContaoIsotopeSherlockBundle\Sherlock\Seal;

$seal = Seal::compute($data, $secretKey);              // HMAC-SHA-256
$valid = Seal::verify($data, $seal, $secretKey, 'HMAC-SHA-512');
```

`PaypageRequest` and `PaypageResponse` build and read the POST fields.

## Notes on paymentInit

[Data dictionary](https://sherlocks-documentation.secure.lcl.fr/fr/dictionnaire-des-donnees/paypage/paymentwebinit.html)

- `InterfaceVersion` and `Seal` must be sent next to `Data`, not inside it, whatever the documentation says.
- `returnContext` carries the Isotope transaction ID; it is sent back in the response.
- `transactionReference` is always sent in test mode (the simulation shop requires it), and in production only if the option is ticked.

## Tests

```bash
composer install
composer test
```
