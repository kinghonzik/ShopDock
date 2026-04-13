<script setup lang="ts">
import type { ProductListResponse } from '~/types/storefront'

const route = useRoute()
const router = useRouter()
const api = useStorefrontApi()
const { data: settings } = await useStorefrontSettings()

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
  }
})

const requestOptions = computed(() => ({
  page: Number(route.query.page || 1),
  perPage: 12,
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

useSeoMeta({
  title: 'E-shop',
  description: 'Kurátorovaný výběr domácí péče s filtrováním podle značky, produktové řady, účinku i typu produktu.',
})

async function goToPage(page: number) {
  await router.push({
    query: {
      ...route.query,
      page: String(page),
    },
  })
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

        <div class="shop-content">
          <StoreModeNotice />

          <div class="shop-content__header">
            <div>
              <span class="eyebrow">Výpis</span>
              <h2 class="section-title">
                {{ data?.meta.total ?? 0 }} produktů
              </h2>
            </div>
          </div>

          <div v-if="pending" class="surface-card empty-state">
            Načítám produkty…
          </div>

          <div v-else-if="error" class="surface-card empty-state">
            Nepodařilo se načíst produkty.
          </div>

          <div v-else-if="!(data?.data.length)" class="surface-card empty-state">
            Pro zvolený filtr teď nemáme žádný produkt.
          </div>

          <div v-else class="product-grid">
            <ShopProductCard
              v-for="product in data.data"
              :key="product.id"
              :mode="settings.catalogue.mode"
              :product="product"
            />
          </div>

          <div v-if="(data?.meta.last_page ?? 1) > 1" class="pagination">
            <button
              :disabled="(data?.meta.current_page ?? 1) <= 1"
              class="ghost-button"
              type="button"
              @click="goToPage((data?.meta.current_page ?? 1) - 1)"
            >
              Předchozí
            </button>
            <span class="meta-text">
              Strana {{ data?.meta.current_page }} z {{ data?.meta.last_page }}
            </span>
            <button
              :disabled="(data?.meta.current_page ?? 1) >= (data?.meta.last_page ?? 1)"
              class="ghost-button"
              type="button"
              @click="goToPage((data?.meta.current_page ?? 1) + 1)"
            >
              Další
            </button>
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
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding-top: 0.5rem;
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

  .pagination,
  .shop-content__header {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
