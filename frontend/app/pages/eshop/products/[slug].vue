<script setup lang="ts">
import type { ProductDetail } from '~/types/storefront'
import { displayBrandName, displayGroupName, displayValueName } from '~/utils/storefrontDisplay'
import { stripHtml } from '~/utils/text'

const route = useRoute()
const router = useRouter()
const api = useStorefrontApi()
const { data: settings } = await useStorefrontSettings()
const cartStore = useStorefrontCart()
const { cart } = cartStore
const wishlist = useStorefrontWishlist()
const cartDrawer = useCartDrawer()

const { data: product, error } = await useAsyncData(
  () => `product-${route.params.slug}`,
  () => api.getProduct(String(route.params.slug)),
)

const activeImage = ref<string | null>(null)
const selectedVariantId = ref<number | null>(null)
const quantity = ref(1)
const addToCartPending = ref(false)
const addToCartError = ref<string | null>(null)

const stock = useStock()

onMounted(() => {
  wishlist.ensureLoaded()
  cartStore.ensureLoaded()
  refreshStockIfStatic()
})

async function refreshStockIfStatic() {
  if (!import.meta.client) return
  if (settings.value.catalogue.source !== 'static') return
  if (!product.value) return

  const variantIds = (product.value.variants?.length
    ? product.value.variants
    : product.value.primary_variant ? [product.value.primary_variant] : []
  ).map(variant => variant.id).filter((id): id is number => Number.isFinite(id))

  if (!variantIds.length) return

  await stock.refresh({ products: [product.value.id], variants: variantIds })

  if (product.value.primary_variant) {
    const fresh = stock.getProduct(product.value.id)
    if (fresh) {
      product.value.primary_variant.stock_status = fresh.status
      product.value.primary_variant.available_quantity = fresh.qty
    }
  }

  for (const variant of product.value.variants ?? []) {
    const fresh = stock.getVariant(variant.id)
    if (fresh) {
      variant.stock_status = fresh.status
      variant.available_quantity = fresh.qty
    }
  }
}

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

const LOW_STOCK_THRESHOLD = 5

function formatStockLabel(status: string | undefined, qty: number | undefined) {
  switch (status) {
    case 'in_stock': {
      const q = qty ?? 0
      if (q === 1) return 'Poslední kus'
      if (q > 0 && q <= LOW_STOCK_THRESHOLD) return `Poslední ${q} ks`
      return 'Skladem'
    }
    case 'backorder':
      return 'Na objednání'
    case 'out_of_stock':
      return 'Nedostupné'
    default:
      return null
  }
}

const stockLabel = computed(() => {
  if (variants.value.length > 1) {
    const inStock = variants.value.filter(v => v.stock_status === 'in_stock').length
    const backorder = variants.value.filter(v => v.stock_status === 'backorder').length

    if (inStock > 0) {
      return `Skladem ${inStock} z ${variants.value.length} variant`
    }

    if (backorder > 0) {
      return 'Na objednání'
    }

    return 'Všechny varianty nedostupné'
  }

  return formatStockLabel(
    selectedVariant.value?.stock_status || product.value?.primary_variant?.stock_status,
    selectedVariant.value?.available_quantity ?? product.value?.primary_variant?.available_quantity,
  )
})

const stockTone = computed(() => {
  if (variants.value.length > 1) {
    const inStock = variants.value.filter(v => v.stock_status === 'in_stock').length

    if (inStock > 0) return 'in_stock'

    const backorder = variants.value.filter(v => v.stock_status === 'backorder').length

    if (backorder > 0) return 'backorder'

    return 'out_of_stock'
  }

  return selectedVariant.value?.stock_status || product.value?.primary_variant?.stock_status || 'unknown'
})

function variantStockLabel(variant: NonNullable<ProductDetail['variants']>[number]) {
  return formatStockLabel(variant.stock_status, variant.available_quantity)
}

const currentPrice = computed(() => {
  return selectedVariant.value?.price?.formatted || product.value?.primary_variant?.price?.formatted || 'Cena na dotaz'
})

const canAddToCart = computed(() => {
  if (settings.value.catalogue.mode !== 'shop') return false
  if (!selectedVariant.value?.id || !selectedVariant.value?.price) return false
  if (selectedVariant.value?.stock_status === 'out_of_stock') return false
  if (remainingStock.value !== null && remainingStock.value <= 0) return false
  return true
})

