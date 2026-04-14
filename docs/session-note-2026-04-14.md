# Session Note 2026-04-14

## Current state

- Storefront mode is left in `shop`.
- Product filters were updated so zero-count options stay visible and disabled instead of disappearing.
- Cart and checkout flow are implemented and were previously validated end-to-end.
- Admin order detail crash (`htmlspecialchars(): array given`) was fixed by flattening `order.meta.shopdock` to scalar values in backend checkout handling.
- Existing local test order metadata was normalized as well, so current local order detail should open.
- User now runs frontend dev manually, so next session does not need to spin up preview unless needed for verification.

## Open issue to continue with first

- `/pokladna` summary has wrong totals.
- Root cause found:
  - backend `store/settings` returns shipping/payment prices in whole CZK values, e.g. `80` and `20`
  - frontend [frontend/app/pages/pokladna.vue](/C:/Web/ShopDock/frontend/app/pages/pokladna.vue) still runs those values through `methodPrice()` which multiplies by `100`
  - then [frontend/app/utils/money.ts](/C:/Web/ShopDock/frontend/app/utils/money.ts) formats them as minor units, so shipping/payment become `8000` / `2000` instead of `80` / `20`

## Reproduction captured

- Example product subtotal from cart: `349`
- Shipping from settings: `80`
- Payment from settings: `20`
- UI currently computes `349 + 8000 + 2000 = 10349`, which is wrong

## Next step

- Fix pricing normalization in checkout summary on `/pokladna`
- Then verify:
  - summary sidebar total
  - shipping/payment line prices
  - checkout success totals after submit
