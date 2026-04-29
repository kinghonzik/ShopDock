<script setup lang="ts">
import type { ProductListResponse } from '~/types/storefront'
import { displayBrandName, displayGroupName, displayValueName } from '~/utils/storefrontDisplay'
import { applyClientCatalog } from '~/utils/clientCatalog'

const route = useRoute()
const router = useRouter()
const api = useStorefrontApi()
const { data: settings } = await useStorefrontSettings()
const stock = useStock()

const isStaticMode = computed(() => settings.value.catalogue.source === 'static')

const { data: catalogPayload } = await useStaticCatalog()

const sortOptions = [
  { value: 'recommended', label: 'Doporučené' },
  { value: 'newest', label: 'Nejnovější' },
  { value: 'price_asc', label: 'Od nejlevnějšího' },
  { value: 'price_desc', label: 'Od nejdražšího' },
] as const

type SortValue = typeof sortOptions[number]['value']
type ActiveFilterChip = {
  id: string
  label: string
  type: 'list' | 'price'
  key?: string
  value?: string
}

function parseQueryList(value: string | string[] | undefined) {
  if (Array.isArray(value)) {
    return value.flatMap(item => item.split(',')).map(item => item.trim()).filter(Boolean)
  }

  if (typeof value === 'string') {
    return value.split(',').map(item => item.trim()).filter(Boolean)
  }

  return []
}

function parseQueryNumber(value: string | string[] | undefined) {
  const raw = Array.isArray(value) ? value[0] : value

  if (!raw) {
    return null
  }

  const parsed = Number(raw)

  return Number.isFinite(parsed) && parsed >= 0 ? parsed : null
}

function parsePage(value: string | string[] | undefined) {
  const raw = Array.isArray(value) ? value[0] : value
  const page = Number(raw ?? 1)

  return Number.isInteger(page) && page > 0 ? page : 1
}

function parseSort(value: string | string[] | undefined): SortValue {
  const raw = (Array.isArray(value) ? value[0] : value) ?? 'recommended'

  return sortOptions.some(option => option.value === raw)
    ? raw as SortValue
    : 'recommended'
}

const selected = computed(() => {
  const filters: Record<string, string[]> = {}

  Object.entries(route.query).forEach(([key, value]) => {
    if (key.startsWith('f_')) {
      filters[key.slice(2)] = parseQueryList(value as string | string[] | undefined)
    }
  })

  return {
    availability: parseQueryList(route.query.availability as string | string[] | undefined),
    brands: parseQueryList(route.query.brands as string | string[] | undefined),
    collections: parseQueryList(route.query.collections as string | string[] | undefined),
    badges: parseQueryList(route.query.badges as string | string[] | undefined),
    filters,
    maxPrice: parseQueryNumber(route.query.price_max as string | string[] | undefined),
    minPrice: parseQueryNumber(route.query.price_min as string | string[] | undefined),
    sort: parseSort(route.query.sort as string | string[] | undefined),
  }
})

const requestOptions = computed(() => ({
  page: parsePage(route.query.page as string | string[] | undefined),
  perPage: 30,
  sort: selected.value.sort,
  availability: selected.value.availability,
  brands: selected.value.brands,
  collections: selected.value.collections,
  badges: selected.value.badges,
  filters: selected.value.filters,
  maxPrice: selected.value.maxPrice,
  minPrice: selected.value.minPrice,
}))

const {
  data: liveData,
  pending: livePending,
  error: liveError,
} = await useAsyncData<ProductListResponse | null>(
  'products-list-live',
  async () => {
    if (isStaticMode.value) return null
    return await api.getProducts(requestOptions.value)
  },
  { watch: [requestOptions, isStaticMode] },
)

const staticData = computed<ProductListResponse | null>(() => {
  if (!isStaticMode.value || !catalogPayload.value) return null
  return applyClientCatalog(catalogPayload.value, requestOptions.value)
})

const data = computed<ProductListResponse | null>(() =>
  isStaticMode.value ? staticData.value : liveData.value,
)

const pending = computed(() => (isStaticMode.value ? !catalogPayload.value?.data?.length : livePending.value))
const error = computed(() => (isStaticMode.value ? null : liveError.value))

