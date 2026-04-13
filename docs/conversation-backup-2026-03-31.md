# ShopDock Conversation Backup

Date: 2026-03-31
Language: Czech

## Why this file exists

This is a working backup of the key decisions, reasoning, and implementation state discussed in chat, so the project direction does not get lost if the thread disappears.

It is not a verbatim transcript. It is a practical summary of what was decided and what was already built.

## Product direction

- The new project is separate from `lkkosmetika`.
- The old `lkkosmetika` codebase is treated as:
  - a proof of concept
  - a source of product insight
  - a possible future migration source
  - not the public foundation for the new project
- The new generic project name is `ShopDock`.
- The goal is not a huge universal e-commerce platform.
- The goal is a pragmatic self-hosted commerce/catalog foundation with:
  - cheap hosting in mind
  - simple deployment
  - room to grow into multilingual, multi-currency, and stock-aware use cases

## Strategic conclusions from the discussion

- `Nuxt` was preferred over `Next.js` because:
  - the project owner is already comfortable with Vue
  - React was seen as adding unnecessary mental overhead
  - the public presentation site already exists in Nuxt
- `Bagisto` was evaluated and rejected as the main foundation.
  - Reason: it is too much of a full platform with its own storefront world.
  - It would clash with keeping a custom Nuxt frontend.
- `Laravel + Filament + Lunar` was chosen as the best compromise.
  - `Laravel` for the backend foundation
  - `Filament` for admin
  - `Lunar` for e-commerce core
  - custom API and custom Nuxt storefront on top
- The project should stay simple in `v1`.
- Feeds, payment gateways, and local carrier integrations should be postponed until there is proof of value.

## Hosting and deployment direction

- Production target is ordinary PHP hosting or a cheap VPS.
- Docker is only for local development.
- Node should not be required on the production server.
- Nuxt should be used in a way that does not require a Node SSR runtime in production.
- MySQL was chosen as the default database for `v1`.
  - PostgreSQL was discussed and considered attractive because of `jsonb`.
  - However, MySQL was chosen for broader compatibility and lower integration risk.

## Scope philosophy

- Design for future support of:
  - multiple languages
  - multiple currencies
  - stock
- But keep the default setup simple:
  - one language
  - one currency
  - one store/channel
  - one basic stock mode

## Notes from the old `lkkosmetika` project discussion

- The old project is a real-world small catalog/shop implementation.
- It contains pragmatic compromises:
  - mixed SQL and JSON data model
  - fetching all products then selecting one
  - rough admin configuration page
  - simple stock text instead of a full stock system
- These compromises were considered acceptable in the original budget/context.
- The main value of the old project is product knowledge, not the code architecture itself.

## Local project path

- New project root: `C:\Web\ShopDock`

## Local stack that was created

- Dockerized local environment
- PHP 8.3 + Apache container
- MySQL 8.4 container
- Laravel 12 backend
- Lunar installed
- Lunar admin enabled

## Important local files already created or changed

- `C:\Web\ShopDock\docker-compose.yml`
- `C:\Web\ShopDock\.gitignore`
- `C:\Web\ShopDock\docker\php\Dockerfile`
- `C:\Web\ShopDock\docker\php\vhost.conf`
- `C:\Web\ShopDock\docker\php\php.ini`
- `C:\Web\ShopDock\docker\php\entrypoint.sh`
- `C:\Web\ShopDock\backend\app\Providers\AppServiceProvider.php`
- `C:\Web\ShopDock\backend\bootstrap\app.php`
- `C:\Web\ShopDock\backend\routes\api.php`
- `C:\Web\ShopDock\backend\app\Http\Controllers\Api\ProductController.php`
- `C:\Web\ShopDock\backend\app\Http\Resources\Storefront\ProductListResource.php`
- `C:\Web\ShopDock\backend\app\Http\Resources\Storefront\ProductDetailResource.php`
- `C:\Web\ShopDock\backend\app\Support\Storefront\ProductPayload.php`
- `C:\Web\ShopDock\backend\database\seeders\DatabaseSeeder.php`
- `C:\Web\ShopDock\backend\database\seeders\ShopDockDemoSeeder.php`

## Laravel and Lunar state

- Laravel 12 was used because Lunar 1.3 supports Laravel 11/12, not 13.
- Lunar was installed successfully.
- Lunar panel had to be registered manually in:
  - `AppServiceProvider`
- Default Lunar admin is available locally.
- Lunar core lives in Composer packages:
  - `vendor/lunarphp/core`
  - `vendor/lunarphp/lunar`

## First custom backend work already implemented

Public API endpoints were added:

- `GET /api/products`
- `GET /api/products/{slug}`

These endpoints currently expose a simple storefront-oriented payload:

- product id
- name
- slug
- status
- brand
- description
- thumbnail URL
- variant count
- primary variant
- variant pricing
- stock status

## Demo catalog data

A small demo seed was added to make the API and admin immediately testable.

Sample seeded products:

- Botanical Repair Serum
- Stone Clay Mask
- Night Barrier Cream

## Slug note

The term `slug` was clarified in the chat.

Equivalent mental model:

- `slug` in this project is basically what Joomla called `alias`
- example:
  - `Botanical Repair Serum` -> `botanical-repair-serum`

## Performance problem discovered

The Lunar admin initially felt extremely slow.

Measured local response times before optimization:

- `/` about 9.25s
- `/lunar/login` about 7.41s
- `/api/products` about 9.97s

Important conclusion:

