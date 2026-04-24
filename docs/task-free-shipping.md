# Ticket: Konfigurovatelná doprava zdarma

## Kontext
Frontend (`/kosik`, drawer cart, `/pokladna` souhrn) už renderuje progress bar
"Do dopravy zdarma zbývá X Kč". Threshold je zatím hardcoded v FE na `1500`
(`FREE_SHIPPING_THRESHOLD` v `frontend/app/pages/kosik.vue`,
`frontend/app/components/shop/CartDrawer.vue`, `frontend/app/pages/pokladna.vue`).

Chceme to přesunout na backend a skutečně aplikovat při vytvoření objednávky
(nulovat cenu dopravy, když košík splňuje podmínky). Bez BE logiky je to dnes
jen kosmetika.

## Cíl
1. Admin si v nastavení e-shopu zapne "doprava zdarma od X Kč" a vybere, na
   které shipping methods se to vztahuje.
2. FE čte threshold a aplikovatelné metody ze storefront settings a podle toho
   buď ukazuje progress bar, nebo ho skrývá.
3. Při vytvoření objednávky se cena vybrané shipping method nuluje, pokud
   mezisoučet košíku splňuje prahovou hodnotu a metoda je povolená.

## Backend

### Model / migrace
Rozšířit existující store settings tabulku (nebo vytvořit `shipping_promotions`)
o:

- `free_shipping_enabled` (bool, default false)
- `free_shipping_threshold` (decimal, nullable) — částka v Kč
- `free_shipping_basis` (enum `subtotal` | `subtotal_after_discount`, default
  `subtotal`) — zda započítávat slevy
- `free_shipping_shipping_method_handles` (json array of handle stringů) —
  které shipping methods jsou zdarma (prázdné = všechny povolené)

### API
Endpoint `GET /api/storefront/settings` doplnit v response:

```json
"shipping": {
  "free_shipping": {
    "enabled": true,
    "threshold": 1500,
    "basis": "subtotal",
    "methods": ["czech-post", "zasilkovna"]
  }
}
```

`null`/`enabled:false` znamená feature vypnuto.

### Order creation
Při `POST /api/storefront/orders` (nebo kdekoliv se počítá shipping cost):

1. Spočítat základ podle `basis` (subtotal vs. subtotal_after_discount).
2. Pokud `enabled && základ >= threshold && (methods prázdné NEBO zvolená
   metoda v methods)`, vynutit `shipping_total = 0` na order a na order line.
3. Uložit na order flag, že byla aplikována doprava zdarma (audit: např.
   `meta.free_shipping_applied = true`) kvůli reportu/fakturaci.

### Admin UI
Nová sekce v settings:
- checkbox "Povolit dopravu zdarma"
- input threshold (Kč)
- select basis (Z mezisoučtu / Z mezisoučtu po slevě)
- multi-select shipping methods (prázdné = všechny)

## Frontend

### Types
Rozšířit `StorefrontSettings` (`frontend/app/types/storefront.ts`):

```ts
shipping: {
  free_shipping: {
    enabled: boolean
    threshold: number | null
    basis: 'subtotal' | 'subtotal_after_discount'
    methods: string[]
  } | null
}
```

### Komponenty
Vytáhnout threshold přes `useStorefrontSettings()` místo hardcoded konstanty
v těchto třech místech:
- `frontend/app/pages/kosik.vue` (`FREE_SHIPPING_THRESHOLD`)
- `frontend/app/components/shop/CartDrawer.vue`
- `frontend/app/pages/pokladna.vue` (i když tam progress bar zatím není)

Pokud `settings.shipping?.free_shipping?.enabled !== true` nebo threshold je
`null`, **schovat progress bar** úplně — nezobrazovat ani "Máš dopravu zdarma".

V `/pokladna` při výběru shipping method, pokud splňuje podmínky a je
v `methods`, zobrazit u ceny dopravy `0 Kč` s pruhem "Doprava zdarma". Finální
cena musí jít z BE — FE to jen vizualizuje.

## Edge cases
- Threshold = 0 → feature efektivně vypnuté (UI skrýt).
- Basis `subtotal_after_discount` a žádná sleva → same as `subtotal`.
- Multiple shipping methods s různými cenami → FE ukazuje progress jen pokud
  existuje alespoň jedna method v `methods` nebo pokud je `methods` prázdné.
- Offline cache: fallback, když se settings nenačtou → progress bar schovat,
  nikdy neukazovat falešné info.

## Akceptace
- [ ] Admin si nastaví threshold a povolené metody.
- [ ] FE progress bar se chová podle settings (skryt / zobrazen / reached).
- [ ] Při dosažení threshold se v pokladně u dopravy zobrazí "0 Kč" a celková
      cena objednávky klesne.
- [ ] Order vytvořený přes BE má `shipping_total = 0` a flag v meta.
- [ ] Test: objednávka pod threshold má shipping cost neporušenou.
- [ ] Test: objednávka nad threshold s metodou mimo `methods` zaplatí normální
      shipping.
