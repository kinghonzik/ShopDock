# ShopDock Architecture

## Current shape

ShopDock is split into two main parts:

- `backend/`
  Laravel 12 application with Lunar as commerce core and Filament as admin UI.
- `frontend/`
  Reserved for the Nuxt storefront. Not implemented yet in this repo.

Local development runs in Docker. Production target is still plain PHP hosting or a cheap VPS, not Docker-only hosting.

## Backend layers

### Laravel

Laravel owns:

- API routes
- auth/session logic for storefront customers
- mail sending
- custom ShopDock models
- project-specific admin pages/resources

### Lunar

Lunar provides:

- products
- variants
- prices
- customers
- orders
- currencies/languages/taxes
- base activity log integration

Lunar is used as the commerce engine, but storefront API endpoints are still custom and live in our app code.

### Filament

Filament provides the admin panel shell.

Custom ShopDock admin pieces live mostly in:

- `backend/app/Filament`
- `backend/app/Lunar`
- `backend/app/Providers/AppServiceProvider.php`

## Important directories

- `backend/app/Http/Controllers/Api`
  Storefront API endpoints.
- `backend/app/Http/Controllers/Storefront`
  Customer auth endpoints for storefront.
- `backend/app/Filament`
  ShopDock custom admin resources and pages.
- `backend/app/Lunar`
  Lunar extensions, activity renderers, widget overrides.
- `backend/app/Support/ShopDock`
  Project-specific services, catalogs and sync logic.
- `backend/app/Support/Legacy`
  Legacy import/staging logic from old LKKosmetika data.
- `backend/resources/views/mail`
  Mail templates.
- `backend/resources/views/shopdock`
  ShopDock-specific admin/activity views.

## Current admin navigation model

The admin is intentionally reorganized around business usage, not vendor defaults:

- `Katalog`
- `Obchod`
- `Obsah a komunikace`
- `Nastaveni`

Hidden vendor sections currently include things like:

- product types
- collection groups
- channels
- attribute groups
- product options
- product variants
- Lunar vendor tags

They still exist in Lunar, but are not part of the intended ShopDock workflow.

## Storefront data strategy

We keep three different layers conceptually separate:

- core product data
  product, variant, price, stock, description
- storefront filters
  controlled faceted filtering like product type, area of use, effect, skin type
- storefront badges
  visual labels like bestseller, new, sale

This separation is intentional. Filters and badges are not the same thing as generic Lunar attributes or vendor tags.

## Legacy migration strategy

Legacy LKKosmetika data was not imported directly into Lunar.

Instead:

1. raw dump goes into `legacy_lkkosmetika`
2. staging tables normalize it into `legacy_*`
3. importer maps that cleaned layer into Lunar

This keeps messy source data isolated and makes repeatable imports possible.
