# ShopDock Domain Notes

## Core catalog concepts

### Brand

Brand means the producer or commercial brand.

Examples from legacy data:

- Physio Natura
- NAOBAY

### Product line

Product lines are mapped from Lunar collections in this project.

They are not the same thing as shop categories.
They usually represent a line inside a brand.

Examples:

- Starway
- Physionatura Cleansing
- Lactica

In admin UI we present them as `Produktove rady`.

### Product

A product is the main catalog entity shown on the storefront.

It may have:

- brand
- product line
- variants
- short description
- main description
- specifications
- storefront filters
- storefront badges

### Variant

Variants are used only when a product really has sellable alternatives.

Examples:

- color shade
- size
- volume

Do not confuse variants with filters:

- variant changes what the customer buys
- filter changes how the customer finds products

## Storefront-specific concepts

### Filters

Filters are controlled faceted data for storefront listing/search.

Current default groups:

- `Typ produktu`
- `Oblast pouziti`
- `Ucinek`
- `Typ pleti`

Model shape:

- `shopdock_filter_groups`
- `shopdock_filter_values`
- `shopdock_filter_value_product`

These are intentionally separate from generic Lunar attributes.

### Badges

Badges are short visual labels for product cards and detail pages.

Current defaults:

- `Novinka`
- `Doporucujeme`
- `Bestseller`
- `Akce`
- `Vyprodava se`
- `Jen online`
- `Darkovy tip`

Model shape:

- `shopdock_badges`
- `shopdock_badge_product`

Badges are not filters and are not Lunar vendor tags.

## Content and communication

### Legal documents

Legal documents currently include:

- terms and conditions
- GDPR / privacy text

They are stored in `legacy_documents` and edited through a custom admin page.

### Mail templates

Mail templates are editable content blocks for:

- order status emails
- password reset email

The final HTML shell is still code-based. Admin edits content fields, not raw full HTML templates.

## Customers

We currently distinguish at least:

- `guest`
- `registered`

Public storefront auth is session-based and intended for the future Nuxt frontend.

## Shipping and payment

These are managed in ShopDock custom tables and admin resources, not in Lunar core.

Examples currently seeded:

- shipping:
  - Ceska posta na adresu
  - PPL
  - Zasilkovna
- payment:
  - Dobirka
  - Bankovni prevod
  - QR platba

Active/inactive status controls whether a method appears in storefront API output.