const cartQuantityForVariant = computed(() => {
  const variantId = selectedVariant.value?.id

  if (!variantId || !cart.value?.lines) {
    return 0
  }

  return cart.value.lines
    .filter((line: any) => line.variant?.id === variantId)
    .reduce((sum: number, line: any) => sum + (line.quantity || 0), 0)
})

const remainingStock = computed(() => {
  const variant = selectedVariant.value

  if (!variant || variant.stock_status !== 'in_stock') {
    return null
  }

  return Math.max(0, variant.available_quantity - cartQuantityForVariant.value)
})

const maxQuantity = computed(() => {
  if (remainingStock.value !== null) {
    return Math.max(1, Math.min(remainingStock.value, 99))
  }

  return 99
})

const stockHint = computed(() => {
  const variant = selectedVariant.value

  if (!variant) {
    return null
  }

  if (variant.stock_status === 'in_stock' && variant.available_quantity > 0) {
    const inCart = cartQuantityForVariant.value
    const remaining = remainingStock.value ?? variant.available_quantity

    if (inCart > 0) {
      if (remaining === 0) {
        return 'V košíku už máte maximum dostupné skladem'
      }
      return `V košíku už máte ${inCart} ks`
    }

    if (remaining <= LOW_STOCK_THRESHOLD) {
      return remaining === 1 ? 'Poslední kus' : `Poslední ${remaining} ks skladem`
    }

    return null
  }

  if (variant.stock_status === 'backorder') {
    return 'Na objednání – výroba trvá déle'
  }

  return null
})

function setQuantity(next: number) {
  const clamped = Math.max(1, Math.min(next, maxQuantity.value))
  quantity.value = clamped
}

