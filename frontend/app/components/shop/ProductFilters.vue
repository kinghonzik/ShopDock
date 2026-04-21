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
  hasActiveFilters: boolean
}>()

const emit = defineEmits<{
  'clear-all': []
}>()

const route = useRoute()
const router = useRouter()
const isSubmitting = ref(false)
const isCollapsed = ref(false)

onMounted(() => {
  if (window.matchMedia('(max-width: 900px)').matches) {
    isCollapsed.value = true
  }
})

const stablePriceBounds = ref<{ min: number, max: number } | null>(null)

const priceBounds = computed(() => {
  if (stablePriceBounds.value) {
    return stablePriceBounds.value
  }

  return {
    min: props.facets.price_range.min ?? 0,
    max: props.facets.price_range.max ?? 2000,
  }
})

watch(
  () => [props.facets.price_range.min, props.facets.price_range.max] as const,
  ([rawMin, rawMax]) => {
    if (rawMin === null && rawMax === null) {
      return
    }

    const nextMin = rawMin ?? 0
    const nextMax = rawMax ?? 2000

    if (!stablePriceBounds.value) {
      stablePriceBounds.value = { min: nextMin, max: nextMax }
      return
    }

    stablePriceBounds.value = {
      min: Math.min(stablePriceBounds.value.min, nextMin),
      max: Math.max(stablePriceBounds.value.max, nextMax),
    }
  },
  { immediate: true },
)

const minSlider = ref<number>(0)
const maxSlider = ref<number>(0)

const priceRangeStyle = computed(() => {
  const range = priceBounds.value.max - priceBounds.value.min

  if (range <= 0) {
    return { left: '0%', right: '0%' }
  }

  const leftPercent = ((minSlider.value - priceBounds.value.min) / range) * 100
  const rightPercent = ((priceBounds.value.max - maxSlider.value) / range) * 100

  return {
    left: `${leftPercent}%`,
    right: `${rightPercent}%`,
  }
})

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

  if (minSlider.value <= priceBounds.value.min) {
    delete nextQuery.price_min
  } else {
    nextQuery.price_min = String(minSlider.value)
  }

  if (maxSlider.value >= priceBounds.value.max) {
    delete nextQuery.price_max
  } else {
    nextQuery.price_max = String(maxSlider.value)
  }

  await applyQuery(nextQuery)
}

function onMinSliderInput(event: Event) {
  const target = event.target as HTMLInputElement
  const value = Number(target.value)

  if (!Number.isFinite(value)) {
    return
  }

  minSlider.value = Math.min(value, maxSlider.value)
}

function onMaxSliderInput(event: Event) {
  const target = event.target as HTMLInputElement
  const value = Number(target.value)

  if (!Number.isFinite(value)) {
    return
  }

  maxSlider.value = Math.max(value, minSlider.value)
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
  () => [props.selected.minPrice, props.selected.maxPrice, priceBounds.value.min, priceBounds.value.max] as const,
  ([minPrice, maxPrice, boundMin, boundMax]) => {
    minSlider.value = minPrice !== null ? minPrice : boundMin
    maxSlider.value = maxPrice !== null ? maxPrice : boundMax
  },
  { immediate: true },
)
</script>

<template>
  <aside class="filters" :class="{ 'is-collapsed': isCollapsed }" :aria-busy="isSubmitting ? 'true' : 'false'">
    <div class="filters__header">
      <button
        class="filters__toggle"
        type="button"
        :aria-expanded="!isCollapsed"
        @click="isCollapsed = !isCollapsed"
      >
        <h2 class="section-title filters__title">
          Filtry
        </h2>
        <span aria-hidden="true" class="filters__toggle-icon">{{ isCollapsed ? '+' : '−' }}</span>
      </button>
      <button
        v-if="hasActiveFilters"
        class="filters__clear"
        type="button"
        @click="emit('clear-all')"
      >
        Smazat vše
      </button>
      <p v-if="isSubmitting" class="filters__status">
        Upravuji výpis…
      </p>
    </div>

    <div v-show="!isCollapsed" class="filters__body">
    <details class="filters__group" open>
      <summary>Cena</summary>
      <div class="filters__price">
        <div class="filters__price-values">
          <span>{{ minSlider }} Kč</span>
          <span>{{ maxSlider }} Kč</span>
        </div>

        <div class="filters__slider">
          <div class="filters__slider-track" />
          <div class="filters__slider-range" :style="priceRangeStyle" />
          <input
            :max="priceBounds.max"
            :min="priceBounds.min"
            :value="minSlider"
            aria-label="Minimální cena"
            class="filters__slider-input"
            type="range"
            @input="onMinSliderInput"
            @change="updatePriceQuery"
          >
          <input
            :max="priceBounds.max"
            :min="priceBounds.min"
            :value="maxSlider"
            aria-label="Maximální cena"
            class="filters__slider-input"
            type="range"
            @input="onMaxSliderInput"
            @change="updatePriceQuery"
          >
        </div>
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
    </div>
  </aside>
</template>