- The slowness was not caused primarily by Lunar.
- The main cause was Docker on Windows reading Laravel and Composer files through the bind mount from `C:\`.

## Performance fix that was applied

The local Docker setup was optimized by moving the most expensive Laravel directories out of the Windows bind mount into Docker volumes:

- `backend/vendor`
- `backend/storage`
- `backend/bootstrap/cache`

Also changed local drivers:

- `SESSION_DRIVER=file`
- `CACHE_STORE=file`

## Performance after optimization

Warm request timings after the fix:

- `/` about 0.22s
- `/lunar/login` about 0.26s
- `/api/products` about 0.27s

Main conclusion:

- The local dev environment is now fast enough to use comfortably.
- Keeping `vendor` in a Docker volume is the right default on Windows.

## Current decision on vendor

Latest conclusion in chat:

- keep `vendor` in a Docker volume
- do not move it back to the host filesystem
- reason: that was the main performance killer

## Current local environment status

- ShopDock app runs at `http://localhost:8080`
- MySQL runs on `127.0.0.1:3307`
- public API is responding
- Lunar admin login page is responding
- demo data exists

## ShopDock branding and Czech defaults applied

The admin was rebranded away from the default Lunar identity.

Files added or changed:

- `C:\Web\ShopDock\backend\app\Providers\AppServiceProvider.php`
- `C:\Web\ShopDock\backend\app\Console\Commands\SyncShopDockDefaultsCommand.php`
- `C:\Web\ShopDock\backend\app\Support\ShopDock\SyncDefaults.php`
- `C:\Web\ShopDock\backend\public\vendor\shopdock\shopdock-logo.svg`
- `C:\Web\ShopDock\backend\public\vendor\shopdock\shopdock-logo-dark.svg`
- `C:\Web\ShopDock\backend\public\vendor\shopdock\shopdock-icon.svg`
- `C:\Web\ShopDock\backend\lang\vendor\lunarpanel\cs\*.php`
- `C:\Web\ShopDock\backend\.env`
- `C:\Web\ShopDock\backend\.env.example`

What was done:

- Lunar brand name changed to `ShopDock`
- temporary local SVG logo and icon added
- admin primary color switched away from the default Lunar sky palette
- main navigation groups renamed to Czech labels
- app locale switched to `cs`
- faker locale switched to `cs_CZ`
- Lunar package got a first pass of Czech translation overrides for the most visible admin areas
- an idempotent command was added to synchronize project defaults:
  - `php artisan shopdock:sync-defaults`

What the sync command currently enforces:

- default language: `cs / Čeština`
- default currency: `CZK / Česká koruna`
- default channel URL aligned to `APP_URL`
- default tax display switched to `tax_inclusive`
- existing demo product prices copied from the previous default currency to CZK if missing

Verified results after running the command:

- languages:
  - `en / English` remains present, but no longer default
  - `cs / Čeština` is now default
- currencies:
  - `USD` remains present, but no longer default
  - `CZK` is now enabled and default
- copied demo price rows to CZK: `3`
- login page now renders:
  - `ShopDock` branding
  - Czech locale in HTML (`lang="cs"`)
  - Czech login strings
- storefront API now returns:
  - `store.currency = CZK`
  - `store.language = cs`
  - formatted product prices like `2 790 Kč`

Important note:

- Czech admin localization is now partially customized, not fully translated end-to-end.
- The most visible Lunar admin text is localized.
- Some deeper Filament/Lunar areas may still fall back to English until more translation files are added.

## Local database defaults

- database: `shopdock`
- user: `shopdock`
- password: `shopdock`
- root password: `root`

## Legacy migration direction

- The old `lkkosmetika` SQL dump was brought into the new project as a migration source.
- Dump location in this workspace:
  - `C:\Web\ShopDock\scipts\lkkosmetika.sql`
- Important decision:
  - do not import legacy JSON blobs directly into Lunar
  - first build a normalized staging layer
  - only then map staging data into final Lunar models

## Legacy databases now present locally

There are now two useful MySQL databases:

- `legacy_lkkosmetika`
  - raw imported dump from the old project
  - unchanged legacy structure
- `shopdock`
  - current application database
  - contains Lunar tables and the normalized `legacy_*` staging tables

## Legacy staging layer that was implemented

A dedicated staging importer was added to turn the legacy JSON/SQL hybrid into a more understandable relational shape.

Main files added/changed:

- `C:\Web\ShopDock\backend\app\Console\Commands\StageLegacyLkkosmetikaCommand.php`
- `C:\Web\ShopDock\backend\app\Support\Legacy\LkkosmetikaStager.php`
- `C:\Web\ShopDock\backend\database\migrations\2026_03_31_210000_create_legacy_staging_tables.php`
- `C:\Web\ShopDock\backend\config\database.php`
- `C:\Web\ShopDock\backend\.env`
- `C:\Web\ShopDock\backend\.env.example`

Artisan command:

- `php artisan legacy:stage-lkkosmetika`

Behavior:

- reads `config`, `docs`, and `product` from the old DB
- deduplicates products by slug
- preserves the raw dump separately
- creates a normalized staging snapshot into `legacy_*` tables

## Legacy staging tables

Implemented staging tables:

- `legacy_brands`
- `legacy_categories`
- `legacy_usages`
- `legacy_documents`
- `legacy_settings`
- `legacy_shipping_options`
- `legacy_payment_options`
- `legacy_products`
- `legacy_product_variants`
- `legacy_product_media`
- `legacy_product_specifications`
- `legacy_product_categories`
- `legacy_product_usages`

Important note:

- `source_payload` columns intentionally still exist in staging
- they are not the target state
- they act as an airbag / audit trail while mapping
- after final migration to Lunar, these staging payload blobs can be deleted together with the staging layer

