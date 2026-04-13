# ShopDock Project Guide

## Design Direction

- The brand should feel calm, boutique, feminine, and premium rather than flashy or generic beauty-template style.
- Keep the visual language restrained: better typography, stronger spacing, fewer boxes, less clutter, and a more editorial feel.
- Preserve authenticity: salon services, personal brand, and e-shop should feel connected rather than like separate products.

## Validation

- Do not trust code inspection alone for UI tasks.
- Validate real pages in a browser after meaningful UI changes.
- For frontend/browser validation, use `C:\Users\Honza\AppData\Roaming\npm\agent-browser.cmd`.

## Context Hygiene

- Do not spend time or context reading generated, vendored, or dependency-heavy directories unless the task explicitly requires it.
- Default ignore targets in this repository include: `node_modules/`, `.nuxt/`, `.output/`, `dist/`, `.git/`, `vendor/`, coverage outputs, temp folders, and large lock-generated artifacts.
- Prefer targeted searches in app code and config first.
- Do not open large generated files just to understand normal app behavior.

## Laravel/Lunar Guidance

- If a Laravel/Lunar backend is available for the active task, prefer its own models, services, and documentation as the source of truth over assumptions from this legacy codebase.
- If a Laravel MCP server is available, use it first for catalog, order, customer, pricing, and schema questions before guessing from old frontend payloads or archived PHP files.
