# Kandura customer frontend

This customer-facing application uses React, Vite, and Vitest.

## API configuration

The frontend expects the Laravel API root, including its version prefix:

VITE_API_URL=https://your-api-domain.example/api/v1
VITE_GOOGLE_CLIENT_ID=your-google-oauth-client-id

Copy .env.example to .env for local development. Do not commit .env or any environment-specific file. Configure the same variables in the hosting provider's build environment. VITE_BACKEND_URL is supported as a fallback for older deployment values.

The browser bundle reads only VITE_* variables through import.meta.env. These values are public and must never contain secrets.

The production build is written to build/ to match the Cloudflare Wrangler assets directory.

The cart is stored per authenticated customer (kandura_cart:<customer-id>). The former shared kandura_cart entry is discarded rather than migrated, so private designs from one account cannot appear in another account's cart on a shared browser.

## Commands

npm ci --legacy-peer-deps
npm start
npm test
npm run build

## Pricing and checkout contract

The Laravel API is authoritative for shipping cost, currency, and the base price of a customer-created design. The builder displays the values returned by `/general/checkout-config` and does not submit a client-calculated design price. The API response price includes active option adjustments once.

Stripe checkout is redirected using `payment_meta.redirect_url`. The cart is retained until Stripe returns to `/cart`; the frontend then requests the returned order from the authenticated API and clears the cart only when that order reports `payment_status: paid`. A cancelled or unverifiable payment does not clear the cart.