watch(maxQuantity, (max) => {
  if (quantity.value > max) {
    quantity.value = max
  }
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

function goBack() {
  if (!import.meta.client) {
    router.push('/eshop/products')
    return
  }

  const state = window.history.state as { back?: string } | null
  const prev = state?.back

  if (prev && prev.startsWith('/eshop/products')) {
    router.back()
    return
  }

  router.push('/eshop/products')
}

async function addToCart() {
  if (!selectedVariant.value?.id || !canAddToCart.value) {
    return
  }

  addToCartPending.value = true
  addToCartError.value = null

  try {
    await cartStore.add(selectedVariant.value.id, Math.max(1, quantity.value || 1))
    cartDrawer.open()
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
  addToCartError.value = null
})

useStorefrontSeo({
  title: () => product.value?.seo.title || product.value?.name || settings.value.seo.default_title || 'Produkt',
  description: () => product.value?.seo.description || stripHtml(product.value?.short_description) || settings.value.seo.default_description || 'Detail produktu',
  image: () => product.value?.thumbnail_url || undefined,
  type: 'product',
})
</script>

<template>
  <article v-if="product" class="detail-page">
    <section class="detail-section">
      <div class="container">
        <button type="button" class="detail-breadcrumb" @click="goBack">
          <span class="detail-breadcrumb__arrow" aria-hidden="true">←</span>
          <span>Zpět</span>
        </button>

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
            <p v-if="brandName" class="detail-purchase__brand">
              {{ brandName }}
            </p>

            <h1 class="detail-purchase__title">
              {{ product.name }}
            </h1>

            <div v-if="product.badges.length || stockLabel" class="detail-purchase__tags">
              <span v-if="stockLabel" :class="['detail-purchase__stock', `is-${stockTone}`]">
                <span class="detail-purchase__stock-dot" aria-hidden="true" />
                {{ stockLabel }}
              </span>
              <span v-for="badge in product.badges" :key="badge.handle" class="detail-purchase__badge">
                {{ badge.name }}
              </span>
            </div>

            <div v-if="product.short_description" class="detail-purchase__summary content-html" v-html="product.short_description" />

            <div class="detail-purchase__price-block">
              <div class="detail-purchase__price">
                {{ currentPrice }}
              </div>
            </div>

            <div v-if="variants.length > 1" class="detail-purchase__variants">
              <span class="detail-purchase__label">Varianta</span>
              <div class="detail-purchase__variant-list">
                <button
                  v-for="(variant, index) in variants"
                  :key="variant.id"
                  :class="{ 'is-active': selectedVariant?.id === variant.id, 'is-unavailable': variant.stock_status === 'out_of_stock' }"
                  class="detail-purchase__variant"
                  type="button"
                  @click="selectedVariantId = variant.id"
                >
                  <span class="detail-purchase__variant-main">
                    <span class="detail-purchase__variant-name">{{ getVariantLabel(variant, index) }}</span>
                    <span v-if="variantStockLabel(variant)" :class="['detail-purchase__variant-stock', `is-${variant.stock_status}`]">
                      <span class="detail-purchase__variant-dot" aria-hidden="true" />
                      {{ variantStockLabel(variant) }}
                    </span>
                  </span>
                  <span class="detail-purchase__variant-price">{{ variant.price?.formatted || 'Cena na dotaz' }}</span>
                </button>
              </div>
            </div>

            <div v-if="settings.catalogue.mode === 'shop'" class="detail-purchase__cart-wrap">
              <div class="detail-purchase__cart">
                <label class="detail-purchase__quantity">
                  <span class="detail-purchase__label">Množství</span>
                  <div class="detail-purchase__quantity-input">
                    <button
                      type="button"
                      class="detail-purchase__qty-btn"
                      aria-label="Snížit množství"
                      :disabled="quantity <= 1"
                      @click="setQuantity((quantity || 1) - 1)"
                    >−</button>
                    <input
                      :value="quantity"
                      :min="1"
                      :max="maxQuantity"
                      type="number"
                      @input="setQuantity(Number(($event.target as HTMLInputElement).value) || 1)"
                    >
                    <button
                      type="button"
                      class="detail-purchase__qty-btn"
                      aria-label="Zvýšit množství"
                      :disabled="quantity >= maxQuantity"
                      @click="setQuantity((quantity || 1) + 1)"
                    >+</button>
                  </div>
                </label>

                <button
                  :disabled="!canAddToCart || addToCartPending"
                  class="detail-purchase__cart-button"
                  type="button"
                  @click="addToCart"
                >
                  {{ addToCartPending ? 'Přidávám…' : 'Přidat do košíku' }}
                </button>
              </div>

              <p v-if="stockHint" class="detail-purchase__stock-hint">
                {{ stockHint }}
              </p>
            </div>

            <ShopWishlistButton
              :name="product.name"
              :slug="product.slug"
              class="detail-purchase__wishlist"
              variant="detail"
            />

            <p v-if="addToCartError" class="detail-purchase__feedback detail-purchase__feedback--error">
              {{ addToCartError }}
            </p>

            <dl v-if="detailFacts.length" class="detail-purchase__facts">
              <div v-for="fact in detailFacts" :key="fact.label" class="detail-purchase__fact">
                <dt>{{ fact.label }}</dt>
                <dd>{{ fact.value }}</dd>
              </div>
            </dl>
          </aside>
        </div>

        <div class="detail-copy">
          <section class="detail-copy__panel detail-copy__panel--main">
            <span class="detail-copy__eyebrow">Popis</span>
            <h2 class="detail-copy__title">
              O produktu
            </h2>
            <div v-if="product.description" class="content-html" v-html="product.description" />
            <p v-else class="detail-copy__empty">
              Popis zatím není doplněný.
            </p>
          </section>

          <section class="detail-copy__panel detail-copy__panel--side">
            <span class="detail-copy__eyebrow">Specifikace</span>
            <h2 class="detail-copy__title">
              Filtry a detaily
            </h2>

            <dl v-if="displayedFilters.length" class="detail-copy__filters">
              <div v-for="group in displayedFilters" :key="group.handle" class="detail-copy__filter">
                <dt>{{ group.displayName }}</dt>
                <dd>{{ group.displayValues.join(', ') }}</dd>
              </div>
            </dl>

            <div v-if="product.specifications" class="content-html detail-copy__specs" v-html="product.specifications" />
            <p v-else-if="!displayedFilters.length" class="detail-copy__empty">
              Specifikace zatím nejsou doplněné.
            </p>
          </section>
        </div>
      </div>
    </section>
  </article>

  <section v-else class="detail-section">
    <div class="container">
      <div class="detail-empty">
        {{ error ? 'Produkt se nepodařilo načíst.' : 'Načítám produkt…' }}
      </div>
    </div>
  </section>
</template>

<style scoped>
.detail-page {
  background: var(--color-bg);
}

.detail-section {
  padding: 5.5rem 0 4rem;
}

.detail-breadcrumb {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 1.8rem;
  padding: 0.55rem 1.1rem 0.55rem 0.9rem;
  color: var(--color-ink);
  font-family: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  text-decoration: none;
  border: 1px solid var(--color-line-strong);
  border-radius: 999px;
  background: #fff;
  cursor: pointer;
  transition: background-color 0.22s ease, color 0.22s ease, border-color 0.22s ease, transform 0.22s ease;
}

.detail-breadcrumb:hover {
  background: var(--color-ink);
  color: #fff;
  border-color: var(--color-ink);
  transform: translateY(-1px);
}

.detail-breadcrumb__arrow {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-family: system-ui, sans-serif;
  font-size: 1rem;
  font-weight: 400;
  line-height: 1;
  transform: translateY(-2px);
  transition: transform 0.22s ease;
}

.detail-breadcrumb:hover .detail-breadcrumb__arrow {
  transform: translate(-3px, -2px);
}

.detail-stage {
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(22rem, 0.95fr);
  gap: 3rem;
  align-items: start;
}

/* ------- Gallery ------- */

.detail-gallery {
  display: grid;
  gap: 0.8rem;
}

.detail-gallery__frame {
  display: grid;
  place-items: center;
  aspect-ratio: 1 / 1;
  padding: 0;
  background: #fff;
  border: 1px solid var(--color-line);
  border-radius: 4px;
  overflow: hidden;
  box-shadow: 0 18px 40px -24px rgba(45, 36, 29, 0.22);
}

.detail-gallery__main {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.detail-gallery__thumbs {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(5rem, 1fr));
  gap: 0.55rem;
}

.detail-gallery__thumb {
  border: 1px solid var(--color-line);
  background: #fff;
  padding: 0;
  border-radius: 4px;
  overflow: hidden;
  cursor: pointer;
  box-shadow: 0 10px 22px -18px rgba(45, 36, 29, 0.22);
  transition: border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
}

.detail-gallery__thumb:hover {
  border-color: var(--color-accent);
  transform: translateY(-2px);
  box-shadow: 0 14px 26px -18px rgba(45, 36, 29, 0.3);
}

.detail-gallery__thumb.is-active {
  border-color: var(--color-accent-deep);
  box-shadow: 0 0 0 1px var(--color-accent-deep) inset, 0 12px 24px -18px rgba(45, 36, 29, 0.28);
}

.detail-gallery__thumb img {
  width: 100%;
  aspect-ratio: 1 / 1;
  object-fit: cover;
}

/* ------- Purchase panel ------- */

.detail-purchase {
  display: grid;
  align-content: start;
  gap: 1rem;
  padding-top: 0.5rem;
}

.detail-purchase__brand {
  margin: 0;
  color: var(--color-accent-deep);
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.18em;
  text-transform: uppercase;
}

.detail-purchase__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(2rem, 3.6vw, 2.85rem);
  font-weight: 500;
  line-height: 1.1;
  color: var(--color-ink);
  letter-spacing: -0.01em;
}

.detail-purchase__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  align-items: center;
}