## Legacy tables intentionally not migrated into staging

These were intentionally skipped for now:

- `errors`
- `order`
- `product_views`

Reason:

- they are not needed for the first catalog migration
- `errors` is legacy diagnostic trash
- `order` belongs to the old ordering flow and should not be mixed into the new foundation yet
- `product_views` is not needed to reconstruct the catalog

## Legacy data findings from the old dump

The old dump turned out to be understandable and migratable.

The biggest finding:

- legacy `product` table has `528` rows
- but only `45` unique product slugs
- that means `483` duplicate rows

Duplicate distribution:

- `1` product appears `1x`
- `1` product appears `11x`
- `43` products appear `12x`

Interpretation from the discussion:

- this looks much more like a broken save/import flow than a hack
- most likely repeated `INSERT` behavior instead of correct update behavior

## Verified staging results

After running `php artisan legacy:stage-lkkosmetika`, the staging snapshot contained:

- brands: `5`
- categories: `6`
- usages: `3`
- documents: `2`
- settings: `9`
- shipping options: `2`
- payment options: `2`
- source product rows: `528`
- unique staged products: `45`
- duplicate source rows skipped: `483`
- variants: `14`
- media items: `57`
- specifications: `36`

These counts were verified both through Artisan output and direct MySQL queries.

## Database browsing

The easiest browser-based DB view was requested.

Result:

- `phpMyAdmin` was added to Docker
- URL: `http://localhost:8081`
- login:
  - user: `shopdock`
  - password: `shopdock`

This gives access to both:

- `legacy_lkkosmetika`
- `shopdock`

Practical use:

- inspect `legacy_lkkosmetika` to see the original raw dump
- inspect `shopdock.legacy_*` to see the normalized staging snapshot

## Things intentionally not done yet

- no Nuxt storefront integration yet
- no categories/collections shaping for the storefront yet
- no checkout flow yet
- no cart endpoints yet
- no feed integrations
- no payment gateway integrations
- no shipping provider integrations
- no Czech localization cleanup yet
- no final data model review for future multilingual/multi-currency scenarios

## Verified legacy -> Lunar import

The first real catalog migration into Lunar was completed and verified.

Implementation files:

- `backend/app/Console/Commands/ImportLegacyLkkosmetikaToLunarCommand.php`
- `backend/app/Support/Legacy/LkkosmetikaCatalogImporter.php`

Command used:

- `php artisan legacy:import-lunar --fresh`

Verified result:

- brands imported: `5`
- collections imported: `6`
- products imported: `45`
- variants imported: `55`
- tagged products: `1`
- media imported: `57`
- missing media: `0`

Verified direct table counts in `shopdock`:

- `lunar_products`: `45`
- `lunar_product_variants`: `55`
- `lunar_brands`: `5`
- `lunar_collections`: `6`
- `lunar_prices`: `55`
- `media`: `57`

Verified API result:

- `http://localhost:8080/api/products` now returns the migrated catalog
- pagination reports `45` products total
- prices are in `CZK`
- store locale is `cs`
- detail payload now includes `short_description`, `specifications`, `collections`, `tags` and `gallery`
- imported variant stock is now a fixed default `10`

Current import mapping:

- `legacy_brands` -> Lunar brands
- `legacy_categories` -> Lunar collections
- `legacy_products` -> Lunar products
- `legacy_product_variants` -> Lunar variants
- `legacy_product_usages` -> tags
- `legacy_product_media` -> Lunar media library on products
- product URLs are recreated from legacy slugs
- short description and specifications are preserved in product attribute data

Media source used:

- legacy product images are copied into `ShopDock/legacy-product-images`
- importer reads them from `LEGACY_PRODUCT_IMAGE_ROOT=/var/www/html/legacy-product-images`

Current limitations of the current import pass:

- no order migration
- stock is still only a simple fixed fallback, not a real inventory workflow
- usage/tag mapping is intentionally minimal
- variant-specific image mapping is not implemented yet; gallery is product-level

## Media serving fix

After the first media import, original files were present but admin thumbnails initially failed.

Root causes:

- `public/storage` link was missing
- Spatie Media Library conversions were still queued by default
- there is no queue worker running in the local Docker setup

Fix applied:

- `docker/php/entrypoint.sh` now creates `public/storage` automatically through `php artisan storage:link`
- `.env` and `.env.example` now include `QUEUE_CONVERSIONS_BY_DEFAULT=false`
- existing conversions were regenerated with:
  - `php artisan media-library:regenerate`

Verified result:

- original media URLs under `/storage/...` return `200`
- conversion URLs under `/storage/.../conversions/...` return `200`
- Lunar admin thumbnails now have real generated files available

## Suggested next steps

Most likely next good steps:

1. Review imported products in Lunar admin against real legacy content.
2. Decide whether categories/collections should stay exactly as imported or be reshaped for storefront UX.
3. Start the Nuxt storefront against the new API.
4. Only later move into cart and checkout.
5. Keep feed/payment/shipping integrations out until the base proves itself.

## Admin navigation change

The old legacy config "categories" behave more like product lines inside brands, not classic storefront categories.

Implemented admin cleanup:

- added a custom Lunar/Filament page `Produktove rady`
- sidebar no longer shows `Collection groups`
- sidebar now shows product lines directly under `Katalog`
- the new list shows:
  - line name
  - related brand
  - description excerpt
  - product count
- rows link into the original Lunar collection edit pages, so Lunar internals stay intact

Technical files:

