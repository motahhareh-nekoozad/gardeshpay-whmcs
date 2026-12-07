# GardeshPay WHMCS Gateway

Official WHMCS payment module for the [GardeshPay Merchant API](https://github.com/motahhareh-nekoozad/gardeshpay-node-sdk): **create → redirect → verify** with API key + HMAC-SHA256 (same signing rules as the Node SDK).

**Repository:** https://github.com/motahhareh-nekoozad/gardeshpay-whmcs

## Install

1. Copy `gardeshpay/` to `modules/gateways/gardeshpay/` in your WHMCS root.
2. Copy `gardeshpay/callback/gardeshpay.php` to `modules/gateways/callback/gardeshpay.php`.
3. **Setup → Payments → Payment Gateways → GardeshPay** — enable and set:
   - **API Key** — from the merchant portal
   - **HMAC Secret** — server-side only
   - **Base URL** — include `/v1`, e.g. `https://api.example.com/v1`

## Amount (Rials)

WHMCS invoice `amount` is passed to the API as **`amountRial`** (integer). Many WHMCS installs store amounts in major currency units; if your invoices are in Tomán or another unit, convert to **Iranian Rials** before they reach the gateway, or adjust your WHMCS currency/pricing so the invoice total is already in Rials.

## Flow

1. `gardeshpay_link()` — `POST /v1/payments` (signed), then redirect the buyer to `startPayUrl` / `checkoutUrl`.
2. Buyer returns to `modules/gateways/callback/gardeshpay.php`.
3. Callback — `POST /v1/payments/{id}/verify`; on **`SUCCEEDED`** only, calls `addInvoicePayment()`.

Embedded PHP client: `gardeshpay/lib/Hmac.php`, `gardeshpay/lib/Client.php` (no Composer required).

## License

MIT © 2026 GardeshPay / PayGate365