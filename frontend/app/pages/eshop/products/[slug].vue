<script setup lang="ts">
import type { ProductDetail } from '~/types/storefront'
import { displayBrandName, displayGroupName, displayValueName } from '~/utils/storefrontDisplay'
import { stripHtml } from '~/utils/text'

const route = useRoute()
const api = useStorefrontApi()
const { data: settings } = await useStorefrontSettings()
const cartStore = useStorefrontCart()
const wishlist = useStorefrontWishlist()

const { data: product, error } = await useAsyncData(
  () => `product-${route.params.slug}`,
  () => api.getProduct(String(route.params.slug)),
)

const activeImage = ref<string | null>(null)
const selectedVariantId = ref<number | null>(null)
const quantity = ref(1)
const addToCartPending = ref(false)
const addToCartMessage = ref<string | null>(null)
const addToCartError = ref<string | null>(null)

onMounted(() => {
  wishlist.ensureLoaded()
})

const variants = computed(() => {
  if (product.value?.variants?.length) {
    return product.value.variants
  }

  return product.value?.primary_variant ? [product.value.primary_variant] : []
})

const brandName = computed(() => {
  return product.value?.brand?.name
    ? displayBrandName(product.value.brand.slug, product.value.brand.name)
    : null
})

const selectedVariant = computed(() => {
  if (!variants.value.length) {
    return null
  }

  return variants.value.find(variant => variant.id === selectedVariantId.value)
    || variants.value.find(variant => variant.id === product.value?.primary_variant?.id)
    || variants.value[0]
})

const selectedVariantLabel = computed(() => {
  if (!selectedVariant.value) {
    return null
  }

  const index = variants.value.findIndex(variant => variant.id === selectedVariant.value?.id)
  return getVariantLabel(selectedVariant.value, index >= 0 ? index : 0)
})

const stockLabel = computed(() => {
  switch (selectedVariant.value?.stock_status || product.value?.primary_variant?.stock_status) {
    case 'in_stock':
      return 'Skladem'
    case 'backorder':
      return 'Na objednání'
    case 'out_of_stock':
      return 'Nedostupné'
    default:
      return null
  }
})

const currentPrice = computed(() => {
  return selectedVariant.value?.price?.formatted || product.value?.primary_variant?.price?.formatted || 'Cena na dotaz'
})

const canAddToCart = computed(() => {
  return settings.value.catalogue.mode === 'shop'
    && Boolean(selectedVariant.value?.id)
    && Boolean(selectedVariant.value?.price)
    && selectedVariant.value?.stock_status !== 'out_of_stock'
})

const detailFacts = computed(() => {
  if (!product.value) {
    return []
  }

  const facts: Array<{ label: string; value: string }> = []

  if (brandName.value) {
    facts.push({ label: 'Značka', value: brandName.value })
  }

  if (product.value.collections.length) {
    facts.push({
      label: 'Produktové řady',
      value: product.value.collections.map(item => item.name).join(', '),
    })
  }

  return facts
})

const displayedFilters = computed(() => {
  return product.value?.filters.map(group => ({
    ...group,
    displayName: displayGroupName(group.handle, group.name),
    displayValues: group.values.map(value => displayValueName(value.handle, value.name)),
  })) ?? []
})

function getVariantLabel(variant: NonNullable<ProductDetail['variants']>[number], index: number) {
  const options = variant.options.filter(Boolean)

  if (options.length) {
    return options.join(' / ')
  }

  if (variant.option && variant.option !== variant.sku) {
    return variant.option
  }

  return `Varianta ${index + 1}`
}

function extractErrorMessage(error: any) {
  const validationMessage = error?.data?.errors

  if (validationMessage && typeof validationMessage === 'object') {
    const firstEntry = Object.values(validationMessage)[0]

    if (Array.isArray(firstEntry) && firstEntry[0]) {
      return String(firstEntry[0])
    }
  }

  return error?.data?.message || error?.message || 'Produkt se nepodařilo přidat do košíku.'
}

