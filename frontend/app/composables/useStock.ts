type StockEntry = { status: string; qty: number }

interface StockResponse {
  products: Record<string, StockEntry>
  variants: Record<string, StockEntry>
}

const MAX_IDS_PER_REQUEST = 200

export function useStock() {
  const config = useRuntimeConfig()
  const baseUrl = (config.public.apiBaseUrl ?? '').replace(/\/+$/, '')
  const products = useState<Record<number, StockEntry>>('storefront-stock-products', () => ({}))
  const variants = useState<Record<number, StockEntry>>('storefront-stock-variants', () => ({}))

  async function refresh(input: { products?: number[]; variants?: number[] }) {
    if (!import.meta.client) return

    const productIds = uniqueIds(input.products).slice(0, MAX_IDS_PER_REQUEST)
    const variantIds = uniqueIds(input.variants).slice(0, MAX_IDS_PER_REQUEST)

    if (productIds.length === 0 && variantIds.length === 0) return

    const search = new URLSearchParams()
    if (productIds.length) search.set('products', productIds.join(','))
    if (variantIds.length) search.set('variants', variantIds.join(','))

    try {
      const response = await $fetch<StockResponse>(`${baseUrl}/storefront/stock?${search.toString()}`)
      if (response.products) {
        products.value = { ...products.value, ...normalize(response.products) }
      }
      if (response.variants) {
        variants.value = { ...variants.value, ...normalize(response.variants) }
      }
    } catch (error) {
      if (import.meta.dev) {
        console.warn('[stock] refresh failed', error)
      }
    }
  }

  function getProduct(id: number | null | undefined): StockEntry | null {
    if (id === null || id === undefined) return null
    return products.value[id] ?? null
  }

  function getVariant(id: number | null | undefined): StockEntry | null {
    if (id === null || id === undefined) return null
    return variants.value[id] ?? null
  }

  return { refresh, getProduct, getVariant, products, variants }
}

function uniqueIds(input?: number[]): number[] {
  if (!input?.length) return []
  return [...new Set(input.filter(id => Number.isFinite(id) && id > 0))]
}

function normalize(map: Record<string, StockEntry>): Record<number, StockEntry> {
  const out: Record<number, StockEntry> = {}
  for (const [key, value] of Object.entries(map)) {
    const id = Number(key)
    if (Number.isFinite(id)) {
      out[id] = value
    }
  }
  return out
}
