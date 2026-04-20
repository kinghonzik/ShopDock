# Session Note 2026-04-16

## Fixed in this session

- Checkout summary on `/pokladna` no longer treats shipping/payment prices from `store/settings` as minor units.
- Backend checkout pricing now respects the active currency factor instead of hardcoded `* 100`.
- Order payload after submit now returns correct totals for storefront success view:
  - subtotal `349 Kc`
  - shipping `80 Kc`
  - payment `20 Kc`
  - grand total `449 Kc`
- Storefront order status label is localized from `shopdock.orders.statuses.*`, so checkout success now shows `Ceka na platbu` instead of `Awaiting Payment`.
- Storefront checkout now locks the original cart row during order placement and rejects duplicate submit attempts for the same cart with `Tento kosik uz byl odeslany.` instead of silently switching to a new empty cart.
- Checkout success on `/pokladna` now survives refresh via `sessionStorage`, and the stored success state is cleared again when the user leaves through the success CTA links.
- Storefront `cart` and `checkout` payloads now expose explicit localized shipping/payment names alongside stable handles, so frontend does not have to infer labels from ambiguous string fields.
- Checkout success on `/pokladna` now renders the selected shipping and payment labels from the explicit payload fields when they are available.
- Product listing on `/eshop/products` now keeps the existing grid visible while filters/page changes refetch data, shows a light in-place updating overlay instead of collapsing to a loading card, and uses direct page-number pagination with ellipses.
- Product filters now update the query via replace instead of push, so rapid filtering feels lighter and does not spam browser history with every checkbox click.
- Product listing now exposes active filter chips above the grid, supports clearing individual filters quickly, and includes storefront sorting with `Doporucene`, `Nejnovejsi`, `Od nejlevnejsiho`, and `Od nejdrazsiho`.
- Storefront now has a guest wishlist backed by `localStorage`, including a reusable heart button on product cards and product detail, a header counter/link to `/oblibene`, and a dedicated favourites page with empty state and clear action.
- Wishlist buttons now use a small pulse animation on toggle, so the save/remove action feels more tactile without introducing a heavier notification system.

## Validation done

- Browser validation on `http://localhost:3000/pokladna` with a real cart item.
- Confirmed checkout sidebar before submit shows `349 + 80 + 20 = 449 Kc`.
- Confirmed POST `/api/checkout` response returns corrected totals and localized status label.
- Confirmed success screen renders corrected totals and cart header resets to `0`.
- Confirmed success screen survives a direct reload of `/pokladna`.
- Confirmed success CTA navigation clears the stored order summary and `/pokladna` returns to the empty-cart state afterward.
- Confirmed success screen on `http://localhost:3000/pokladna` renders the selected shipping/payment labels from the new explicit payload fields.
- Confirmed on `http://localhost:3000/eshop/products` that page-number pagination navigates directly to page `3` and updates the URL to `?page=3`.
- Confirmed on `http://localhost:3000/eshop/products` that applying the `BIOEARTH` brand filter keeps the existing product grid in place during refetch, shows the in-place update state, and resolves to `6` products at `?brands=bioearth`.
- Confirmed on `http://localhost:3000/eshop/products` that the active `BIOEARTH` filter renders as a removable chip above the grid.
- Confirmed on `http://localhost:3000/eshop/products` that selecting `Od nejlevnejsiho` updates the URL to `?sort=price_asc` and changes product ordering.
- Confirmed on `http://localhost:3000/eshop/products` that `Smazat vse` clears active filters while preserving the selected sort.
- Confirmed on `http://localhost:3000/eshop/products/barva-na-oboci-20ml` that clicking the detail wishlist button stores the product slug, updates the header counter to `1`, and switches the CTA to `V oblibenych`.
- Confirmed on `http://localhost:3000/eshop/products/barva-na-oboci-20ml` that the detail wishlist button applies the active class immediately after toggle while keeping the saved slug in `localStorage`.
- Confirmed on `http://localhost:3000/oblibene` that the saved product renders in the wishlist grid, the page shows `1 produkt`, and `Vymazat oblibene` clears the list back to the empty state with header counter `0`.
- Confirmed on `http://localhost:3000/eshop/products` that the product-card wishlist button reacts correctly to a real DOM click event and updates its active state, aria-label, local storage, and header counter.
- Backend test suite passes via `php artisan test`.
- Added backend feature coverage for:
  - server-side checkout pricing ignoring client-supplied amounts
  - rejecting payment methods not allowed for selected shipping
  - rejecting duplicate checkout submit for the same cart
  - returning selected shipping/payment names in cart payloads
  - returning explicit shipping/payment handles and names in checkout success payload
  - sorting storefront products by ascending price

## Files changed

- `frontend/app/pages/pokladna.vue`
- `frontend/app/pages/eshop/products/index.vue`
- `frontend/app/components/shop/ProductFilters.vue`
- `frontend/app/components/shop/ProductCard.vue`
- `frontend/app/components/shop/WishlistButton.vue`
- `frontend/app/composables/useStorefrontCart.ts`
- `frontend/app/composables/useStorefrontWishlist.ts`
- `frontend/app/types/storefront.ts`
- `frontend/app/components/SiteHeader.vue`
- `frontend/app/pages/oblibene.vue`
- `frontend/app/pages/eshop/products/[slug].vue`
- `backend/app/Lunar/Shipping/ShopDockShippingMethods.php`
- `backend/app/Http/Controllers/Api/ProductController.php`
- `backend/app/Support/Storefront/CartPayload.php`
- `backend/app/Support/Storefront/CheckoutProcessor.php`
- `backend/app/Support/Storefront/OrderPayload.php`
- `backend/app/Support/Storefront/StorefrontAmount.php`
- `backend/tests/Feature/ProductListingTest.php`
- `backend/tests/Unit/StorefrontAmountTest.php`
- `backend/tests/Unit/OrderPayloadTest.php`
- `backend/tests/Feature/StorefrontCheckoutTest.php`

## Good next targets

- Consider using the new explicit shipping/payment fields in additional storefront screens beyond checkout success if those labels are needed elsewhere.
- Consider whether the current `sessionStorage` persistence is sufficient, or whether storefront should later move to a dedicated thank-you / order detail route.
- Next storefront priorities after this session:
  - mobile filter drawer / better mobile catalogue controls
  - authenticated favourites sync / wishlist persistence across devices
  - customer registration/login in storefront as a later step after catalogue UX

## Tooling follow-up

- Added project-level Lunar MCP config in `.mcp.json` with `lunar_php -> https://docs.lunarphp.com/mcp`.
- Lunar MCP is active in the current environment and was available in this session.