watch(
  () => data.value?.data?.map(item => item.id).join(','),
  async () => {
    if (!import.meta.client) return
    if (!isStaticMode.value) return
    const products = data.value?.data
    if (!products?.length) return

    const ids = products.map(item => item.id).filter((id): id is number => Number.isFinite(id))
    if (!ids.length) return

    await stock.refresh({ products: ids })

    for (const product of products) {
      const fresh = stock.getProduct(product.id)
      if (fresh && product.primary_variant) {
        product.primary_variant.stock_status = fresh.status
        product.primary_variant.available_quantity = fresh.qty
      }
    }
  },
  { flush: 'post' },
)

const productsSection = ref<HTMLElement | null>(null)
const hasData = computed(() => Boolean(data.value))
const hasProducts = computed(() => Boolean(data.value?.data.length))
const currentPage = computed(() => data.value?.meta.current_page ?? requestOptions.value.page)
const lastPage = computed(() => data.value?.meta.last_page ?? 1)
const totalProducts = computed(() => data.value?.meta.total ?? 0)
const isRefreshing = computed(() => pending.value && hasData.value)
const visiblePages = computed<(number | string)[]>(() => {
  const total = lastPage.value
  const current = currentPage.value

  if (total <= 7) {
    return Array.from({ length: total }, (_, index) => index + 1)
  }

  const pages = new Set<number>([1, total, current - 1, current, current + 1])

  if (current <= 3) {
    pages.add(2)
    pages.add(3)
    pages.add(4)
  }

  if (current >= total - 2) {
    pages.add(total - 1)
    pages.add(total - 2)
    pages.add(total - 3)
  }

  const orderedPages = [...pages]
    .filter(page => page >= 1 && page <= total)
    .sort((left, right) => left - right)

  return orderedPages.reduce<(number | string)[]>((items, page, index) => {
    const previous = orderedPages[index - 1]

    if (previous && page - previous > 1) {
      items.push(`ellipsis-${previous}-${page}`)
    }

    items.push(page)
    return items
  }, [])
})

const activeFilterChips = computed<ActiveFilterChip[]>(() => {
  const chips: ActiveFilterChip[] = []
  const facets = data.value?.facets

  for (const handle of selected.value.availability) {
    const label = facets?.availability.find(item => item.handle === handle)?.name ?? handle
    chips.push({
      id: `availability-${handle}`,
      key: 'availability',
      label,
      type: 'list',
      value: handle,
    })
  }

  for (const slug of selected.value.brands) {
    const brand = facets?.brands.find(item => item.slug === slug)
    chips.push({
      id: `brands-${slug}`,
      key: 'brands',
      label: brand ? displayBrandName(brand.slug, brand.name) : slug,
      type: 'list',
      value: slug,
    })
  }

  for (const slug of selected.value.collections) {
    const collection = facets?.collections.find(item => item.slug === slug)
    chips.push({
      id: `collections-${slug}`,
      key: 'collections',
      label: collection?.name ?? slug,
      type: 'list',
      value: slug,
    })
  }

  for (const handle of selected.value.badges) {
    const badge = facets?.badges.find(item => item.handle === handle)
    chips.push({
      id: `badges-${handle}`,
      key: 'badges',
      label: badge?.name ?? handle,
      type: 'list',
      value: handle,
    })
  }

  for (const [groupHandle, values] of Object.entries(selected.value.filters)) {
    const group = facets?.filters.find(item => item.handle === groupHandle)

    for (const valueHandle of values) {
      const value = group?.values.find(item => item.handle === valueHandle)
      const valueLabel = value ? displayValueName(value.handle, value.name) : valueHandle
      const groupLabel = group ? displayGroupName(group.handle, group.name) : groupHandle

      chips.push({
        id: `filter-${groupHandle}-${valueHandle}`,
        key: `f_${groupHandle}`,
        label: `${groupLabel}: ${valueLabel}`,
        type: 'list',
        value: valueHandle,
      })
    }
  }

  if (selected.value.minPrice !== null || selected.value.maxPrice !== null) {
    let label = 'Cena'

    if (selected.value.minPrice !== null && selected.value.maxPrice !== null) {
      label = `${selected.value.minPrice}–${selected.value.maxPrice} Kč`
    } else if (selected.value.minPrice !== null) {
      label = `Od ${selected.value.minPrice} Kč`
    } else if (selected.value.maxPrice !== null) {
      label = `Do ${selected.value.maxPrice} Kč`
    }

    chips.push({
      id: 'price-range',
      label,
      type: 'price',
    })
  }

  return chips
})

