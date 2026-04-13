<script setup lang="ts">
import type { ProductListResponse } from '~/types/storefront'
import { displayBrandName, displayGroupName, displayValueName } from '~/utils/storefrontDisplay'

const props = defineProps<{
  facets: ProductListResponse['facets']
  selected: {
    availability: string[]
    brands: string[]
    collections: string[]
    badges: string[]
    filters: Record<string, string[]>
    maxPrice: number | null
    minPrice: number | null
  }
}>()

const route = useRoute()
const router = useRouter()
const minPriceInput = ref('')
const maxPriceInput = ref('')

function nextValues(current: string[], handle: string) {
  return current.includes(handle)
    ? current.filter(item => item !== handle)
    : [...current, handle]
}

async function updateQuery(key: string, values: string[]) {
  const nextQuery = {
    ...route.query,
  } as Record<string, string | string[]>

  delete nextQuery.page

  if (values.length === 0) {
    delete nextQuery[key]
  } else {
    nextQuery[key] = values.join(',')
  }

  await router.push({ query: nextQuery })
}

async function updatePriceQuery() {
  const nextQuery = {
    ...route.query,
  } as Record<string, string | string[]>

  delete nextQuery.page

  if (minPriceInput.value.trim() === '') {
    delete nextQuery.price_min
  } else {
    nextQuery.price_min = minPriceInput.value.trim()
  }

  if (maxPriceInput.value.trim() === '') {
    delete nextQuery.price_max
  } else {
    nextQuery.price_max = maxPriceInput.value.trim()
  }

  await router.push({ query: nextQuery })
}

async function clearPriceQuery() {
  minPriceInput.value = ''
  maxPriceInput.value = ''

  const nextQuery = {
    ...route.query,
  } as Record<string, string | string[]>

  delete nextQuery.page
  delete nextQuery.price_min
  delete nextQuery.price_max

  await router.push({ query: nextQuery })
}

function toggleAvailability(handle: string) {
  return updateQuery('availability', nextValues(props.selected.availability, handle))
}

function toggleBrand(handle: string) {
  return updateQuery('brands', nextValues(props.selected.brands, handle))
}

function toggleCollection(handle: string) {
  return updateQuery('collections', nextValues(props.selected.collections, handle))
}

function toggleBadge(handle: string) {
  return updateQuery('badges', nextValues(props.selected.badges, handle))
}

function toggleFilter(groupHandle: string, valueHandle: string) {
  const current = props.selected.filters[groupHandle] ?? []
  return updateQuery(`f_${groupHandle}`, nextValues(current, valueHandle))
}

watch(
  () => [props.selected.minPrice, props.selected.maxPrice],
  ([minPrice, maxPrice]) => {
    minPriceInput.value = minPrice !== null ? String(minPrice) : ''
    maxPriceInput.value = maxPrice !== null ? String(maxPrice) : ''
  },
  { immediate: true },
)
</script>