<style scoped>
.filters {
  padding: 0.4rem 1.4rem 0.4rem 0;
  border-right: 1px solid rgba(45, 36, 29, 0.08);
}

.filters__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1.2rem;
}

.filters.is-collapsed .filters__header {
  margin-bottom: 0;
}

.filters__toggle {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0;
  border: none;
  background: transparent;
  color: inherit;
  cursor: pointer;
  text-align: left;
  transition: color 0.18s ease;
}

.filters__toggle:hover {
  color: var(--color-accent-deep);
}

.filters__toggle-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 1.4rem;
  height: 1.4rem;
  font-size: 1.3rem;
  font-weight: 400;
  line-height: 1;
  color: var(--color-muted);
  transition: color 0.18s ease;
}

.filters__toggle:hover .filters__toggle-icon {
  color: var(--color-accent-deep);
}

.filters__clear {
  border: none;
  background: transparent;
  color: var(--color-muted);
  font-size: 0.78rem;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-decoration: underline;
  text-underline-offset: 3px;
  cursor: pointer;
  padding: 0.3rem 0;
  transition: color 0.18s ease;
}

.filters__clear:hover {
  color: var(--color-accent-deep);
}

.filters__status {
  flex-basis: 100%;
  margin-top: 0.3rem;
  color: var(--color-accent-deep);
  font-size: 0.75rem;
  letter-spacing: 0.06em;
}

.filters__title {
  margin: 0;
  font-size: 1.65rem;
  line-height: 1;
}

.filters__group {
  border-top: 1px solid rgba(45, 36, 29, 0.08);
  padding: 0.9rem 0;
}

.filters__group:first-of-type {
  border-top: 0;
  padding-top: 0;
}

.filters__group summary {
  cursor: pointer;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--color-ink);
  list-style: none;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.25rem 0;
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
  gap: 0.6rem;
  align-items: center;
  padding: 0.45rem 0.1rem;
  color: var(--color-muted);
  font-size: 0.92rem;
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
  width: 1.4rem;
  height: 1.4rem;
  border-radius: 3px;
  border: 1.5px solid rgba(45, 36, 29, 0.28);
  background: #fff;
  transition: border-color 0.18s ease, background-color 0.18s ease;
}

.filters__option:hover:not(.is-disabled) .filters__checkbox {
  border-color: rgba(181, 155, 87, 0.65);
}

.filters__checkbox::after {
  content: '';
  position: absolute;
  top: 0.18rem;
  left: 0.44rem;
  width: 0.3rem;
  height: 0.66rem;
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
  color: var(--color-muted);
  font-size: 0.78rem;
  font-weight: 500;
  text-align: right;
  min-width: 1.6rem;
}

.filters__option.is-selected .filters__count {
  color: var(--color-accent-deep);
  font-weight: 700;
}

.filters__option.is-disabled .filters__count {
  color: rgba(45, 36, 29, 0.4);
}

.filters__price {
  margin-top: 1rem;
  display: grid;
  gap: 0.9rem;
}

.filters__price-values {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  color: var(--color-ink);
  font-weight: 700;
  font-size: 0.95rem;
}

.filters__slider {
  position: relative;
  height: 1.6rem;
  padding: 0 0.75rem;
}

.filters__slider-track {
  position: absolute;
  top: 50%;
  left: 0;
  right: 0;
  height: 3px;
  margin-top: -1.5px;
  background: rgba(45, 36, 29, 0.12);
  border-radius: 999px;
}

.filters__slider-range {
  position: absolute;
  top: 50%;
  height: 3px;
  margin-top: -1.5px;
  background: var(--color-accent-deep);
  border-radius: 999px;
  pointer-events: none;
}

.filters__slider-input {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 1.6rem;
  margin: 0;
  padding: 0;
  background: transparent;
  appearance: none;
  pointer-events: none;
}

.filters__slider-input::-webkit-slider-thumb {
  appearance: none;
  width: 1.3rem;
  height: 1.3rem;
  border-radius: 999px;
  background: #fff;
  border: 2px solid var(--color-accent-deep);
  box-shadow: 0 4px 10px rgba(45, 36, 29, 0.18);
  cursor: grab;
  pointer-events: auto;
  position: relative;
  z-index: 2;
}

.filters__slider-input::-webkit-slider-thumb:active {
  cursor: grabbing;
}

.filters__slider-input::-moz-range-thumb {
  width: 1.3rem;
  height: 1.3rem;
  border-radius: 999px;
  background: #fff;
  border: 2px solid var(--color-accent-deep);
  box-shadow: 0 4px 10px rgba(45, 36, 29, 0.18);
  cursor: grab;
  pointer-events: auto;
}

.filters__slider-input::-webkit-slider-runnable-track {
  background: transparent;
  height: 1.6rem;
}

.filters__slider-input::-moz-range-track {
  background: transparent;
  height: 1.6rem;
}

@media (max-width: 900px) {
  .filters {
    padding: 0 0 1.5rem;
    border-right: 0;
    border-bottom: 1px solid rgba(45, 36, 29, 0.08);
  }
}
</style>
