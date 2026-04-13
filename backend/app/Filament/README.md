# ShopDock Filament Layer

This folder contains ShopDock-owned admin code.

It is separate from Lunar vendor resources because these screens are part of our product-specific admin workflow.

## What lives here

- custom admin resources
- custom admin pages
- non-vendor admin UX decisions

## Current resources/pages

- `Resources/BadgeResource`
- `Resources/FilterGroupResource`
- `Resources\MailTemplateResource`
- `Resources\ShippingMethodResource`
- `Resources\PaymentMethodResource`
- `Pages\LegalDocumentsPage`
- `Pages\ProductLinesPage`

## Intent

The admin should be understandable for a business user, not only for a developer who knows Lunar.

That is why we:

- renamed some concepts in UI
- hid technical vendor sections
- grouped navigation by real usage

## Rule of thumb

If a screen is primarily:

- about ShopDock business workflow
- specific to our storefront/API/content needs
- easier to own ourselves than to bend vendor UI

then it belongs here.

If it is a direct extension of an existing Lunar page/resource, it probably belongs in `app/Lunar` instead.
