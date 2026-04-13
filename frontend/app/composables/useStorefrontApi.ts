import type {
  DocumentPayload,
  ProductDetail,
  ProductListResponse,
  StorefrontSettings,
} from '~/types/storefront'

function joinUrl(base: string, path: string) {
  const normalizedBase = base.replace(/\/+$/, '')
  const normalizedPath = path.replace(/^\/+/, '')

  return `${normalizedBase}/${normalizedPath}`
}

function appendList(search: URLSearchParams, key: string, values?: string[]) {
  for (const value of values ?? []) {
    if (value) {
      search.append(`${key}[]`, value)
    }
  }
}

export function useStorefrontApi() {
  const config = useRuntimeConfig()
  const baseUrl = config.public.apiBaseUrl

  const request = async <T>(path: string, params?: URLSearchParams | Record<string, string | number | undefined>) => {
    const url = new URL(joinUrl(baseUrl, path))

    if (params instanceof URLSearchParams) {
      url.search = params.toString()
    } else if (params) {
      Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
          url.searchParams.set(key, String(value))
        }
      })
    }

    return await $fetch<T>(url.toString())
  }

  return {
    async getStoreSettings() {
      const response = await request<{ data: StorefrontSettings }>('store/settings')
      return response.data
    },
    async getDocument(handle: string) {
      const response = await request<{ data: DocumentPayload }>(`documents/${handle}`)
      return response.data
    },
    async getProducts(options?: {
      page?: number
      perPage?: number
      availability?: string[]
      brands?: string[]
      collections?: string[]
      badges?: string[]
      filters?: Record<string, string[]>
      minPrice?: number | null
      maxPrice?: number | null
    }) {
      const search = new URLSearchParams()

      if (options?.page) {
        search.set('page', String(options.page))
      }

      if (options?.perPage) {
        search.set('per_page', String(options.perPage))
      }

      appendList(search, 'availability', options?.availability)
      appendList(search, 'brands', options?.brands)
      appendList(search, 'collections', options?.collections)
      appendList(search, 'badges', options?.badges)

      if (options?.minPrice !== null && options?.minPrice !== undefined) {
        search.set('price_min', String(options.minPrice))
      }

      if (options?.maxPrice !== null && options?.maxPrice !== undefined) {
        search.set('price_max', String(options.maxPrice))
      }

      for (const [groupHandle, values] of Object.entries(options?.filters ?? {})) {
        for (const value of values) {
          if (value) {
            search.append(`filters[${groupHandle}][]`, value)
          }
        }
      }

      return await request<ProductListResponse>('products', search)
    },
    async getProduct(slug: string) {
      const response = await request<{ data: ProductDetail }>(`products/${slug}`)
      return response.data
    },
  }
}
