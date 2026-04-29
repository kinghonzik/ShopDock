import type { ProductDetail, AvailabilityFacet, BadgeFacet, BrandFacet, CollectionFacet, ProductFacetGroup, PriceRangeFacet } from '~/types/storefront'

export interface StaticCatalogPayload {
  data: ProductDetail[]
  facets: {
    availability: AvailabilityFacet[]
    badges: BadgeFacet[]
    brands: BrandFacet[]
    collections: CollectionFacet[]
    filters: ProductFacetGroup[]
    price_range: PriceRangeFacet
  }
  store: {
    currency: string | null
    language: string | null
  }
  generated_at: string
}

const FALLBACK: StaticCatalogPayload = {
  data: [],
  facets: {
    availability: [],
    badges: [],
    brands: [],
    collections: [],
    filters: [],
    price_range: { min: null, max: null },
  },
  store: { currency: null, language: null },
  generated_at: '',
}

async function loadCatalogPayload(): Promise<StaticCatalogPayload> {
  if (import.meta.server) {
    try {
      const fs = await import('node:fs/promises')
      const path = await import('node:path')
      const file = path.resolve(process.cwd(), 'public', 'storefront-catalog.json')
      const text = await fs.readFile(file, 'utf-8')
      return JSON.parse(text) as StaticCatalogPayload
    } catch {
      return FALLBACK
    }
  }

  try {
    return await $fetch<StaticCatalogPayload>('/storefront-catalog.json')
  } catch {
    return FALLBACK
  }
}

export function useStaticCatalog() {
  return useAsyncData<StaticCatalogPayload>('static-catalog', loadCatalogPayload, {
    default: () => FALLBACK,
    dedupe: 'defer',
  })
}
