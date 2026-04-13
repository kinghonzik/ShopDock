# ShopDock Lunar Layer

This folder is for ShopDock code that extends Lunar instead of replacing it.

## What belongs here

- Lunar resource/page extensions
- custom activity log renderers
- dashboard widget overrides
- other Lunar-specific glue code

## Current important pieces

- `Extensions/`
  Extends Lunar resources and edit pages.
- `ActivityLog/`
  Custom renderers for product activity timeline.
- `Filament/Widgets/`
  Localized dashboard widgets used instead of raw Lunar defaults.

## Design rule

Do not edit Lunar vendor code directly.

If something needs to change:

1. prefer Lunar extension points
2. prefer custom resources/pages in app code
3. only inspect `vendor/` to understand how Lunar behaves

## Current custom behavior

- product list/edit behavior is customized
- product timeline has custom events for ShopDock filters and badges
- dashboard widgets are localized
- admin branding/navigation is registered from `AppServiceProvider`

## When not to use this folder

If the code is generic Laravel app logic or a normal Filament resource/page that does not depend on Lunar internals, keep it outside this folder.