- `backend/app/Filament/Pages/ProductLinesPage.php`
- `backend/resources/views/filament/pages/product-lines-page.blade.php`
- `backend/app/Providers/AppServiceProvider.php`

Verified navigation shape through Filament:

- `Nastenka`
- `Katalog`
  - `Produkty`
  - `Produktove rady`
  - `Typy Produktu`
  - `Znacky`
- `Prodej`
  - `Objednavky`
  - `Zakaznici`
  - `Discounts`
- `Nastaveni`
  - remaining Lunar settings/resources

## Admin localization

Lunar does not ship a native `cs` translation upstream, so Czech admin text has to be provided in the app under:

- `backend/lang/vendor/lunarpanel/cs`

Status after the latest pass:

- all Lunar `en` translation files now have a corresponding `cs` file in the app
- missing modules like `discount`, `activity`, `attribute`, `productoption`, `productvariant`, `components`, `relationmanagers`, `tax*` and others were added
- these files use `array_replace_recursive(require base_path(...en file...))`, so untranslated leftovers still fall back to upstream English safely

Admin language switcher:

- custom route: `GET /lunar/admin-locale/{locale}`
- controller: `backend/app/Http/Controllers/SwitchAdminLocaleController.php`
- middleware: `backend/app/Http/Middleware/SetAdminLocale.php`
- middleware is attached to the Lunar panel and stored as persistent for Livewire too
- selected locale is stored in session under `admin_locale`
- user menu now contains:
  - `Cesky`
  - `English`

Verified:

- route exists
- tests pass
- Filament panel registers the two locale items in user menu

Known remaining translation caveat:

- third-party plugin strings like `2FA Settings` may still stay in English until translated separately

## Key mindset from the discussion

- Do not overbuild too early.
- Do not write painful integrations before the project proves itself.
- Use AI to accelerate the boring base, not to force a bad architecture.
- Keep the solution pragmatic, understandable, and cheap to run.

## 2026-04-01 admin polish and localization

Additional admin polish was implemented after the original backup date.

### Navigation and locale switcher fixes

- the admin language switcher remains in the user menu
- the English admin menu disappearing bug was fixed
- root cause:
  - hardcoded Czech navigation groups conflicted with translated group labels after switching locale
- fix:
  - navigation group labels are now built from translation keys at runtime

### 2FA menu label

- `2FA Settings` was not translated by language files alone
- root cause:
  - Lunar hardcodes the plugin label as a literal string inside its panel manager
- fix:
  - the plugin menu label is overridden from app code in:
    - `backend/app/Providers/AppServiceProvider.php`
  - translation keys added in:
    - `backend/lang/cs/shopdock.php`
    - `backend/lang/en/shopdock.php`

### Order status localization

- order status labels such as:
  - `Awaiting Payment`
  - `Payment Offline`
  - `Payment Received`
  - `Dispatched`
  are now localized dynamically through middleware
- implementation:
  - `backend/app/Http/Middleware/SetAdminLocale.php`
- behavior:
  - session locale is applied
  - `lunar.orders.statuses.*.label` config values are rewritten per request

### Dashboard localization fixes

Two remaining dashboard issues were fixed:

- English fallback text such as:
  - `No change compared to last period`
- English month names in dashboard charts

Root causes:

- the Czech `widgets.php` file was incomplete
- several Lunar dashboard widgets format months with plain `format('F Y')`, which ignores locale

Fixes applied:

- completed Czech widget translations in:
  - `backend/lang/vendor/lunarpanel/cs/widgets.php`
- added custom localized dashboard widgets:
  - `backend/app/Lunar/Filament/Widgets/Dashboard/Orders/LocalizedOrderTotalsChart.php`
  - `backend/app/Lunar/Filament/Widgets/Dashboard/Orders/LocalizedOrdersSalesChart.php`
  - `backend/app/Lunar/Filament/Widgets/Dashboard/Orders/LocalizedAverageOrderValueChart.php`
  - `backend/app/Lunar/Filament/Widgets/Dashboard/Orders/LocalizedNewVsReturningCustomersChart.php`
  - shared month formatter:
    - `backend/app/Lunar/Filament/Widgets/Dashboard/Orders/Concerns/FormatsLocalizedMonthLabels.php`
- registered through:
  - `backend/app/Lunar/Extensions/DashboardExtension.php`
  - `backend/app/Providers/AppServiceProvider.php`

Verified:

- Lunar dashboard now resolves the custom localized chart widgets
- Czech status comparison text resolves correctly
- generated chart labels now use Czech month names such as:
  - `březen`
  - `květen`
  - `červen`

### Widget registration bug

After introducing the custom localized dashboard widgets, the admin briefly failed with:

- `Livewire\Exceptions\ComponentNotFoundException`

Root cause:

- the custom widgets were used by the dashboard page hook but were not registered on the Filament panel as widgets/livewire components

Fix:

- custom dashboard widgets were added to panel widget registration in:
  - `backend/app/Providers/AppServiceProvider.php`

### Product types simplification

Discussion conclusion:

- `Product Types` are only a technical Lunar concept for this project right now
- current DB state:
  - one product type only
  - name: `Stock`
  - all `45` imported products use it
- therefore it should not be visible as an important concept in the admin for now

Implemented result:

- `Typy produktu` were removed from left navigation
- the create product modal no longer asks for product type
- product type is assigned automatically from the first available Lunar product type

Technical files:

- `backend/app/Providers/AppServiceProvider.php`
- `backend/app/Lunar/Extensions/ProductResourceExtension.php`
- `backend/app/Lunar/Extensions/ProductTypeResourceExtension.php`
- `backend/app/Lunar/Filament/Resources/ProductResource/Pages/ListProducts.php`