async function addToCart() {
  if (!selectedVariant.value?.id || !canAddToCart.value) {
    return
  }

  addToCartPending.value = true
  addToCartMessage.value = null
  addToCartError.value = null

  try {
    await cartStore.add(selectedVariant.value.id, Math.max(1, quantity.value || 1))
    addToCartMessage.value = 'Produkt byl přidán do košíku.'
  } catch (error: any) {
    addToCartError.value = extractErrorMessage(error)
  } finally {
    addToCartPending.value = false
  }
}

watchEffect(() => {
  const primary = product.value?.gallery?.find(image => image.is_primary) || product.value?.gallery?.[0]
  activeImage.value = primary?.large_url || primary?.url || product.value?.thumbnail_url || null
})

watchEffect(() => {
  const fallbackId = product.value?.primary_variant?.id || variants.value[0]?.id || null

  if (selectedVariantId.value === null || !variants.value.some(variant => variant.id === selectedVariantId.value)) {
    selectedVariantId.value = fallbackId
  }
})

watch(selectedVariantId, () => {
  addToCartMessage.value = null
  addToCartError.value = null
})

useSeoMeta({
  title: () => product.value?.seo.title || product.value?.name || settings.value.seo.default_title || 'Produkt',
  description: () => product.value?.seo.description || stripHtml(product.value?.short_description) || settings.value.seo.default_description || 'Detail produktu',
})
</script>

<template>
  <article v-if="product">
    <section class="page-hero detail-stage-wrap">
      <div class="container">
        <div class="surface-card detail-shell">
          <div class="detail-stage">
            <div class="detail-gallery">
              <div class="detail-gallery__frame">
                <img
                  :alt="product.name"
                  :src="activeImage || product.thumbnail_url || '/uvod-2.png'"
                  class="detail-gallery__main"
                >
              </div>

              <div v-if="product.gallery?.length && product.gallery.length > 1" class="detail-gallery__thumbs">
                <button
                  v-for="image in product.gallery"
                  :key="image.id"
                  :class="{ 'is-active': activeImage === (image.large_url || image.url) }"
                  class="detail-gallery__thumb"
                  type="button"
                  @click="activeImage = image.large_url || image.url"
                >
                  <img :alt="image.name || product.name" :src="image.small_url || image.url">
                </button>
              </div>
            </div>

            <aside class="detail-purchase">
              <div class="detail-purchase__topline">
                <span class="eyebrow">{{ brandName || 'Produkt' }}</span>
                <span v-if="stockLabel" class="detail-purchase__availability">
                  {{ stockLabel }}
                </span>
              </div>

              <h1 class="section-title">
                {{ product.name }}
              </h1>

              <div class="detail-purchase__badges">
                <span v-for="badge in product.badges" :key="badge.handle" class="badge">
                  {{ badge.name }}
                </span>
              </div>

              <div v-if="product.short_description" class="content-html detail-purchase__summary" v-html="product.short_description" />

              <div class="detail-purchase__price-row">
                <div>
                  <div class="detail-purchase__price">
                    {{ currentPrice }}
                  </div>
                  <p v-if="selectedVariantLabel && variants.length > 1" class="detail-purchase__selection">
                    Vybraná varianta: {{ selectedVariantLabel }}
                  </p>
                </div>

                <ShopWishlistButton
                  :name="product.name"
                  :slug="product.slug"
                  class="detail-purchase__wishlist"
                  variant="detail"
                />
              </div>

              <div v-if="settings.catalogue.mode === 'shop'" class="detail-purchase__cart">
                <label class="detail-purchase__quantity">
                  <span>Množství</span>
                  <input v-model.number="quantity" min="1" type="number">
                </label>

                <button
                  :disabled="!canAddToCart || addToCartPending"
                  class="pill-button detail-purchase__cart-button"
                  type="button"
                  @click="addToCart"
                >
                  {{ addToCartPending ? 'Přidávám…' : 'Přidat do košíku' }}
                </button>
              </div>

              <p v-if="addToCartMessage" class="detail-purchase__feedback detail-purchase__feedback--success">
                {{ addToCartMessage }}
              </p>
              <p v-else-if="addToCartError" class="detail-purchase__feedback detail-purchase__feedback--error">
                {{ addToCartError }}
              </p>

              <div v-if="variants.length > 1" class="detail-purchase__variants">
                <strong>Vyberte variantu</strong>

                <div class="detail-purchase__variant-list">
                  <button
                    v-for="(variant, index) in variants"
                    :key="variant.id"
                    :class="{ 'is-active': selectedVariant?.id === variant.id }"
                    type="button"
                    @click="selectedVariantId = variant.id"
                  >
                    <span>{{ getVariantLabel(variant, index) }}</span>
                    <span>{{ variant.price?.formatted || 'Cena na dotaz' }}</span>
                  </button>
                </div>
              </div>

              <div v-if="detailFacts.length" class="detail-purchase__facts">
                <div v-for="fact in detailFacts" :key="fact.label" class="detail-purchase__fact">
                  <span>{{ fact.label }}</span>
                  <strong>{{ fact.value }}</strong>
                </div>
              </div>
            </aside>
          </div>

          <div class="detail-copy">
            <div class="detail-copy__grid">
              <section class="detail-copy__panel detail-copy__panel--wide">
                <span class="eyebrow">Popis</span>
                <h2 class="section-title">
                  O produktu
                </h2>
                <div class="content-html" v-html="product.description" />
              </section>

              <section class="detail-copy__panel">
                <span class="eyebrow">Detaily</span>
                <h2 class="section-title">
                  Filtry a specifikace
                </h2>

                <div v-if="displayedFilters.length" class="detail-copy__filters">
                  <div v-for="group in displayedFilters" :key="group.handle">
                    <strong>{{ group.displayName }}</strong>
                    <p>{{ group.displayValues.join(', ') }}</p>
                  </div>
                </div>

                <div v-if="product.specifications" class="content-html" v-html="product.specifications" />
                <p v-else class="meta-text">
                  Specifikace zatím nejsou doplněné jako samostatný blok.
                </p>
              </section>
            </div>
          </div>
        </div>
      </div>
    </section>
  </article>

  <section v-else class="section">
    <div class="container">
      <div class="surface-card empty-state">
        {{ error ? 'Produkt se nepodařilo načíst.' : 'Načítám produkt…' }}
      </div>
    </div>
  </section>