.detail-purchase__stock {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.35rem 0.75rem;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  border-radius: 999px;
  background: rgba(28, 27, 23, 0.04);
  color: var(--color-muted);
}

.detail-purchase__stock-dot {
  width: 0.5rem;
  height: 0.5rem;
  border-radius: 999px;
  background: currentColor;
}

.detail-purchase__stock.is-in_stock {
  color: #5f7a52;
  background: rgba(95, 122, 82, 0.1);
}

.detail-purchase__stock.is-backorder {
  color: var(--color-accent-deep);
  background: var(--color-accent-soft);
}

.detail-purchase__stock.is-out_of_stock {
  color: #9a6b6b;
  background: rgba(154, 107, 107, 0.12);
}

.detail-purchase__badge {
  display: inline-flex;
  align-items: center;
  padding: 0.35rem 0.75rem;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  border: 1px solid var(--color-line-strong);
  border-radius: 999px;
  color: var(--color-ink-soft);
}

.detail-purchase__summary {
  margin: 0.2rem 0 0.3rem;
  color: var(--color-ink-soft);
  line-height: 1.65;
  font-size: 0.98rem;
}

.detail-purchase__summary :deep(p) {
  margin: 0 0 0.6rem;
}

.detail-purchase__summary :deep(p:last-child) {
  margin-bottom: 0;
}

.detail-purchase__price-block {
  padding: 1.2rem 0 0.6rem;
  border-top: 1px solid var(--color-line);
}