const hasActiveFilters = computed(() => activeFilterChips.value.length > 0)

watch(
  () => JSON.stringify({
    availability: selected.value.availability,
    brands: selected.value.brands,
    collections: selected.value.collections,
    badges: selected.value.badges,
    filters: selected.value.filters,
    minPrice: selected.value.minPrice,
    maxPrice: selected.value.maxPrice,
    sort: selected.value.sort,
  }),
  () => {
    if (!import.meta.client) {
      return
    }

    productsSection.value?.scrollIntoView({
      behavior: 'smooth',
      block: 'start',
    })
  },
)

useStorefrontSeo({
  title: 'E-shop',
  description: 'Kurátorovaný výběr domácí péče s filtrováním podle značky, produktové řady, účinku i typu produktu.',
})

async function applyListingQuery(nextQuery: Record<string, string | string[]>, replace = true) {
  if (replace) {
    await router.replace({ query: nextQuery })
    return
  }

  await router.push({ query: nextQuery })
}

async function goToPage(page: number) {
  if (page < 1 || page > lastPage.value || page === currentPage.value) {
    return
  }

  await applyListingQuery({
    ...route.query,
    page: String(page),
  }, false)

  if (import.meta.client) {
    productsSection.value?.scrollIntoView({
      behavior: 'smooth',
      block: 'start',
    })
  }
}

async function updateSort(sort: SortValue) {
  if (sort === selected.value.sort) {
    return
  }

  const nextQuery = {
    ...route.query,
  } as Record<string, string | string[]>

  delete nextQuery.page

  if (sort === 'recommended') {
    delete nextQuery.sort
  } else {
    nextQuery.sort = sort
  }

  await applyListingQuery(nextQuery)
}

async function removeActiveFilter(chip: ActiveFilterChip) {
  const nextQuery = {
    ...route.query,
  } as Record<string, string | string[]>

  delete nextQuery.page

  if (chip.type === 'price') {
    delete nextQuery.price_min
    delete nextQuery.price_max
    await applyListingQuery(nextQuery)
    return
  }

  if (!chip.key || !chip.value) {
    return
  }

  const remaining = parseQueryList(nextQuery[chip.key] as string | string[] | undefined)
    .filter(value => value !== chip.value)

  if (remaining.length === 0) {
    delete nextQuery[chip.key]
  } else {
    nextQuery[chip.key] = remaining.join(',')
  }

  await applyListingQuery(nextQuery)
}

async function clearAllFilters() {
  const nextQuery = {
    ...route.query,
  } as Record<string, string | string[]>

  delete nextQuery.page
  delete nextQuery.availability
  delete nextQuery.brands
  delete nextQuery.collections
  delete nextQuery.badges
  delete nextQuery.price_min
  delete nextQuery.price_max

  Object.keys(nextQuery)
    .filter(key => key.startsWith('f_'))
    .forEach((key) => {
      delete nextQuery[key]
    })

  await applyListingQuery(nextQuery)
}
</script>

