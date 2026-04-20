import type {
  AuthSessionPayload,
  CheckoutOrderPayload,
  StorefrontCart,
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
  const csrfToken = useState<string | null>('storefront-csrf-token', () => null)

  const request = async <T>(path: string, options?: {
    body?: unknown
    credentials?: RequestCredentials
    headers?: HeadersInit
    method?: string
    query?: URLSearchParams | Record<string, string | number | undefined>
  }) => {
    const url = new URL(joinUrl(baseUrl, path))

    if (options?.query instanceof URLSearchParams) {
      url.search = options.query.toString()
    } else if (options?.query) {
      Object.entries(options.query).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
          url.searchParams.set(key, String(value))
        }
      })
    }

    return await $fetch<T>(url.toString(), {
      body: options?.body,
      credentials: options?.credentials,
      headers: options?.headers,
      method: options?.method,
    })
  }

  const sessionRequest = async <T>(path: string, options?: {
    body?: unknown
    method?: string
    query?: URLSearchParams | Record<string, string | number | undefined>
  }) => {
    const method = (options?.method ?? 'GET').toUpperCase()
    const isWriteMethod = !['GET', 'HEAD', 'OPTIONS'].includes(method)

    const perform = async (forceCsrfRefresh = false) => {
      const headers: HeadersInit = {
        Accept: 'application/json',
      }

      if (isWriteMethod) {
        headers['X-CSRF-TOKEN'] = await ensureCsrfToken(forceCsrfRefresh)
      }

      return await request<T>(path, {
        body: options?.body,
        credentials: 'include',
        headers,
        method,
        query: options?.query,
      })
    }

    try {
      return await perform()
    } catch (error: any) {
      if (error?.status === 419 || error?.statusCode === 419) {
        return await perform(true)
      }

      throw error
    }
  }

  const getSession = async () => {
    const response = await sessionRequest<{ data: AuthSessionPayload }>('auth/csrf')
    csrfToken.value = response.data.csrf_token
    return response.data
  }

  const ensureCsrfToken = async (forceRefresh = false) => {
    if (!forceRefresh && csrfToken.value) {
      return csrfToken.value
    }

    const session = await getSession()
    return session.csrf_token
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
    async getSession() {
      return await getSession()
    },
    async getProducts(options?: {
      page?: number
      perPage?: number
      sort?: string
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

      if (options?.sort) {
        search.set('sort', options.sort)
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

      return await request<ProductListResponse>('products', { query: search })
    },
    async getProduct(slug: string) {
      const response = await request<{ data: ProductDetail }>(`products/${slug}`)
      return response.data
    },
    async getCart() {
      const response = await sessionRequest<{ data: StorefrontCart }>('cart')
      return response.data
    },
    async addToCart(variantId: number, quantity = 1) {
      const response = await sessionRequest<{ data: StorefrontCart }>('cart/lines', {
        body: {
          quantity,
          variant_id: variantId,
        },
        method: 'POST',
      })

      return response.data
    },
    async updateCartLine(lineId: number, quantity: number) {
      const response = await sessionRequest<{ data: StorefrontCart }>(`cart/lines/${lineId}`, {
        body: { quantity },
        method: 'PATCH',
      })

      return response.data
    },
    async removeCartLine(lineId: number) {
      const response = await sessionRequest<{ data: StorefrontCart }>(`cart/lines/${lineId}`, {
        method: 'DELETE',
      })

      return response.data
    },
    async clearCart() {
      const response = await sessionRequest<{ data: StorefrontCart }>('cart', {
        method: 'DELETE',
      })

      return response.data
    },
    async checkout(payload: Record<string, unknown>) {
      const response = await sessionRequest<{ data: CheckoutOrderPayload }>('checkout', {
        body: payload,
        method: 'POST',
      })

      return response.data
    },
  }
}