.detail-purchase__price {
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(2.4rem, 4.2vw, 3.2rem);
  line-height: 1;
  font-weight: 600;
  color: var(--color-ink);
  letter-spacing: -0.01em;
}

.detail-purchase__selection {
  margin: 0.6rem 0 0;
  color: var(--color-muted);
  font-size: 0.88rem;
}

.detail-purchase__selection strong {
  color: var(--color-ink);
  font-weight: 700;
}

.detail-purchase__label {
  display: block;
  color: var(--color-muted);
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  margin-bottom: 0.55rem;
}

/* Variants */

.detail-purchase__variants {
  padding-top: 0.3rem;
}

.detail-purchase__variant-list {
  display: grid;
  gap: 0.5rem;
}

.detail-purchase__variant {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  width: 100%;
  padding: 0.85rem 1rem;
  border: 1px solid var(--color-line-strong);
  background: #fff;
  color: var(--color-ink-soft);
  text-align: left;
  cursor: pointer;
  border-radius: 4px;
  transition: border-color 0.18s ease, background-color 0.18s ease, color 0.18s ease;
}

.detail-purchase__variant:hover {
  border-color: var(--color-accent);
  color: var(--color-ink);
}

.detail-purchase__variant.is-active {
  border-color: var(--color-accent-deep);
  background: var(--color-accent-soft);
  color: var(--color-ink);
  box-shadow: 0 0 0 1px var(--color-accent-deep) inset;
}

.detail-purchase__variant-main {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  min-width: 0;
}

.detail-purchase__variant-name {
  font-weight: 600;
  font-size: 0.98rem;
}

.detail-purchase__variant-stock {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.85rem;
  font-weight: 600;
  letter-spacing: 0.02em;
  color: var(--color-muted);
}

.detail-purchase__variant-dot {
  width: 0.5rem;
  height: 0.5rem;
  border-radius: 999px;
  background: currentColor;
}

.detail-purchase__variant-stock.is-in_stock {
  color: #5f7a52;
}

.detail-purchase__variant-stock.is-backorder {
  color: var(--color-accent-deep);
}

.detail-purchase__variant-stock.is-out_of_stock {
  color: #9a6b6b;
}

.detail-purchase__variant.is-unavailable {
  opacity: 0.65;
}

.detail-purchase__variant-price {
  color: var(--color-ink);
  font-size: 0.95rem;
  font-weight: 700;
  white-space: nowrap;
}

.detail-purchase__variant.is-active .detail-purchase__variant-price {
  color: var(--color-accent-deep);
}

/* Cart row */

.detail-purchase__cart {
  display: flex;
  align-items: flex-end;
  gap: 0.8rem;
  padding-top: 0.5rem;
}

.detail-purchase__quantity {
  display: block;
  flex-shrink: 0;
}

.detail-purchase__quantity-input {
  display: inline-flex;
  align-items: stretch;
  border: 1px solid var(--color-line-strong);
  border-radius: 4px;
  background: #fff;
  overflow: hidden;
  height: 3.2rem;
}

.detail-purchase__qty-btn {
  width: 2.6rem;
  border: 0;
  background: transparent;
  color: var(--color-ink);
  font-size: 1.15rem;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.18s ease;
}

.detail-purchase__qty-btn:hover:not(:disabled) {
  background: var(--color-surface-soft);
}

.detail-purchase__qty-btn:disabled {
  color: var(--color-muted);
  opacity: 0.4;
  cursor: not-allowed;
}

.detail-purchase__cart-wrap {
  display: grid;
  gap: 0.5rem;
}

.detail-purchase__stock-hint {
  margin: 0;
  color: var(--color-muted);
  font-size: 0.82rem;
  font-weight: 600;
  letter-spacing: 0.02em;
}

.detail-purchase__quantity input {
  width: 3.2rem;
  border: 0;
  border-left: 1px solid var(--color-line);
  border-right: 1px solid var(--color-line);
  background: transparent;
  text-align: center;
  font-size: 1rem;
  font-weight: 600;
  color: var(--color-ink);
  -moz-appearance: textfield;
}

.detail-purchase__quantity input::-webkit-outer-spin-button,
.detail-purchase__quantity input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.detail-purchase__cart-button {
  flex: 1;
  min-height: 3.2rem;
  padding: 0 1.4rem;
  border: 1px solid var(--color-ink);
  border-radius: 4px;
  background: var(--color-ink);
  color: #fff;
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  cursor: pointer;
  transition: background-color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
}