<template>
  <article>
    <section class="service-hero shop-hero">
      <div class="container service-hero__inner">
        <span class="eyebrow eyebrow--center">Domácí péče</span>
        <h1 class="display-title service-hero__title">
          Rituál, který <em class="italic-accent">pokračuje doma</em>
        </h1>
        <p class="service-hero__tagline">
          Kurátorovaný výběr kosmetiky, kterou sama používám v&nbsp;salonu —
          pro pleť, obočí i&nbsp;každodenní péči, jež navazuje
          na&nbsp;proceduru a&nbsp;prodlužuje její účinek.
        </p>
      </div>
    </section>

    <section class="section">
      <div class="container shop-layout">
        <ShopProductFilters
          :facets="data?.facets ?? { availability: [], badges: [], brands: [], collections: [], filters: [], price_range: { min: null, max: null } }"
          :has-active-filters="hasActiveFilters"
          :selected="selected"
          @clear-all="clearAllFilters"
        />

        <div ref="productsSection" class="shop-content" :aria-busy="pending ? 'true' : 'false'">
          <StoreModeNotice />

          <div class="shop-content__header">
            <span v-if="isRefreshing" class="shop-content__status">Aktualizuji…</span>

            <p v-if="hasProducts" class="shop-content__meta">
              <span v-if="lastPage > 1">Strana {{ currentPage }} z {{ lastPage }}</span>
              <span v-if="lastPage > 1" class="shop-content__meta-sep" aria-hidden="true">·</span>
              <span>{{ totalProducts }} {{ totalProducts === 1 ? 'produkt' : (totalProducts >= 2 && totalProducts <= 4 ? 'produkty' : 'produktů') }}</span>
            </p>

            <label class="shop-toolbar__sort">
              <span>Řazení</span>
              <select :value="selected.sort" @change="updateSort(($event.target as HTMLSelectElement).value as SortValue)">
                <option v-for="option in sortOptions" :key="option.value" :value="option.value">
                  {{ option.label }}
                </option>
              </select>
            </label>
          </div>

          <div v-if="hasActiveFilters" class="shop-active">
            <div class="shop-active__chips">
              <button
                v-for="chip in activeFilterChips"
                :key="chip.id"
                class="shop-chip"
                type="button"
                @click="removeActiveFilter(chip)"
              >
                <span>{{ chip.label }}</span>
                <span aria-hidden="true">×</span>
              </button>

              <button class="shop-active__clear" type="button" @click="clearAllFilters">
                Smazat vše
              </button>
            </div>
          </div>

          <div v-if="pending && !hasData" class="surface-card empty-state">
            Načítám produkty…
          </div>

          <div v-else-if="error" class="surface-card empty-state">
            Nepodařilo se načíst produkty.
          </div>

          <div v-else-if="!hasProducts" class="surface-card empty-state">
            Pro zvolený filtr teď nemáme žádný produkt.
          </div>

          <div v-else class="shop-results">
            <Transition name="listing-fade">
              <div v-if="isRefreshing" class="shop-results__veil">
                <span>Aktualizuji produkty</span>
              </div>
            </Transition>

            <div class="product-grid">
              <ShopProductCard
                v-for="product in data?.data ?? []"
                :key="product.id"
                :mode="settings.catalogue.mode"
                :product="product"
              />
            </div>
          </div>

          <nav v-if="lastPage > 1" class="pagination" aria-label="Stránkování produktů">
            <button
              :disabled="currentPage <= 1"
              class="pagination__nav"
              type="button"
              aria-label="Předchozí stránka"
              @click="goToPage(currentPage - 1)"
            >
              <span aria-hidden="true">←</span>
            </button>

            <div class="pagination__pages">
              <template v-for="item in visiblePages" :key="item">
                <span v-if="typeof item !== 'number'" class="pagination__ellipsis" aria-hidden="true">…</span>
                <button
                  v-else
                  :aria-current="item === currentPage ? 'page' : undefined"
                  :class="{ 'is-active': item === currentPage }"
                  class="pagination__page"
                  type="button"
                  @click="goToPage(item)"
                >
                  {{ item }}
                </button>
              </template>
            </div>

            <button
              :disabled="currentPage >= lastPage"
              class="pagination__nav"
              type="button"
              aria-label="Další stránka"
              @click="goToPage(currentPage + 1)"
            >
              <span aria-hidden="true">→</span>
            </button>
          </nav>
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.shop-hero {
  padding: 5rem 0 1.5rem;
}

.section {
  padding-top: 3.5rem;
}

.shop-layout {
  display: grid;
  grid-template-columns: minmax(15.5rem, 17rem) minmax(0, 1fr);
  gap: 1.4rem;
  align-items: start;
}

.shop-content {
  display: grid;
  gap: 1.1rem;
  scroll-margin-top: 6.5rem;
}

.shop-content__header {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 1rem;
  padding: 0.35rem 0 0.15rem;
}

.shop-content__status {
  margin-right: auto;
  font-size: 0.78rem;
  letter-spacing: 0.02em;
  color: var(--color-accent-deep);
}

.shop-content__meta {
  margin: 0 auto 0 0;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--color-muted);
  font-size: 0.78rem;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}

.shop-content__meta-sep {
  color: rgba(45, 36, 29, 0.28);
}

.shop-toolbar__sort {
  display: inline-flex;
  align-items: center;
  gap: 0.65rem;
}

.shop-toolbar__sort span {
  color: var(--color-muted);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}

.shop-toolbar__sort select {
  min-width: 11rem;
  min-height: 2.4rem;
  padding: 0 0.9rem;
  border: none;
  border-bottom: 1px solid rgba(45, 36, 29, 0.16);
  border-radius: 0;
  background: transparent;
  color: var(--color-ink);
  font-weight: 600;
}

.shop-active {
  padding: 0.25rem 0;
}

