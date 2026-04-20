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
const isSubmitting = ref(false)

function nextValues(current: string[], handle: string) {
  return current.includes(handle)
    ? current.filter(item => item !== handle)
    : [...current, handle]
}

function isDisabled(count: number, checked: boolean) {
  return count === 0 && !checked
}

async function applyQuery(nextQuery: Record<string, string | string[]>) {
  if (isSubmitting.value) {
    return
  }

  isSubmitting.value = true

  try {
    await router.replace({ query: nextQuery })
  } finally {
    isSubmitting.value = false
  }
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

  await applyQuery(nextQuery)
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

  await applyQuery(nextQuery)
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

  await applyQuery(nextQuery)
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
  <aside class="filters surface-card" :aria-busy="isSubmitting ? 'true' : 'false'">
    <div class="filters__header">
      <span class="eyebrow">Výběr</span>
      <h2 class="section-title filters__title">
        Filtry
      </h2>
      <p v-if="isSubmitting" class="filters__status">
        Upravuji výpis…
      </p>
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
      <label
        v-for="item in facets.availability"
        :key="item.handle"
        :class="{ 'is-disabled': isDisabled(item.count, selected.availability.includes(item.handle)), 'is-selected': selected.availability.includes(item.handle) }"
        class="filters__option"
      >
        <input
          :checked="selected.availability.includes(item.handle)"
          :disabled="isDisabled(item.count, selected.availability.includes(item.handle))"
          type="checkbox"
          @change="toggleAvailability(item.handle)"
        >
        <span aria-hidden="true" class="filters__checkbox" />
        <span class="filters__option-label">{{ item.name }}</span>
        <small class="filters__count">{{ item.count }}</small>
      </label>
    </details>

    <details v-if="facets.brands.length" class="filters__group" open>
      <summary>Značky</summary>
      <label
        v-for="brand in facets.brands"
        :key="brand.slug"
        :class="{ 'is-disabled': isDisabled(brand.count, selected.brands.includes(brand.slug)), 'is-selected': selected.brands.includes(brand.slug) }"
        class="filters__option"
      >
        <input
          :checked="selected.brands.includes(brand.slug)"
          :disabled="isDisabled(brand.count, selected.brands.includes(brand.slug))"
          type="checkbox"
          @change="toggleBrand(brand.slug)"
        >
        <span aria-hidden="true" class="filters__checkbox" />
        <span class="filters__option-label">{{ displayBrandName(brand.slug, brand.name) }}</span>
        <small class="filters__count">{{ brand.count }}</small>
      </label>
    </details>

    <details v-if="facets.collections.length" class="filters__group" open>
      <summary>Produktové řady</summary>
      <label
        v-for="collection in facets.collections"
        :key="collection.slug"
        :class="{ 'is-disabled': isDisabled(collection.count, selected.collections.includes(collection.slug)), 'is-selected': selected.collections.includes(collection.slug) }"
        class="filters__option"
      >
        <input
          :checked="selected.collections.includes(collection.slug)"
          :disabled="isDisabled(collection.count, selected.collections.includes(collection.slug))"
          type="checkbox"
          @change="toggleCollection(collection.slug)"
        >
        <span aria-hidden="true" class="filters__checkbox" />
        <span class="filters__option-label">{{ collection.name }}</span>
        <small class="filters__count">{{ collection.count }}</small>
      </label>
    </details>

    <details v-if="facets.badges.length" class="filters__group">
      <summary>Štítky</summary>
      <label
        v-for="badge in facets.badges"
        :key="badge.handle"
        :class="{ 'is-disabled': isDisabled(badge.count, selected.badges.includes(badge.handle)), 'is-selected': selected.badges.includes(badge.handle) }"
        class="filters__option"
      >
        <input
          :checked="selected.badges.includes(badge.handle)"
          :disabled="isDisabled(badge.count, selected.badges.includes(badge.handle))"
          type="checkbox"
          @change="toggleBadge(badge.handle)"
        >
        <span aria-hidden="true" class="filters__checkbox" />
        <span class="filters__option-label">{{ badge.name }}</span>
        <small class="filters__count">{{ badge.count }}</small>
      </label>
    </details>

    <details v-for="group in facets.filters" :key="group.handle" class="filters__group" open>
      <summary>{{ displayGroupName(group.handle, group.name) }}</summary>
      <label
        v-for="value in group.values"
        :key="value.handle"
        :class="{ 'is-disabled': isDisabled(value.count, (selected.filters[group.handle] ?? []).includes(value.handle)), 'is-selected': (selected.filters[group.handle] ?? []).includes(value.handle) }"
        class="filters__option"
      >
        <input
          :checked="(selected.filters[group.handle] ?? []).includes(value.handle)"
          :disabled="isDisabled(value.count, (selected.filters[group.handle] ?? []).includes(value.handle))"
          type="checkbox"
          @change="toggleFilter(group.handle, value.handle)"
        >
        <span aria-hidden="true" class="filters__checkbox" />
        <span class="filters__option-label">{{ displayValueName(value.handle, value.name) }}</span>
        <small class="filters__count">{{ value.count }}</small>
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

.filters__status {
  margin-top: 0.75rem;
  color: var(--color-muted);
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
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
  content: '-';
}

.filters__option {
  position: relative;
  display: grid;
  grid-template-columns: auto auto 1fr auto;
  gap: 0.7rem;
  align-items: center;
  padding: 0.65rem 0.15rem;
  color: var(--color-muted);
  cursor: pointer;
  transition: opacity 0.18s ease, color 0.18s ease;
}

.filters__option:hover:not(.is-disabled) {
  color: var(--color-ink);
}

.filters__option input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.filters__checkbox {
  position: relative;
  width: 1.15rem;
  height: 1.15rem;
  border-radius: 0.34rem;
  border: 1px solid rgba(45, 36, 29, 0.18);
  background: rgba(255, 255, 255, 0.82);
  box-shadow: 0 8px 16px rgba(45, 36, 29, 0.04);
  transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
}

.filters__checkbox::after {
  content: '';
  position: absolute;
  top: 0.12rem;
  left: 0.35rem;
  width: 0.24rem;
  height: 0.54rem;
  border-right: 2px solid #fff;
  border-bottom: 2px solid #fff;
  opacity: 0;
  transform: rotate(45deg) scale(0.72);
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.filters__option-label {
  min-width: 0;
}

.filters__option.is-selected {
  color: var(--color-ink);
}

.filters__option.is-selected .filters__checkbox {
  border-color: rgba(181, 155, 87, 0.95);
  background: rgba(181, 155, 87, 0.95);
  box-shadow: 0 0 0 4px rgba(181, 155, 87, 0.12);
}

.filters__option.is-selected .filters__checkbox::after {
  opacity: 1;
  transform: rotate(45deg) scale(1);
}

.filters__option.is-disabled {
  opacity: 0.46;
  cursor: not-allowed;
}

.filters__count {
  min-width: 2.1rem;
  padding: 0.18rem 0.55rem;
  border-radius: 999px;
  background: rgba(181, 155, 87, 0.12);
  color: var(--color-accent-deep);
  font-weight: 800;
  text-align: center;
}

.filters__option.is-selected .filters__count {
  background: rgba(181, 155, 87, 0.18);
}

.filters__option.is-disabled .filters__count {
  background: rgba(45, 36, 29, 0.07);
  color: rgba(45, 36, 29, 0.55);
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