Verified:

- left navigation now shows under `Katalog` only:
  - `Produkty`
  - `Produktove rady`
  - `Znacky`
- custom product list page is now used for `ProductResource::index`
- create modal fields are now:
  - `name`
  - `sku`
  - `base_price`

### Product table tweak

The product table was adjusted to feel more useful for store management:

- `product type` column is hidden
- new visible column added:
  - `Variant` / `Variants`

Technical notes:

- implemented via `ProductResourceExtension`
- `variants_count` is added as a counted column
- `productType.name` is still present internally on the table object but hidden

Verified:

- table includes a visible `variants_count` column
- `productType.name` resolves as hidden

### Current known state at end of day

- admin localization is much better than before
- language switcher exists and works
- English menu no longer disappears
- 2FA label is translated
- dashboard comparison text and month names are localized
- product types are hidden from normal admin workflow
- product table now exposes variant count

Timestamp of this update:

- `2026-04-01 00:31:34 +02:00`

## 2026-04-01 Follow-up

### Admin path switch

The Lunar admin panel path was switched from:

- `/lunar`

to:

- `/admin`

Current URLs:

- app root: `http://localhost:8080`
- admin: `http://localhost:8080/admin`
- admin login: `http://localhost:8080/admin/login`
- phpMyAdmin: `http://localhost:8081`

Compatibility redirects:

- `/lunar` -> `/admin`
- `/lunar/login` -> `/admin/login`
- `/lunar/admin-locale/{locale}` -> `/admin/admin-locale/{locale}`

Main file:

- `backend/app/Providers/AppServiceProvider.php`
- `backend/routes/web.php`

### Filter/facet foundation

A new clean filter system was added for storefront filtering.

Database tables:

- `shopdock_filter_groups`
- `shopdock_filter_values`
- `shopdock_filter_value_product`

Models:

- `backend/app/Models/FilterGroup.php`
- `backend/app/Models/FilterValue.php`

Current design:

- filter groups define storefront facets like:
  - product type
  - usage area
  - effects
  - skin type
- values belong to a group
- products are assigned values through a pivot table

### Legacy usage bootstrap

Legacy `usages` were mapped into the new filter system as the first real filter group:

- group handle: `pouziti`
- selection mode: `multiple`

Imported values from legacy:

- `Péče o vlasy`
- `Péče o pleť`
- `Péče o obličej`

This currently produced:

- `1` filter group
- `3` filter values
- `1` product assignment from legacy data

Technical file:

- `backend/app/Support/Legacy/LkkosmetikaCatalogImporter.php`

Import command output now also reports:

- filter groups count
- filter values count

### Admin filter management

A new admin section was added:

- `Filtry`

It is a single admin resource for filter groups, with filter values managed inside the edit page.

Resource files:

- `backend/app/Filament/Resources/FilterGroupResource.php`
- `backend/app/Filament/Resources/FilterGroupResource/Pages/ListFilterGroups.php`
- `backend/app/Filament/Resources/FilterGroupResource/Pages/CreateFilterGroup.php`
- `backend/app/Filament/Resources/FilterGroupResource/Pages/EditFilterGroup.php`
- `backend/app/Filament/Resources/FilterGroupResource/RelationManagers/ValuesRelationManager.php`

Current admin capabilities:

- create/edit filter groups
- set handle
- set CZ/EN names
- choose selection mode:
  - single
  - multiple
- toggle storefront visibility
- manage values inside the group
- see counts for values and linked products

### Product admin integration

Products can now be assigned storefront filter values directly on the product edit page.

Implementation:

- a new section was appended to the product edit form:
  - `Filtry pro storefront`

Technical file:

- `backend/app/Lunar/Extensions/EditProductPageExtension.php`

Behavior:

- groups with values appear on the product form
- single-value groups use a select input
- multi-value groups use checkbox lists
- selections are saved into `shopdock_filter_value_product`

### Storefront API expansion

`/api/products` now supports:

- pagination via `per_page`
- brand filtering
- collection filtering
- dynamic filter groups via query:
  - `filters[pouziti][]=pece-o-vlasy`

Response now includes:

- richer brand object
- collections with brand context
- product filters grouped by filter group
- storefront facets:
  - brands
  - collections
  - filters
- selected filter state echo

Main files:

- `backend/app/Http/Controllers/Api/ProductController.php`
- `backend/app/Support/Storefront/ProductPayload.php`

Verified example:

- `GET /api/products?filters[pouziti][]=pece-o-vlasy`

returned:

- `1` matching product
- populated `filters`
- correct `selected.filters`
- correct `facets`

### Documents and public settings endpoints

New public endpoints:

- `GET /api/documents`
- `GET /api/documents/{key}`
- `GET /api/store/settings`

They currently read from normalized legacy staging tables, which is fine as a temporary content source.

Returned data includes:

- documents:
  - `conditions`
  - `gdpr`
- socials:
  - Facebook
  - Instagram
- business/public settings:
  - bank account
  - VAT rate
  - price unit
- contact:
  - mail from
  - notification emails
- shipping options
- payment options

Files:

- `backend/app/Http/Controllers/Api/StorefrontDocumentController.php`
- `backend/app/Http/Controllers/Api/StorefrontSettingsController.php`

### Verification done

Successful commands:

- `php artisan optimize:clear`
- `php artisan migrate --force`
- `php artisan legacy:import-lunar --fresh`
- `php artisan test`
- `php artisan route:list --path=admin`

Verified behavior:

