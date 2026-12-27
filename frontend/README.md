# Kandura customer frontend

This customer-facing application is built with React, Create React App, and CRACO.

## API configuration

The frontend expects the Laravel API root, including the version prefix:

```dotenv
REACT_APP_API_URL=https://your-api-domain.example/api/v1
REACT_APP_GOOGLE_CLIENT_ID=your-google-oauth-client-id
```

Copy `.env.example` to `.env` for local development. Do not commit `.env`, `.env.development`, or any other environment-specific file. Configure the same variables in the hosting provider's build environment. `REACT_APP_BACKEND_URL` is supported as a fallback for older deployments.

The API client is configured for Create React App / CRACO and reads `process.env.REACT_APP_API_URL`; it does not use Vite's `import.meta.env`.

The cart is stored per authenticated customer (`kandura_cart:<customer-id>`). The former shared `kandura_cart` entry is discarded rather than migrated, so private designs from one account cannot appear in another account's cart on a shared browser.

## Commands

```bash
npm ci --legacy-peer-deps
npm start
npm test -- --watchAll=false
npm run build
```

## Pricing and checkout contract

The Laravel API is authoritative for shipping cost, currency, and the base price of a customer-created design. The builder displays the values returned by `/general/checkout-config` and does not submit a client-calculated design price. The API response price includes active option adjustments once.

Stripe checkout is redirected using `payment_meta.redirect_url`. The cart is retained until Stripe returns to `/cart`; the frontend then requests the returned order from the authenticated API and clears the cart only when that order reports `payment_status: paid`. A cancelled or unverifiable payment does not clear the cart.
