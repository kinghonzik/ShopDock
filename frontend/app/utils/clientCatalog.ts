import type {
  AvailabilityFacet,
  BadgeFacet,
  BrandFacet,
  CollectionFacet,
  PriceRangeFacet,
  ProductDetail,
  ProductFacetGroup,
  ProductListResponse,
} from '~/types/storefront'

type SortValue = 'recommended' | 'newest' | 'price_asc' | 'price_desc'

export interface ClientCatalogFilter {
  page: number
  perPage: number
  sort: SortValue
  availability: string[]
  brands: string[]
  collections: string[]
  badges: string[]
  filters: Record<string, string[]>
  minPrice: number | null
  maxPrice: number | null
}

interface CatalogContext {
  data: ProductDetail[]
  store?: { currency: string | null; language: string | null }
}

const AVAILABILITY_LABELS: Record<string, string> = {
  in_stock: 'Skladem',
  backorder: 'Na objednani',
  out_of_stock: 'Nedostupne',
}

export function applyClientCatalog(catalog: CatalogContext, options: ClientCatalogFilter): ProductListResponse {
  const all = catalog.data ?? []
  const filtered = all.filter(product => matches(product, options))
  const sorted = sortProducts(filtered, options.sort)

  const total = sorted.length
  const perPage = Math.max(1, options.perPage)
  const lastPage = Math.max(1, Math.ceil(total / perPage))
  const currentPage = Math.min(Math.max(1, options.page), lastPage)
  const start = (currentPage - 1) * perPage
  const pageSlice = sorted.slice(start, start + perPage)

  return {
    data: pageSlice as unknown as ProductListResponse['data'],
    meta: {
      current_page: currentPage,
      last_page: lastPage,
      per_page: perPage,
      total,
    },
    store: {
      currency: catalog.store?.currency ?? '',
      language: catalog.store?.language ?? '',
    },
    selected: {
      availability: options.availability,
      badges: options.badges,
      brands: options.brands,
      collections: options.collections,
      filters: options.filters,
      price_max: options.maxPrice,
      price_min: options.minPrice,
      sort: options.sort,
    },
    facets: buildFacets(all, filtered),
  }
}

function matches(product: ProductDetail, options: ClientCatalogFilter): boolean {
  if (options.availability.length && !matchesAvailability(product, options.availability)) return false
  if (options.brands.length && !options.brands.includes(product.brand?.slug ?? '')) return false

  if (options.collections.length) {
    const slugs = product.collections.map(item => item.slug).filter(Boolean) as string[]
    if (!slugs.some(slug => options.collections.includes(slug))) return false
  }

  if (options.badges.length) {
    const handles = product.badges.map(badge => badge.handle)
    if (!handles.some(handle => options.badges.includes(handle))) return false
  }

  for (const [groupHandle, valueHandles] of Object.entries(options.filters)) {
    if (!valueHandles.length) continue
    const group = product.filters.find(item => item.handle === groupHandle)
    if (!group) return false
    const productValues = group.values.map(v => v.handle)
    if (!valueHandles.some(h => productValues.includes(h))) return false
  }

  if (options.minPrice !== null || options.maxPrice !== null) {
    const price = primaryPrice(product)
    if (price === null) return false
    if (options.minPrice !== null && price < options.minPrice) return false
    if (options.maxPrice !== null && price > options.maxPrice) return false
  }

  return true
}

function matchesAvailability(product: ProductDetail, handles: string[]): boolean {
  const status = product.primary_variant?.stock_status
  if (!status) return false
  return handles.includes(status)
}

function primaryPrice(product: ProductDetail): number | null {
  const value = product.primary_variant?.price?.value
  if (value === null || value === undefined) return null
  const decimal = product.primary_variant?.price?.decimal
  if (typeof decimal === 'number') return decimal
  return value
}

function sortProducts(products: ProductDetail[], sort: SortValue): ProductDetail[] {
  const copy = [...products]

  switch (sort) {
    case 'price_asc':
      return copy.sort((a, b) => priceFor(a) - priceFor(b) || b.id - a.id)
    case 'price_desc':
      return copy.sort((a, b) => priceFor(b) - priceFor(a) || b.id - a.id)
    case 'newest':
    case 'recommended':
    default:
      return copy.sort((a, b) => b.id - a.id)
  }
}

function priceFor(product: ProductDetail): number {
  const price = primaryPrice(product)
  return price === null ? Number.POSITIVE_INFINITY : price
}

function buildFacets(all: ProductDetail[], matched: ProductDetail[]): ProductListResponse['facets'] {
  return {
    availability: availabilityFacets(all, matched),
    badges: badgeFacets(all, matched),
    brands: brandFacets(all, matched),
    collections: collectionFacets(all, matched),
    filters: filterFacets(all, matched),
    price_range: priceRangeFacet(all),
  }
}