- `/admin/login` returns `200`
- `/lunar` returns redirect `302`
- `/api/store/settings` returns JSON `200`
- `/api/documents/conditions` returns JSON `200`

Timestamp of this update:

- `2026-04-01`

### Product filter matcher

A first heuristic matcher for storefront filters was added.

Purpose:

- assign default filter values to products from:
  - product name
  - short description
  - description
  - specifications

Technical files:

- `backend/app/Support/ShopDock/ProductFilterMatcher.php`
- `backend/app/Console/Commands/MatchProductFiltersCommand.php`

Current behavior:

- conservative for:
  - product type
  - usage area
  - skin type
- broader for:
  - effect
- merge-only:
  - it adds inferred values
  - it does not wipe existing assigned filter values

Command:

- preview:
  - `php artisan shopdock:match-product-filters --dry-run`
- apply:
  - `php artisan shopdock:match-product-filters`

Current default catalog was also expanded:

- `typ-produktu` now includes:
  - `gel`

Current default filter groups:

- `typ-produktu`
- `oblast-pouziti`
- `ucinek`
- `typ-pleti`

Current default filter values count:

- `33`

Current first matcher run:

- processed products: `45`
- matched products: `45`
- new assignments applied: `182`

Notes:

- this is only first-pass heuristic tagging
- manual review in admin is still expected
- some products may still get debatable matches and should be cleaned up after review

## 2026-04-01 Late Evening

Admin legal documents page added:

- admin path:
  - `http://localhost:8080/admin/pravni-texty`
- purpose:
  - edit `Obchodni podminky`
  - edit `GDPR`
- persistence:
  - saves directly to `legacy_documents`
  - storefront API already reads from the same table through:
    - `backend/app/Http/Controllers/Api/StorefrontDocumentController.php`

Technical files:

- `backend/app/Filament/Pages/LegalDocumentsPage.php`
- `backend/resources/views/filament/pages/legal-documents-page.blade.php`
- `backend/app/Providers/AppServiceProvider.php`
- `backend/lang/cs/shopdock.php`
- `backend/lang/en/shopdock.php`

Verification:

- `php artisan optimize:clear`
- `php artisan route:list --path=admin`
- `php artisan test`

Customer registration status:

- Lunar already has customer models and admin resources
- admin currently has customer management under `/admin/customers`
- public storefront customer registration/login is not implemented yet
- if needed later, it should be added as custom API + Nuxt flow, not assumed from admin support

Legal text encoding fix:

- local staged legal texts from old dump had broken Czech characters
- corrected source was fetched from live legacy endpoint:
  - `https://lkkosmetika.cz/backend-lkkoksmetika/getDocs.php`
- local `legacy_documents` content was overwritten from that endpoint
- practical effect:
  - `Obchodni podminky` and `GDPR` content in `/admin/pravni-texty` should now render with correct Czech diacritics after reload
- note:
  - some business wording in the live GDPR text still looks semantically odd (for example company/name fields), but encoding is fixed

Checkout methods backend:

- final ShopDock checkout tables added:
  - `shopdock_shipping_methods`
  - `shopdock_payment_methods`
  - `shopdock_payment_method_shipping_method`
- admin resources added:
  - `/admin/shipping-methods`
  - `/admin/payment-methods`
- sync command added:
  - `php artisan shopdock:sync-checkout-defaults`
- seeded defaults currently come from legacy methods plus one new payment method:
  - plus one new shipping method
  - shipping:
    - `Doručení na adresu českou poštou`
    - `Doručení službou PPL`
    - `Zásilkovna`
  - payments:
    - `Dobírka`
    - `Bankovní převod`
    - `QR platba`
- storefront settings API now prefers the final ShopDock tables and returns:
  - `shipping_methods`
  - `payment_methods`
  - with allowed shipping/payment combinations
- storefront API now returns only active shipping/payment methods, so disabling them in admin hides them from the frontend payload

Order mailers:

- added Laravel mailers for order statuses:
  - `OrderAwaitingPaymentMail`
  - `OrderOfflinePaymentInstructionsMail`
  - `OrderPaymentReceivedMail`
  - `OrderDispatchedMail`
- wired them into `config/lunar/orders.php` under status `mailers`
- templates are code-based Blade views, not editable through a visual admin editor
- local mail delivery now uses Mailpit:
  - SMTP: `mailpit:1025`
  - web UI: `http://localhost:8025`
- local queue switched to `sync`, so status-update mails are sent immediately without running a worker

Storefront auth API:

- added session-based storefront auth under `/api/auth/*` on web middleware:
  - `GET /api/auth/csrf`
  - `POST /api/auth/register`
  - `POST /api/auth/login`
  - `POST /api/auth/logout`
  - `GET /api/auth/me`
- auth responses now include `meta.csrf_token` so frontend can keep using the current session token after login/register/logout
- registration creates:
  - Laravel `users` row
  - Lunar `customers` row
  - link in `lunar_customer_user`
  - assignment to customer group `registered`
- customer groups synced to:
  - default: `guest`
  - extra: `registered`
- `User` model now uses Lunar user trait so `latestCustomer()` and cart/order linking work

Email templates + password reset:

- added admin resource for editable email templates:
  - `/admin/mail-templates`
- template data now lives in `shopdock_mail_templates`
- templates now have editable long-form `body` content in addition to:
  - subject
  - heading
  - intro
  - footer
  - action label
- order emails still keep the structured order recap and line items in the fixed Blade layout
  - the new `body` text renders above that recap
- seeded default templates:
  - `order-awaiting-payment`
  - `order-payment-offline`
  - `order-payment-received`
  - `order-dispatched`
  - `auth-password-reset`