</template>

<style scoped>
.detail-stage-wrap {
  padding-bottom: 1.2rem;
}

.detail-shell {
  display: grid;
  gap: 1.4rem;
  padding: 1.35rem;
}

.detail-stage {
  display: grid;
  grid-template-columns: minmax(0, 1.08fr) minmax(20rem, 0.92fr);
  gap: 1.6rem;
}

.detail-gallery {
  display: grid;
  gap: 0.9rem;
}

.detail-gallery__frame {
  display: grid;
  place-items: center;
  min-height: 30rem;
  padding: 1.5rem;
  border-radius: calc(var(--radius-lg) - 8px);
  background: rgba(255, 255, 255, 0.68);
}

.detail-gallery__main {
  max-width: 100%;
  max-height: 27rem;
  width: auto;
  height: auto;
  object-fit: contain;
}

.detail-gallery__thumbs {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(5rem, 1fr));
  gap: 0.65rem;
}

.detail-gallery__thumb {
  border: 1px solid rgba(45, 36, 29, 0.08);
  background: rgba(255, 255, 255, 0.58);
  padding: 0;
  border-radius: 16px;
  overflow: hidden;
  cursor: pointer;
}

.detail-gallery__thumb.is-active {
  border-color: var(--color-accent);
}

.detail-gallery__thumb img {
  width: 100%;
  aspect-ratio: 1 / 1;
  object-fit: cover;
}

.detail-purchase {
  display: grid;
  align-content: start;
  gap: 1rem;
  padding: 0.15rem 0.15rem 0 0;
}

.detail-purchase__topline {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
}

.detail-purchase__badges {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
}

.detail-purchase__summary {
  max-width: 36rem;
}

.detail-purchase__availability {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 2.4rem;
  padding: 0.45rem 0.95rem;
  border-radius: 999px;
  background: rgba(181, 155, 87, 0.18);
  color: var(--color-accent-deep);
  font-size: 0.95rem;
  font-weight: 800;
}

.detail-purchase__price-row {
  display: flex;
  align-items: end;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.15rem 0 0;
}

