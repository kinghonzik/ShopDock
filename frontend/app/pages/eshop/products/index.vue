<script setup lang="ts">
import type { ProductListResponse } from '~/types/storefront'
import { displayBrandName, displayGroupName, displayValueName } from '~/utils/storefrontDisplay'

const route = useRoute()
const router = useRouter()
const api = useStorefrontApi()
const { data: settings } = await useStorefrontSettings()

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
  perPage: 12,
  sort: selected.value.sort,
  availability: selected.value.availability,
  brands: selected.value.brands,
  collections: selected.value.collections,
  badges: selected.value.badges,
  filters: selected.value.filters,
  maxPrice: selected.value.maxPrice,
  minPrice: selected.value.minPrice,
}))

const { data, pending, error } = await useAsyncData<ProductListResponse>(
  'products-list',
  () => api.getProducts(requestOptions.value),
  {
    watch: [requestOptions],
  },
)

const productsSection = ref<HTMLElement | null>(null)
const hasData = computed(() => Boolean(data.value))
const hasProducts = computed(() => Boolean(data.value?.data.length))
const currentPage = computed(() => data.value?.meta.current_page ?? requestOptions.value.page)
const lastPage = computed(() => data.value?.meta.last_page ?? 1)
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

useSeoMeta({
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
    <section class="page-hero">
      <div class="container">
        <div class="page-hero__panel">
          <span class="eyebrow">E-shop</span>
          <h1 class="section-title">
            Domácí péče vybraná pro klidný každodenní rytmus
          </h1>
          <p class="lead" style="margin-top: 1rem; max-width: 42rem;">
            Najdete tu produkty pro obličej, obočí i doplňkovou péči, které navazují na salonní služby. Výpis je možné filtrovat podle značky, řady, účinku i typu produktu.
          </p>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container shop-layout">
        <ShopProductFilters
          :facets="data?.facets ?? { availability: [], badges: [], brands: [], collections: [], filters: [], price_range: { min: null, max: null } }"
          :selected="selected"
        />

        <div ref="productsSection" class="shop-content" :aria-busy="pending ? 'true' : 'false'">
          <StoreModeNotice />

          <div class="shop-content__header">
            <div>
              <span class="eyebrow">Výpis</span>
              <h2 class="section-title">
                {{ data?.meta.total ?? 0 }} produktů
              </h2>
            </div>

            <div class="shop-toolbar">
              <label class="shop-toolbar__sort">
                <span>Řazení</span>
                <select :value="selected.sort" @change="updateSort(($event.target as HTMLSelectElement).value as SortValue)">
                  <option v-for="option in sortOptions" :key="option.value" :value="option.value">
                    {{ option.label }}
                  </option>
                </select>
              </label>
              <p v-if="isRefreshing" class="meta-text shop-content__status">
                Aktualizuji výpis…
              </p>
            </div>
          </div>

          <div v-if="hasActiveFilters" class="shop-active surface-card">
            <div class="shop-active__header">
              <span class="eyebrow">Aktivní výběr</span>
              <button class="ghost-button shop-active__clear" type="button" @click="clearAllFilters">
                Smazat vše
              </button>
            </div>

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

          <div v-if="lastPage > 1" class="pagination">
            <button
              :disabled="currentPage <= 1"
              class="ghost-button pagination__edge"
              type="button"
              @click="goToPage(currentPage - 1)"
            >
              Předchozí
            </button>

            <div class="pagination__pages" aria-label="Stránkování produktů">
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

            <div class="pagination__summary">
              <span class="meta-text">
                Strana {{ currentPage }} z {{ lastPage }}
              </span>
              <button
                :disabled="currentPage >= lastPage"
                class="ghost-button pagination__edge"
                type="button"
                @click="goToPage(currentPage + 1)"
              >
                Další
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.shop-layout {
  display: grid;
  grid-template-columns: minmax(15.5rem, 17rem) minmax(0, 1fr);
  gap: 1.4rem;
  align-items: start;
}

.shop-content {
  display: grid;
  gap: 1.1rem;
}

.shop-content__header {
  display: flex;
  align-items: end;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.35rem 0 0.15rem;
}

.shop-toolbar {
  display: flex;
  align-items: end;
  gap: 1rem;
}

.shop-toolbar__sort {
  display: grid;
  gap: 0.4rem;
}

.shop-toolbar__sort span {
  color: var(--color-muted);
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.shop-toolbar__sort select {
  min-width: 14rem;
  min-height: 3rem;
  padding: 0 1rem;
  border: 1px solid var(--color-line);
  border-radius: 999px;
  background: rgba(255, 252, 248, 0.86);
  color: var(--color-ink);
}

.shop-content__status {
  white-space: nowrap;
}

.shop-active {
  display: grid;
  gap: 0.9rem;
  padding: 1rem 1.05rem;
}

.shop-active__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.shop-active__clear {
  min-height: 2.5rem;
}

.shop-active__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.55rem;
}

.shop-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  min-height: 2.5rem;
  padding: 0.45rem 0.9rem;
  border: 1px solid rgba(181, 155, 87, 0.22);
  border-radius: 999px;
  background: rgba(255, 252, 248, 0.88);
  color: var(--color-accent-deep);
  font-weight: 700;
  cursor: pointer;
  transition: transform 0.18s ease, border-color 0.18s ease, background-color 0.18s ease;
}

.shop-chip:hover {
  transform: translateY(-1px);
  border-color: rgba(181, 155, 87, 0.38);
  background: rgba(255, 249, 241, 0.96);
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
  gap: 1.2rem;
}

.empty-state {
  padding: 2rem;
  color: var(--color-muted);
}

.pagination {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  align-items: center;
  gap: 1rem;
  padding-top: 0.5rem;
}

.pagination__pages {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.45rem;
}

.pagination__page,
.pagination__ellipsis {
  min-width: 2.75rem;
  min-height: 2.75rem;
  border-radius: 999px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
}

.pagination__page {
  border: 1px solid rgba(45, 36, 29, 0.14);
  background: rgba(255, 252, 248, 0.82);
  color: var(--color-muted);
  cursor: pointer;
  transition: transform 0.18s ease, border-color 0.18s ease, color 0.18s ease, background-color 0.18s ease;
}

.pagination__page:hover {
  color: var(--color-ink);
  border-color: rgba(181, 155, 87, 0.32);
  transform: translateY(-1px);
}

.pagination__page.is-active {
  background: var(--color-accent);
  border-color: var(--color-accent);
  color: #fff;
  box-shadow: 0 14px 26px rgba(181, 155, 87, 0.24);
}

.pagination__page:disabled,
.pagination__edge:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.pagination__edge:not(:disabled) {
  cursor: pointer;
}

.pagination__ellipsis {
  color: var(--color-muted);
}

.pagination__summary {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 0.9rem;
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

@media (max-width: 720px) {
  .product-grid {
    grid-template-columns: 1fr;
  }

  .pagination {
    grid-template-columns: 1fr;
    align-items: stretch;
  }

  .shop-content__header,
  .pagination__summary,
  .shop-active__header,
  .shop-toolbar {
    display: flex;
    flex-direction: column;
    align-items: stretch;
  }

  .shop-toolbar__sort select {
    min-width: 0;
    width: 100%;
  }

  .pagination__pages {
    justify-content: flex-start;
  }
}
</style>
