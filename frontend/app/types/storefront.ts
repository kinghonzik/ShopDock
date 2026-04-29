export interface SeoPayload {
  title: string | null
  description: string | null
}

export interface PricePayload {
  currency: string
  value: number
  decimal: number
  formatted: string
  compare: string | null
}

export interface ProductFacetValue {
  id: number
  handle: string
  name: string
  count: number
}

export interface ProductFacetGroup {
  id: number
  handle: string
  name: string
  selection_mode: string
  values: ProductFacetValue[]
}

export interface BrandFacet {
  id: number
  name: string
  slug: string
  count: number
}

export interface CollectionFacet {
  id: number
  name: string
  slug: string
  brand: string | null
  count: number
}

export interface BadgeFacet {
  id: number
  handle: string
  name: string
  count: number
}

export interface AvailabilityFacet {
  handle: 'in_stock' | 'backorder' | 'out_of_stock'
  name: string
  count: number
}

export interface PriceRangeFacet {
  min: number | null
  max: number | null
}

export interface VariantSummary {
  id: number
  sku: string
  option: string | null
  options: string[]
  stock: number
  backorder: number
  available_quantity: number
  purchasable: string
  stock_status: string
  thumbnail_url: string | null
  price: PricePayload | null
}

export interface ProductSummary {
  id: number
  name: string
  slug: string
  status: string
  brand: { id: number; name: string; slug: string | null } | null
  short_description: string | null
  description: string | null
  seo: SeoPayload
  thumbnail_url: string | null
  collections: Array<{ id: number; name: string; slug: string | null; brand: string | null }>
  badges: Array<{ id: number; handle: string; name: string }>
  filters: Array<{
    id: number
    handle: string
    name: string
    selection_mode: string
    values: Array<{ id: number; handle: string; name: string }>
  }>
  variant_count: number
  primary_variant: VariantSummary | null
}

export interface ProductDetail extends ProductSummary {
  specifications?: string | null
  gallery?: Array<{
    id: number
    name: string | null
    is_primary: boolean
    url: string
    small_url: string | null
    medium_url: string | null
    large_url: string | null
  }>
  variants?: VariantSummary[]
}

export interface ProductListResponse {
  data: ProductSummary[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
  store: {
    currency: string
    language: string
  }
  selected: {
    availability: string[]
    badges: string[]
    brands: string[]
    collections: string[]
    filters: Record<string, string[]>
    price_max: number | null
    price_min: number | null
    sort: 'recommended' | 'newest' | 'price_asc' | 'price_desc'
  }
  facets: {
    availability: AvailabilityFacet[]
    badges: BadgeFacet[]
    brands: BrandFacet[]
    collections: CollectionFacet[]
    filters: ProductFacetGroup[]
    price_range: PriceRangeFacet
  }
}

export interface CartLinePayload {
  id: number
  quantity: number
  product: {
    id: number | null
    name: string | null
    slug: string | null
    thumbnail_url: string | null
  }
  variant: {
    id: number | null
    sku: string | null
    option: string | null
    options: string[]
    stock_status: string | null
  }
  unit_price: PricePayload | null
  line_total: PricePayload | null
}

export interface StorefrontCart {
  id: number | null
  is_empty: boolean
  line_count: number
  item_count: number
  currency: string | null
  selected: {
    shipping_method: string | null
    shipping_method_name: string | null
    payment_method: string | null
    payment_method_name: string | null
  }
  lines: CartLinePayload[]
  totals: {
    sub_total: PricePayload | null
    shipping_total: PricePayload | null
    payment_total: PricePayload | null
    grand_total: PricePayload | null
  }
}

export interface CheckoutOrderPayload {
  id: number
  reference: string
  status: string
  status_label: string
  placed_at: string | null
  notes: string | null
  payment_instructions: string | null
  shipping_method: string | null
  shipping_method_handle: string | null
  shipping_method_name: string | null
  payment_method: string | null
  payment_method_handle: string | null
  payment_method_name: string | null
  totals: {
    sub_total: PricePayload | null
    shipping_total: PricePayload | null
    payment_total: PricePayload | null
    grand_total: PricePayload | null
  }
  billing_address: {
    first_name: string | null
    last_name: string | null
    company_name: string | null
    line_one: string | null
    line_two: string | null
    city: string | null
    postcode: string | null
    country: string | null
    contact_email: string | null
    contact_phone: string | null
  } | null
  shipping_address: {
    first_name: string | null
    last_name: string | null
    company_name: string | null
    line_one: string | null
    line_two: string | null
    city: string | null
    postcode: string | null
    country: string | null
    contact_email: string | null
    contact_phone: string | null
  } | null
  lines: Array<{
    id: number
    type: string
    description: string
    option: string | null
    quantity: number
    identifier: string
    total: PricePayload | null
  }>
}

export interface AuthSessionPayload {
  csrf_token: string
  authenticated: boolean
}

export interface DocumentPayload {
  handle: string
  title: string
  content_html: string
  updated_at: string | null
}

export interface StorefrontSettings {
  social: {
    facebook: string | null
    instagram: string | null
  }
  business: {
    company_name: string | null
    company_legal_name: string | null
    ico: string | null
    dic: string | null
    address: {
      street: string | null
      city: string | null
      zip: string | null
      country: string | null
    }
    bank_account: string | null
    bank_iban: string | null
    bank_bic: string | null
    vat_rate: number | null
    price_unit: string | null
    qr_payments_enabled: boolean | null
    qr_payment_note: string | null
  }
  contact: {
    phone: string | null
    mail_from: string | null
    notification_emails: string[]
  }
  catalogue: {
    mode: 'catalog' | 'shop'
    new_orders_allowed: boolean
    info_message: string | null
    source: 'static' | 'live'
  }
  seo: {
    default_title: string | null
    default_description: string | null
  }
  shipping_methods: Array<{
    handle: string
    name: string
    description: string | null
    price: number | null
    allowed: boolean
  }>
  payment_methods: Array<{
    handle: string
    name: string
    description: string | null
    instructions: string | null
    price: number | null
    allowed: boolean
    shipping_methods: string[]
  }>
}
