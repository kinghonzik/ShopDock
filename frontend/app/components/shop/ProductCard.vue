<script setup lang="ts">
import type { ProductSummary } from '~/types/storefront'
import { displayBrandName } from '~/utils/storefrontDisplay'
import { stripHtml, truncateText } from '~/utils/text'

const props = defineProps<{
  product: ProductSummary
  mode: 'catalog' | 'shop'
}>()

const summary = computed(() => {
  return truncateText(stripHtml(props.product.short_description || props.product.description), 110)
})

const brandName = computed(() => {
  return props.product.brand?.name
    ? displayBrandName(props.product.brand.slug, props.product.brand.name)
    : null
})

const stockLabel = computed(() => {
  const variant = props.product.primary_variant

  if (!variant) {
    return null
  }

  switch (variant.stock_status) {
    case 'in_stock': {
      const qty = variant.available_quantity

      if (qty > 5) {
        return 'Skladem > 5 ks'
      }

      if (qty > 0) {
        return `Skladem ${qty} ks`
      }

      return 'Skladem'
    }
    case 'backorder':
      return 'Na objednání'
    case 'out_of_stock':
      return 'Nedostupné'
    default:
      return null
  }
})

const stockTone = computed(() => {
  switch (props.product.primary_variant?.stock_status) {
    case 'in_stock':
      return 'is-in-stock'
    case 'backorder':
      return 'is-backorder'
    case 'out_of_stock':
      return 'is-out'
    default:
      return ''
  }
})
</script>

<template>
  <article class="product-card">
    <NuxtLink :to="`/eshop/products/${product.slug}`" class="product-card__link" :aria-label="product.name">
      <div class="product-card__media">
        <img
          :alt="product.name"
          :src="product.primary_variant?.thumbnail_url || product.thumbnail_url || '/uvod-2.png'"
        >
      </div>

      <div class="product-card__body">
      <p v-if="brandName" class="product-card__brand">
        {{ brandName }}
      </p>

      <h3 class="product-card__title">
        {{ product.name }}
      </h3>

      <p v-if="summary" class="product-card__summary">
        {{ summary }}
      </p>

      <div class="product-card__footer">
        <span v-if="stockLabel" :class="['product-card__stock', stockTone]">
          <span class="product-card__stock-dot" aria-hidden="true" />
          {{ stockLabel }}
        </span>

        <div class="product-card__action">
          <strong v-if="product.primary_variant?.price" class="product-card__price">
            {{ product.primary_variant.price.formatted }}
          </strong>
          <span v-else class="product-card__price product-card__price--muted">
            Cena na dotaz
          </span>

          <span class="product-card__cta">
            {{ mode === 'shop' ? 'Detail' : 'Prohlédnout' }}
          </span>
        </div>
      </div>
      </div>
    </NuxtLink>

    <ShopWishlistButton
      :name="product.name"
      :slug="product.slug"
      class="product-card__wishlist"
    />
  </article>
</template>

<style scoped>
.product-card {
  position: relative;
  background: #fff;
  border: 1px solid rgba(45, 36, 29, 0.1);
  border-radius: 6px;
  overflow: hidden;
  transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}

.product-card:hover {
  transform: translateY(-3px);
  border-color: rgba(181, 155, 87, 0.38);
  box-shadow: 0 18px 32px rgba(45, 36, 29, 0.08);
}

.product-card__link {
  display: flex;
  flex-direction: column;
  color: inherit;
  text-decoration: none;
  height: 100%;
}

.product-card__media {
  position: relative;
  aspect-ratio: 1 / 1;
  overflow: hidden;
  background: linear-gradient(180deg, #f7f0e6, #efe5d7);
}

.product-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s ease;
}

.product-card:hover .product-card__media img {
  transform: scale(1.04);
}