- sync command:
  - `php artisan shopdock:sync-mail-templates`
- order status mails no longer depend only on hardcoded translation keys
  - they resolve subject/heading/intro/footer from DB templates with fallback to catalog defaults
- mail shell is still code-based Blade markup
  - admin edits content parts, not full raw HTML
- added storefront password reset API:
  - `POST /api/auth/forgot-password`
  - `POST /api/auth/reset-password`
- password reset email now uses the same template system and points to:
  - `SHOPDOCK_STOREFRONT_URL + SHOPDOCK_PASSWORD_RESET_PATH`
- current local default reset URL target:
  - `http://localhost:3000/account/reset-password`
- verified end to end locally:
  - forgot-password created token in `password_reset_tokens`
  - reset email arrived in Mailpit at `http://localhost:8025`
  - reset link contained token + email
  - `POST /api/auth/reset-password` changed the password successfully
  - login with the new password worked

Badges:

- added storefront badge layer separate from filters
- admin resource added:
  - `/admin/badges`
- product edit page now has badge selection section:
  - `Badges pro storefront`
- badge data lives in:
  - `shopdock_badges`
  - `shopdock_badge_product`
- synced default badge values:
  - `novinka`
  - `doporucujeme`
  - `bestseller`
  - `akce`
  - `vyprodava-se`
  - `jen-online`
  - `darkovy-tip`
- sync command:
  - `php artisan shopdock:sync-badge-defaults`
- storefront payload was extended with `badges` on product summary/detail
- badges are intended for visual labels on cards/details, not as a replacement for filters

Tags vs badges cleanup:

- Lunar generic `Tags` were identified as a separate vendor feature, not the same thing as ShopDock badges
- current decision:
  - keep `badges` as the only curated storefront label system
  - stop surfacing Lunar `tags` in normal ShopDock workflow
- implemented:
  - hid `tags` field on product form
  - removed `tags` from storefront product payload
  - hid `TagResource` from custom admin navigation
- note:
  - vendor route for `/admin/tags` still physically exists in Lunar, but it is no longer part of the intended admin navigation

Admin navigation cleanup:

- admin menu was reorganized into:
  - `Katalog`
  - `Obchod`
  - `Obsah a komunikace`
  - `Nastaveni`
- `Znacky` were intentionally moved above `Produktove rady`
- `Dopravy` and `Platby` were moved out of `Nastaveni` into `Obchod`
- `Email sablony` and `Pravni texty` were grouped under `Obsah a komunikace`
- hidden from menu as too technical/confusing for now:
  - `Typy produktu`
  - `Stitky` (Lunar vendor tags)
  - `Collection groups`
  - `Channels`
  - `Attribute groups`
  - `Moznosti produktu`
  - `Varianty produktu`
- these hidden vendor routes may still physically exist, but they are no longer part of the intended ShopDock admin flow

Activity logging for ShopDock custom layer:

- enabled model activity logging for custom ShopDock models:
  - `Badge`
  - `FilterGroup`
  - `FilterValue`
  - `ShippingMethod`
  - `PaymentMethod`
  - `MailTemplate`
  - `LegacyDocument`
- `LegalDocumentsPage` was switched from raw query builder writes to `LegacyDocument` model writes
  - result: updates to `Pravni texty` now create normal activity log records
- product edit page now writes explicit product activity events when storefront relations change:
  - `shopdock-filters-update`
  - `shopdock-badges-update`
- custom activity renderers were registered for product timeline feed, so these events render as readable entries instead of blank timeline rows
- verified locally:
  - temporary create/update/delete on `Badge` produced `created`, `updated`, `deleted` records in `activity_log`
  - updates on `LegacyDocument` produced `updated` records in `activity_log`
  - product activity render manifest includes:
    - `comment`
    - `shopdock-filters-update`
    - `shopdock-badges-update`
    - `updated`
    - `created`

Admin layout and store mode toggle:

- admin panel max content width was switched to full width
  - intent: make admin pages visually consistent instead of mixing full-width and constrained layouts
- added `LegacySetting` model over `legacy_settings`
  - used for typed settings access and activity logging
- introduced explicit storefront mode:
  - `catalog`
  - `shop`
- mode is stored in `legacy_settings.storeMode`
- mode also synchronizes `newOrdersAllowed` for backward compatibility
- first iteration used a topbar switch, but this was later removed as too global/noisy
- current state:
  - mode is edited inside `Konfigurace obchodu`
  - field label: `Rezim webu`
  - options:
    - `Katalog`
    - `E-shop`
- storefront settings API now returns:
  - `catalogue.mode`
  - `catalogue.new_orders_allowed`
- note:
  - after switching mode, browser/request caching can briefly show stale API output unless cache-busted or refreshed

Store configuration page:

- Lunar does not provide a good generic place for ShopDock-specific business settings like:
  - company identity
  - contact details
  - bank account
  - QR payment config
  - storefront info message
- added custom admin page:
  - `/admin/konfigurace-obchodu`
- page stores data in `legacy_settings` through `LegacySetting` model
- current editable groups:
  - company and billing details
  - contact and notification emails
  - social links
  - payment and QR config
  - storefront mode and info message
- storefront settings API was extended with:
  - business company fields
  - address fields
  - bank iban / bic
  - QR payment settings
  - contact phone

SEO layer added on 2026-04-02:

- product SEO fields were added as normal product attributes:
  - `meta_title`
  - `meta_description`
- SEO attributes were moved into their own product attribute section/group:
  - `SEO`
- `meta_description` now uses a larger translated textarea-style field in admin
  instead of a short single-line input