function availabilityFacets(all: ProductDetail[], matched: ProductDetail[]): AvailabilityFacet[] {
  const totals = countAvailability(all)
  if (totals.in_stock + totals.backorder + totals.out_of_stock === 0) return []
  const matchedCounts = countAvailability(matched)

  return (Object.keys(AVAILABILITY_LABELS) as Array<AvailabilityFacet['handle']>)
    .filter(handle => totals[handle] > 0)
    .map(handle => ({
      handle,
      name: AVAILABILITY_LABELS[handle]!,
      count: matchedCounts[handle],
    }))
}

function countAvailability(products: ProductDetail[]) {
  const counts = { in_stock: 0, backorder: 0, out_of_stock: 0 }
  for (const product of products) {
    const status = product.primary_variant?.stock_status as keyof typeof counts | undefined
    if (status && status in counts) counts[status] += 1
  }
  return counts
}

function badgeFacets(all: ProductDetail[], matched: ProductDetail[]): BadgeFacet[] {
  const matchedCounts = new Map<string, number>()
  for (const product of matched) {
    for (const badge of product.badges) {
      matchedCounts.set(badge.handle, (matchedCounts.get(badge.handle) ?? 0) + 1)
    }
  }

  const seen = new Map<string, BadgeFacet>()
  for (const product of all) {
    for (const badge of product.badges) {
      if (!seen.has(badge.handle)) {
        seen.set(badge.handle, {
          id: badge.id,
          handle: badge.handle,
          name: badge.name,
          count: matchedCounts.get(badge.handle) ?? 0,
        })
      }
    }
  }
  return [...seen.values()]
}

function brandFacets(all: ProductDetail[], matched: ProductDetail[]): BrandFacet[] {
  const matchedCounts = new Map<string, number>()
  for (const product of matched) {
    if (product.brand?.slug) {
      matchedCounts.set(product.brand.slug, (matchedCounts.get(product.brand.slug) ?? 0) + 1)
    }
  }

  const seen = new Map<string, BrandFacet>()
  for (const product of all) {
    const brand = product.brand
    if (brand?.slug && !seen.has(brand.slug)) {
      seen.set(brand.slug, {
        id: brand.id,
        name: brand.name,
        slug: brand.slug,
        count: matchedCounts.get(brand.slug) ?? 0,
      })
    }
  }

  return [...seen.values()].sort((a, b) => a.name.localeCompare(b.name, 'cs'))
}

function collectionFacets(all: ProductDetail[], matched: ProductDetail[]): CollectionFacet[] {
  const matchedCounts = new Map<string, number>()
  for (const product of matched) {
    for (const collection of product.collections) {
      if (collection.slug) {
        matchedCounts.set(collection.slug, (matchedCounts.get(collection.slug) ?? 0) + 1)
      }
    }
  }

  const seen = new Map<string, CollectionFacet>()
  for (const product of all) {
    for (const collection of product.collections) {
      if (collection.slug && !seen.has(collection.slug)) {
        seen.set(collection.slug, {
          id: collection.id,
          name: collection.name,
          slug: collection.slug,
          brand: collection.brand,
          count: matchedCounts.get(collection.slug) ?? 0,
        })
      }
    }
  }

  return [...seen.values()].sort((a, b) => a.name.localeCompare(b.name, 'cs'))
}

function filterFacets(all: ProductDetail[], matched: ProductDetail[]): ProductFacetGroup[] {
  const matchedCounts = new Map<string, number>()
  for (const product of matched) {
    for (const group of product.filters) {
      for (const value of group.values) {
        const key = `${group.handle}:${value.handle}`
        matchedCounts.set(key, (matchedCounts.get(key) ?? 0) + 1)
      }
    }
  }

  const groups = new Map<string, ProductFacetGroup>()
  for (const product of all) {
    for (const group of product.filters) {
      let entry = groups.get(group.handle)
      if (!entry) {
        entry = {
          id: group.id,
          handle: group.handle,
          name: group.name,
          selection_mode: group.selection_mode,
          values: [],
        }
        groups.set(group.handle, entry)
      }

      for (const value of group.values) {
        if (!entry.values.find(v => v.handle === value.handle)) {
          entry.values.push({
            id: value.id,
            handle: value.handle,
            name: value.name,
            count: matchedCounts.get(`${group.handle}:${value.handle}`) ?? 0,
          })
        }
      }
    }
  }

  return [...groups.values()].filter(group => group.values.length > 0)
}

function priceRangeFacet(products: ProductDetail[]): PriceRangeFacet {
  let min: number | null = null
  let max: number | null = null

  for (const product of products) {
    const value = primaryPrice(product)
    if (value === null) continue
    if (min === null || value < min) min = value
    if (max === null || value > max) max = value
  }

  return {
    min: min === null ? null : Math.floor(min),
    max: max === null ? null : Math.ceil(max),
  }
}
