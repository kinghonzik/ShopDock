# ShopDock Project Guide

## Design Direction

- The brand should feel calm, boutique, feminine, and premium rather than flashy or generic beauty-template style.
- Keep the visual language restrained: better typography, stronger spacing, fewer boxes, less clutter, and a more editorial feel.
- Preserve authenticity: salon services, personal brand, and e-shop should feel connected rather than like separate products.

## Validation

- Do not trust code inspection alone for UI tasks.
- Validate real pages in a browser after meaningful UI changes.
- For frontend/browser validation, use `C:\Users\Honza\AppData\Roaming\npm\agent-browser.cmd`.
- If the global `$agent-browser-cli` skill is available, use it for browser automation and live-page validation workflows.
- Do not run frontend builds or restart the local frontend by default if the user already has the app running and can visually assist. Prefer validating against the existing local app on `http://localhost:3000/`.
- Only run a frontend build or restart the dev server when the task explicitly requires it, production output must be verified, or the user asks for it.

## Context Hygiene

- Do not spend time or context reading generated, vendored, or dependency-heavy directories unless the task explicitly requires it.
- Do not explore `vendor/`, `node_modules/`, `.nuxt/`, or other generated dependency trees during normal investigation. Treat them as off-limits unless the task is specifically about framework internals, dependency debugging, or a proven issue inside those directories.
- Default ignore targets in this repository include: `node_modules/`, `.nuxt/`, `.output/`, `dist/`, `.git/`, `vendor/`, coverage outputs, temp folders, and large lock-generated artifacts.
- Default ignore targets in this repository also include caches, screenshots, exported media, binary assets, logs, and other non-source artifacts unless the active task is explicitly about those files.
- Prefer targeted searches in app code and config first.
- When searching, prefer targeted `rg` queries scoped to app/config/tests and explicitly exclude dependency folders instead of broad repository-wide scans.
- Do not open full files when a targeted excerpt, line-range read, symbol search, or diff is enough to answer the question or make the change.
- Avoid re-reading the same large file multiple times; prefer one targeted read and then work from notes or precise follow-up excerpts.
- Treat lockfiles, compiled outputs, generated manifests, coverage artifacts, and cache files as off-limits unless the task is specifically about tooling or build/debug output.
- Do not inspect image folders, screenshots, uploads, generated thumbnails, or other media-heavy directories just to understand product behavior; only open them when the task is explicitly visual or asset-related.
- For handoff or progress notes, prefer updating one concise session note instead of creating or reading multiple overlapping scratch notes.
- Do not open large generated files just to understand normal app behavior.

## Laravel/Lunar Guidance

- If a Laravel/Lunar backend is available for the active task, prefer its own models, services, and documentation as the source of truth over assumptions from this legacy codebase.
- If a Laravel MCP server is available, use it first for catalog, order, customer, pricing, and schema questions before guessing from old frontend payloads or archived PHP files.
- If the global `$shopdock-lunar` skill is available, use it for ShopDock tasks that depend on Lunar framework behavior or docs.