.detail-purchase__wishlist {
  flex-shrink: 0;
}

.detail-purchase__cart {
  display: flex;
  align-items: end;
  gap: 0.9rem;
  padding-top: 0.6rem;
}

.detail-purchase__quantity {
  display: grid;
  gap: 0.35rem;
  min-width: 6rem;
}

.detail-purchase__quantity span {
  color: var(--color-muted);
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.detail-purchase__quantity input {
  min-height: 3rem;
  border: 1px solid rgba(45, 36, 29, 0.12);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.72);
  padding: 0 0.85rem;
}

.detail-purchase__cart-button {
  min-width: 14rem;
}

.detail-purchase__feedback {
  margin: 0;
  padding: 0.85rem 1rem;
  border-radius: 16px;
  line-height: 1.65;
}

.detail-purchase__feedback--success {
  background: rgba(181, 155, 87, 0.14);
  color: var(--color-accent-deep);
}

.detail-purchase__feedback--error {
  background: rgba(163, 84, 64, 0.12);
  color: #8b4b3b;
}

.detail-purchase__price {
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(3rem, 5vw, 4.35rem);
  line-height: 0.94;
}

.detail-purchase__selection {
  margin: 0.55rem 0 0;
  color: var(--color-muted);
}

.detail-purchase__variants {
  display: grid;
  gap: 0.9rem;
  padding: 1rem 0 0;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.detail-purchase__variants strong {
  font-size: 0.85rem;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.detail-purchase__variant-list {
  display: grid;
  gap: 0.7rem;
}

.detail-purchase__variant-list button {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  width: 100%;
  padding: 0.9rem 1rem;
  border: 1px solid rgba(45, 36, 29, 0.1);
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.45);
  color: var(--color-muted);
  text-align: left;
  cursor: pointer;
}

.detail-purchase__variant-list button.is-active {
  border-color: rgba(181, 155, 87, 0.8);
  background: rgba(181, 155, 87, 0.12);
}

.detail-purchase__facts {
  display: grid;
  gap: 0.85rem;
  padding-top: 1rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.detail-purchase__fact {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.detail-purchase__fact span {
  color: var(--color-muted);
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.detail-purchase__fact strong {
  line-height: 1.45;
}

.detail-copy {
  padding-top: 1.35rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.detail-copy__grid {
  display: grid;
  grid-template-columns: minmax(0, 1.16fr) minmax(17rem, 0.84fr);
  gap: 1.7rem;
  align-items: start;
}

.detail-copy__panel {
  padding: 0;
}

.detail-copy__panel .section-title {
  margin-top: 0.7rem;
  margin-bottom: 1rem;
}

.detail-copy__panel:not(.detail-copy__panel--wide) {
  padding-left: 1.7rem;
  border-left: 1px solid rgba(45, 36, 29, 0.08);
}

.detail-copy__filters {
  display: grid;
  gap: 0.85rem;
  margin-bottom: 1.25rem;
}

.detail-copy__filters p {
  margin: 0.25rem 0 0;
  color: var(--color-muted);
}

.empty-state {
  padding: 2rem;
  color: var(--color-muted);
}

@media (max-width: 1040px) {
  .detail-stage,
  .detail-copy__grid {
    grid-template-columns: 1fr;
  }

  .detail-purchase {
    padding: 0.2rem 0;
  }

  .detail-copy__panel:not(.detail-copy__panel--wide) {
    padding-left: 0;
    padding-top: 1.25rem;
    border-top: 1px solid rgba(45, 36, 29, 0.08);
    border-left: 0;
  }
}

@media (max-width: 720px) {
  .detail-shell {
    padding: 1rem;
  }

  .detail-gallery__frame {
    min-height: 18rem;
    padding: 1rem;
  }

  .detail-purchase__price-row,
  .detail-purchase__fact,
  .detail-purchase__variant-list button {
    flex-direction: column;
    align-items: flex-start;
  }

  .detail-purchase__cart {
    flex-direction: column;
    align-items: stretch;
  }

  .detail-purchase__cart-button,
  .detail-purchase__wishlist {
    width: 100%;
  }
}
</style>