.shop-active__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  align-items: center;
}

.shop-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.3rem 0.7rem;
  border: 1px solid rgba(45, 36, 29, 0.14);
  border-radius: 999px;
  background: transparent;
  color: var(--color-ink);
  font-size: 0.82rem;
  font-weight: 500;
  cursor: pointer;
  transition: border-color 0.18s ease, background-color 0.18s ease, color 0.18s ease;
}

.shop-chip:hover {
  border-color: rgba(181, 155, 87, 0.45);
  background: rgba(255, 249, 241, 0.7);
  color: var(--color-accent-deep);
}

.shop-active__clear {
  border: none;
  background: transparent;
  color: var(--color-muted);
  font-size: 0.78rem;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-decoration: underline;
  text-underline-offset: 3px;
  cursor: pointer;
  padding: 0.3rem 0.4rem;
  margin-left: 0.25rem;
}

.shop-active__clear:hover {
  color: var(--color-accent-deep);
}

.shop-results {
  position: relative;
  min-height: 22rem;
}

.shop-results__veil {
  position: absolute;
  inset: 0;
  z-index: 2;
  display: grid;
  place-items: start center;
  padding-top: 1rem;
  pointer-events: none;
  background:
    linear-gradient(180deg, rgba(247, 242, 235, 0.84) 0%, rgba(247, 242, 235, 0.32) 18%, rgba(247, 242, 235, 0) 42%);
}

.shop-results__veil span {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.58rem 0.95rem;
  border-radius: 999px;
  background: rgba(255, 252, 248, 0.92);
  border: 1px solid rgba(181, 155, 87, 0.24);
  color: var(--color-accent-deep);
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  box-shadow: 0 16px 30px rgba(45, 36, 29, 0.08);
}

.product-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  column-gap: 1.4rem;
  row-gap: 1.6rem;
}

.empty-state {
  padding: 2rem;
  color: var(--color-muted);
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding-top: 1.5rem;
  margin-top: 0.5rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.pagination__pages {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.4rem;
}

.pagination__page,
.pagination__nav,
.pagination__ellipsis {
  min-width: 3rem;
  min-height: 3rem;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.45rem;
  font-weight: 600;
  line-height: 1;
  padding: 0;
}

.pagination__page,
.pagination__nav {
  border: 1px solid rgba(45, 36, 29, 0.16);
  background: #fff;
  color: var(--color-ink);
  cursor: pointer;
  transition: transform 0.2s ease, border-color 0.2s ease, color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
}

.pagination__page:hover:not(.is-active),
.pagination__nav:not(:disabled):hover {
  background: var(--color-ink);
  border-color: var(--color-ink);
  color: #fff;
  transform: translateY(-1px);
  box-shadow: 0 12px 22px rgba(45, 36, 29, 0.18);
}

.pagination__page.is-active {
  background: var(--color-accent);
  border-color: var(--color-accent);
  color: #fff;
  box-shadow: 0 14px 26px rgba(181, 155, 87, 0.28);
  cursor: default;
}

.pagination__nav {
  font-family: system-ui, sans-serif;
  font-size: 1.25rem;
  font-weight: 400;
}

.pagination__nav > span {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transform: translateY(-1px);
}

.pagination__nav:disabled {
  opacity: 0.32;
  cursor: not-allowed;
  background: transparent;
}

.pagination__ellipsis {
  color: var(--color-muted);
  min-width: 1.5rem;
  letter-spacing: 0.1em;
}

.listing-fade-enter-active,
.listing-fade-leave-active {
  transition: opacity 0.22s ease;
}

.listing-fade-enter-from,
.listing-fade-leave-to {
  opacity: 0;
}

@media (max-width: 1120px) {
  .shop-layout {
    grid-template-columns: minmax(14.5rem, 16rem) minmax(0, 1fr);
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 900px) {
  .shop-layout {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 560px) {
  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 0.75rem;
    row-gap: 1rem;
  }

  .pagination {
    gap: 0.35rem;
  }

  .pagination__page,
  .pagination__nav,
  .pagination__ellipsis {
    min-width: 2.6rem;
    min-height: 2.6rem;
    font-size: 1.25rem;
  }

  .shop-content__header {
    flex-direction: column;
    align-items: stretch;
    gap: 0.8rem;
  }

  .shop-toolbar__sort select {
    min-width: 0;
    width: 100%;
  }
}
</style>