<template>
  <aside class="filters surface-card">
    <div class="filters__header">
      <span class="eyebrow">Výběr</span>
      <h2 class="section-title filters__title">
        Filtry
      </h2>
    </div>

    <details class="filters__group" open>
      <summary>Cena</summary>
      <div class="filters__price-grid">
        <label class="filters__field">
          <span>Od</span>
          <input
            v-model="minPriceInput"
            :placeholder="facets.price_range.min !== null ? String(facets.price_range.min) : '0'"
            inputmode="numeric"
            min="0"
            type="number"
          >
        </label>
        <label class="filters__field">
          <span>Do</span>
          <input
            v-model="maxPriceInput"
            :placeholder="facets.price_range.max !== null ? String(facets.price_range.max) : '0'"
            inputmode="numeric"
            min="0"
            type="number"
          >
        </label>
      </div>
      <div class="filters__actions">
        <button class="pill-button filters__button" type="button" @click="updatePriceQuery">
          Použít
        </button>
        <button class="ghost-button filters__button" type="button" @click="clearPriceQuery">
          Smazat
        </button>
      </div>
    </details>

    <details v-if="facets.availability.length" class="filters__group" open>
      <summary>Dostupnost</summary>
      <label v-for="item in facets.availability" :key="item.handle" class="filters__option">
        <input :checked="selected.availability.includes(item.handle)" type="checkbox" @change="toggleAvailability(item.handle)">
        <span>{{ item.name }}</span>
        <small>{{ item.count }}</small>
      </label>
    </details>

    <details v-if="facets.brands.length" class="filters__group" open>
      <summary>Značky</summary>
      <label v-for="brand in facets.brands" :key="brand.slug" class="filters__option">
        <input :checked="selected.brands.includes(brand.slug)" type="checkbox" @change="toggleBrand(brand.slug)">
        <span>{{ displayBrandName(brand.slug, brand.name) }}</span>
        <small>{{ brand.count }}</small>
      </label>
    </details>

    <details v-if="facets.collections.length" class="filters__group" open>
      <summary>Produktové řady</summary>
      <label v-for="collection in facets.collections" :key="collection.slug" class="filters__option">
        <input :checked="selected.collections.includes(collection.slug)" type="checkbox" @change="toggleCollection(collection.slug)">
        <span>{{ collection.name }}</span>
        <small>{{ collection.count }}</small>
      </label>
    </details>

    <details v-if="facets.badges.length" class="filters__group">
      <summary>Štítky</summary>
      <label v-for="badge in facets.badges" :key="badge.handle" class="filters__option">
        <input :checked="selected.badges.includes(badge.handle)" type="checkbox" @change="toggleBadge(badge.handle)">
        <span>{{ badge.name }}</span>
        <small>{{ badge.count }}</small>
      </label>
    </details>

    <details v-for="group in facets.filters" :key="group.handle" class="filters__group" open>
      <summary>{{ displayGroupName(group.handle, group.name) }}</summary>
      <label v-for="value in group.values" :key="value.handle" class="filters__option">
        <input
          :checked="(selected.filters[group.handle] ?? []).includes(value.handle)"
          type="checkbox"
          @change="toggleFilter(group.handle, value.handle)"
        >
        <span>{{ displayValueName(value.handle, value.name) }}</span>
        <small>{{ value.count }}</small>
      </label>
    </details>
  </aside>
</template>

<style scoped>
.filters {
  padding: 1.15rem 1.05rem;
  position: sticky;
  top: 6.4rem;
}

.filters__header {
  margin-bottom: 1rem;
}

.filters__title {
  margin-top: 0.7rem;
  font-size: 2.3rem;
}

.filters__group {
  border-top: 1px solid var(--color-line);
  padding: 1rem 0;
}

.filters__group:first-of-type {
  border-top: 0;
  padding-top: 0;
}

.filters__group summary {
  cursor: pointer;
  font-weight: 800;
  list-style: none;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.filters__group summary::-webkit-details-marker {
  display: none;
}

.filters__group summary::after {
  content: '+';
  color: var(--color-muted);
  font-size: 1.2rem;
  line-height: 1;
}

.filters__group[open] summary::after {
  content: '−';
}

.filters__option {
  display: grid;
  grid-template-columns: auto 1fr auto;
  gap: 0.7rem;
  align-items: center;
  padding: 0.55rem 0;
  color: var(--color-muted);
}

.filters__option small {
  color: var(--color-accent-deep);
  font-weight: 800;
}

.filters__price-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.75rem;
  margin-top: 0.95rem;
}

.filters__field {
  display: grid;
  gap: 0.35rem;
}

.filters__field span {
  color: var(--color-muted);
  font-size: 0.82rem;
  font-weight: 700;
}

.filters__field input {
  width: 100%;
  min-height: 2.9rem;
  border: 1px solid var(--color-line);
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.72);
  padding: 0 0.85rem;
  color: var(--color-ink);
}

.filters__actions {
  display: flex;
  gap: 0.65rem;
  margin-top: 0.85rem;
}

.filters__button {
  min-height: 2.8rem;
  flex: 1;
}

@media (max-width: 900px) {
  .filters {
    position: static;
  }
}
</style>