.product-card__wishlist {
  position: absolute;
  top: 0.85rem;
  right: 0.85rem;
  z-index: 3;
  width: 2.8rem;
  height: 2.8rem;
  background: #fff;
  border: 1px solid rgba(45, 36, 29, 0.08);
  box-shadow: 0 8px 18px rgba(45, 36, 29, 0.14);
  color: var(--color-ink);
  opacity: 0;
  transform: translateY(-4px);
  transition: opacity 0.2s ease, transform 0.2s ease, color 0.18s ease, border-color 0.18s ease;
  pointer-events: none;
}

.product-card:hover .product-card__wishlist,
.product-card:focus-within .product-card__wishlist,
.product-card__wishlist.is-active {
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
}

.product-card__wishlist:hover {
  background: #fff;
  color: var(--color-accent-deep);
}

@media (hover: none) {
  .product-card__wishlist {
    opacity: 1;
    transform: none;
    pointer-events: auto;
  }
}

.product-card__body {
  display: grid;
  gap: 0.55rem;
  padding: 1.15rem 1.15rem 1.25rem;
  flex: 1;
  background: var(--color-surface-soft);
}

.product-card__brand {
  margin: 0;
  color: var(--color-accent-deep);
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}

.product-card__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.55rem;
  line-height: 1.15;
  color: var(--color-ink);
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  overflow: hidden;
  max-height: calc(1.15em * 2);
}

.product-card__summary {
  margin: 0;
  color: var(--color-muted);
  font-size: 0.9rem;
  line-height: 1.55;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  overflow: hidden;
  max-height: calc(1.55em * 2);
}

.product-card__footer {
  display: grid;
  gap: 0.75rem;
  margin-top: auto;
  padding-top: 0.7rem;
}

.product-card__action {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.product-card__cta {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.4rem;
  min-height: 2.3rem;
  padding: 0 1rem;
  border-radius: 999px;
  background: transparent;
  border: 1px solid rgba(45, 36, 29, 0.2);
  color: var(--color-ink);
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  transition: background-color 0.22s ease, border-color 0.22s ease, color 0.22s ease;
}

.product-card__cta::after {
  content: '→';
  font-size: 0.95rem;
  letter-spacing: 0;
  transform: translateY(-2px);
  transition: transform 0.22s ease;
}

.product-card:hover .product-card__cta::after {
  transform: translate(3px, -2px);
}

.product-card:hover .product-card__cta {
  border-color: var(--color-accent-deep);
  color: var(--color-accent-deep);
}

.product-card__stock {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--color-muted);
}

.product-card__stock-dot {
  width: 0.55rem;
  height: 0.55rem;
  border-radius: 999px;
  background: currentColor;
  box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.04);
}

.product-card__stock.is-in-stock {
  color: #5f7a52;
}

.product-card__stock.is-backorder {
  color: var(--color-accent-deep);
}

.product-card__stock.is-out {
  color: #9a6b6b;
}

.product-card__price {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--color-ink);
}

.product-card__price--muted {
  color: var(--color-muted);
  font-weight: 500;
  font-size: 1rem;
}

@media (max-width: 560px) {
  .product-card__body {
    padding: 0.8rem 0.8rem 0.9rem;
    gap: 0.4rem;
  }

  .product-card__brand {
    font-size: 0.62rem;
    letter-spacing: 0.12em;
  }

  .product-card__title {
    font-size: 1.15rem;
  }

  .product-card__summary {
    display: none;
  }

  .product-card__footer {
    gap: 0.45rem;
    padding-top: 0.35rem;
  }

  .product-card__action {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.4rem;
  }

  .product-card__price {
    font-size: 1.05rem;
  }

  .product-card__cta {
    width: 100%;
    padding: 0 0.7rem;
    min-height: 2rem;
    font-size: 0.65rem;
    letter-spacing: 0.1em;
  }

  .product-card__stock {
    font-size: 0.78rem;
  }

  .product-card__wishlist {
    width: 2.3rem;
    height: 2.3rem;
    top: 0.55rem;
    right: 0.55rem;
  }
}
</style>