Brand content fields added on 2026-04-02:

- brands now have editable content attributes in their main edit form:
  - `Kratky popis`
  - `Dlouhy popis`
- implementation uses normal Lunar brand attributes, not a separate custom table
- brand logo/media still uses Lunar's existing media subpage for brands
- helper service:
  - `app/Support/ShopDock/SyncCatalogAttributes.php`
  ensures these attributes exist on all product types together with:
  - `short_description`
  - `specifications`
- command:
  - `php artisan shopdock:sync-product-seo`
  backfills missing product SEO values
  - `meta_title` fallback: product name
  - `meta_description` fallback: stripped/truncated short description or description
- legacy importer was updated so future re-imports also populate:
  - `meta_title`
  - `meta_description`
- storefront product payload now returns:
  - `seo.title`
  - `seo.description`
- `Konfigurace obchodu` now includes global storefront SEO defaults:
  - `default_meta_title`
  - `default_meta_description`
- storefront settings API now returns:
  - `seo.default_title`
  - `seo.default_description`
- product listing API had a small bug after this work:
  - `/api/products` returned `500` because `buildFacets()` used a wrong variable name for badge facets
  - fixed in `app/Http/Controllers/Api/ProductController.php`

Frontend groundwork added on 2026-04-02:

- new frontend lives in:
  - `C:\Web\ShopDock\frontend`
- stack:
  - `Nuxt 4`
  - local Node on Windows, no Docker frontend for now
- copied public assets from legacy Nuxt:
  - `public/logo-dark.png`
  - `public/logo-light.png`
  - `public/facebook.png`
  - `public/instagram.png`
  - `public/favicon.ico`
  - `public/uvod-2.png`
  - `public/img/...` including gallery, kosmetika images and selected service photos
- frontend config:
  - `nuxt.config.ts` uses `runtimeConfig.public.apiBaseUrl`
  - default API base:
    - `http://localhost:8080/api`
- app shell added:
  - `SiteHeader`
  - `SiteFooter`
  - global CSS theme in `app/assets/css/main.css`
- new presentational pages created:
  - `/`
  - `/o-mne`
  - `/kosmetika`
  - `/mezoterapie`
  - `/brow-lash-bar`
  - `/depilace`
  - `/kontakt`
  - `/gdpr`
  - `/obchodni-podminky`
- service pages do not copy the old RC Nuxt one-to-one
  - instead they use structured content data in:
    - `app/data/presentation.ts`
  - rendered through:
    - `app/components/content/ServicePageContent.vue`
- new shop frontend pages created:
  - `/eshop/products`
  - `/eshop/products/[slug]`
- listing includes:
  - brands
  - produktove rady
  - badges
  - filter groups
  - pagination
- product detail includes:
  - gallery
  - badges
  - description
  - filters
  - specifications
  - variant list
- storefront mode notice component added:
  - if backend is in `catalog` mode, frontend clearly states that orders are disabled
- small backend/frontend sync fix:
  - `badges` existed in facets but were not actually filterable in API
  - `ProductController` was extended with selected badge handling and badge filtering
- verification:
  - `cmd /c npm run build` in `frontend` passed
  - backend `php artisan test` still passed after the badge API change
  - explicit request with `Origin: http://localhost:3000` returned:
    - `Access-Control-Allow-Origin: *`
  - so local Nuxt dev should not get stuck on basic CORS for GET requests

Frontend rendering fix added on 2026-04-02:

- initial frontend had broken page rendering on:
  - `/kosmetika`
  - `/mezoterapie`
  - `/brow-lash-bar`
  - `/depilace`
  - `/eshop/products`
- root cause:
  - Nuxt auto-imports nested components with path-prefixed names
  - correct names in this codebase are:
    - `ContentServicePageContent`
    - `ShopProductCard`
    - `ShopProductFilters`
  - pages originally used wrong names:
    - `ServicePageContent`
    - `ProductCard`
    - `ProductFilters`
- fix:
  - service pages now use `ContentServicePageContent`
  - home and product listing now use `ShopProductCard`
  - product listing now uses `ShopProductFilters`
- after the fix:
  - SSR HTML for `/kosmetika` renders real content
  - SSR HTML for `/eshop/products` renders real product cards
  - `cmd /c npm run build` still passes
- dev environment note:
  - at one point two Nuxt dev servers were running at the same time:
    - `localhost:3000`
    - `127.0.0.1:3001`
  - if frontend behaves strangely, keep only one dev server running to avoid confusion

Shop listing UX update added on 2026-04-02:

- shop listing layout was widened through a dedicated `container--wide`
- product grid on wide desktop now uses up to 4 columns
- left sidebar filters were kept for desktop
  - this is intentional for catalog UX with many facets
  - on smaller screens the layout still collapses to a top-first flow
- new storefront filters were added:
  - `availability`
  - `price_min`
  - `price_max`
- API now returns extra facets:
  - `facets.availability`
  - `facets.price_range`
- API also returns current selection:
  - `selected.availability`
  - `selected.price_min`
  - `selected.price_max`
- frontend filter sidebar now includes:
  - price range inputs
  - availability filter group
- product cards now show a stock label derived from variant stock status:
  - `Skladem`
  - `Na objednani`
  - `Nedostupne`
- note:
  - in current migrated data all products still have stock `10`
  - so availability facet currently shows only `Skladem`
- later adjustment after review:
  - 4 product cards per row felt too dense
  - listing was returned to max 3 columns on desktop
  - width increase was moved from shop-only layout to the global site container
  - result:
    - whole website is slightly wider
    - product listing stays calmer and more readable