.detail-purchase__cart-button:hover:not(:disabled) {
  background: var(--color-accent-deep);
  border-color: var(--color-accent-deep);
  transform: translateY(-1px);
}

.detail-purchase__cart-button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.detail-purchase__wishlist {
  width: 100%;
  justify-content: center;
  margin-top: -0.2rem;
}

.detail-purchase__feedback {
  margin: 0;
  padding: 0.8rem 1rem;
  border-radius: 4px;
  line-height: 1.55;
  font-size: 0.92rem;
}

.detail-purchase__feedback--success {
  background: var(--color-accent-soft);
  color: var(--color-accent-deep);
  border: 1px solid rgba(158, 165, 116, 0.35);
}

.detail-purchase__feedback--error {
  background: rgba(163, 84, 64, 0.08);
  color: #8b4b3b;
  border: 1px solid rgba(163, 84, 64, 0.25);
}

/* Facts */

.detail-purchase__facts {
  margin: 1.2rem 0 0;
  padding-top: 1.2rem;
  border-top: 1px solid var(--color-line);
  display: grid;
  gap: 0.65rem;
}

.detail-purchase__fact {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.detail-purchase__fact dt {
  color: var(--color-muted);
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.detail-purchase__fact dd {
  margin: 0;
  color: var(--color-ink);
  font-weight: 600;
  text-align: right;
}

/* ------- Bottom copy ------- */

.detail-copy {
  margin-top: 4rem;
  padding-top: 3rem;
  border-top: 1px solid var(--color-line);
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(18rem, 0.85fr);
  gap: 3rem;
  align-items: start;
}

.detail-copy__panel {
  display: grid;
  gap: 0.4rem;
}

.detail-copy__eyebrow {
  color: var(--color-accent-deep);
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.2em;
  text-transform: uppercase;
}

.detail-copy__title {
  margin: 0 0 1.25rem;
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(1.6rem, 2.4vw, 2rem);
  font-weight: 500;
  line-height: 1.2;
  color: var(--color-ink);
}

.detail-copy__panel :deep(.content-html) {
  color: var(--color-ink-soft);
  line-height: 1.75;
}

.detail-copy__panel :deep(.content-html p) {
  margin: 0 0 1em;
}

.detail-copy__panel :deep(.content-html p:last-child) {
  margin-bottom: 0;
}

.detail-copy__filters {
  margin: 0 0 1.5rem;
  display: grid;
  gap: 0.9rem;
}

.detail-copy__filter {
  display: grid;
  gap: 0.2rem;
  padding-bottom: 0.9rem;
  border-bottom: 1px solid var(--color-line);
}

.detail-copy__filter:last-child {
  border-bottom: 0;
  padding-bottom: 0;
}

.detail-copy__filter dt {
  color: var(--color-muted);
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}

.detail-copy__filter dd {
  margin: 0;
  color: var(--color-ink);
  font-size: 0.95rem;
  line-height: 1.5;
}

.detail-copy__empty {
  margin: 0;
  color: var(--color-muted);
  font-style: italic;
}

.detail-empty {
  padding: 3rem 2rem;
  text-align: center;
  color: var(--color-muted);
  border: 1px solid var(--color-line);
  border-radius: 6px;
  background: #fff;
}

/* ------- Responsive ------- */

@media (max-width: 1040px) {
  .detail-stage,
  .detail-copy {
    grid-template-columns: 1fr;
    gap: 2rem;
  }

  .detail-copy {
    margin-top: 3rem;
    padding-top: 2.5rem;
  }
}

@media (max-width: 720px) {
  .detail-section {
    padding: 3.5rem 0 3rem;
  }

  .detail-breadcrumb {
    margin-bottom: 1.2rem;
  }

  .detail-stage {
    gap: 1.5rem;
  }

  .detail-gallery__frame {
    padding: 1.25rem;
  }

  .detail-purchase__cart {
    flex-direction: column;
    align-items: stretch;
    gap: 0.7rem;
  }

  .detail-purchase__quantity {
    width: 100%;
  }

  .detail-purchase__quantity-input {
    display: flex;
    width: 100%;
  }

  .detail-purchase__quantity input {
    flex: 1;
  }

  .detail-purchase__cart-button {
    width: 100%;
  }
}
</style>
