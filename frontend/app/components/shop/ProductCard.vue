<script setup lang="ts">
import type { ProductSummary } from '~/types/storefront'
import { displayBrandName } from '~/utils/storefrontDisplay'
import { stripHtml, truncateText } from '~/utils/text'

const props = defineProps<{
  product: ProductSummary
  mode: 'catalog' | 'shop'
}>()

const summary = computed(() => {
  return truncateText(stripHtml(props.product.short_description || props.product.description), 132)
})

const brandName = computed(() => {
  return props.product.brand?.name
    ? displayBrandName(props.product.brand.slug, props.product.brand.name)
    : null
})

const stockLabel = computed(() => {
  switch (props.product.primary_variant?.stock_status) {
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
</script>

<template>
  <article class="product-card surface-card">
    <div class="product-card__media-wrap">
      <NuxtLink :to="`/eshop/products/${product.slug}`" class="product-card__media">
        <img
          :alt="product.name"
          :src="product.primary_variant?.thumbnail_url || product.thumbnail_url || '/uvod-2.png'"
        >
      </NuxtLink>

      <ShopWishlistButton
        :name="product.name"
        :slug="product.slug"
        class="product-card__wishlist"
      />
    </div>

    <div class="product-card__body">
      <div class="product-card__badges">
        <span v-for="badge in product.badges" :key="badge.handle" class="badge">
          {{ badge.name }}
        </span>
      </div>

      <p v-if="brandName" class="product-card__brand">
        {{ brandName }}
      </p>

      <h3 class="product-card__title">
        <NuxtLink :to="`/eshop/products/${product.slug}`">
          {{ product.name }}
        </NuxtLink>
      </h3>

      <p v-if="summary" class="product-card__summary">
        {{ summary }}
      </p>

      <div class="product-card__meta">
        <span v-if="product.variant_count > 1" class="meta-text">
          {{ product.variant_count }} varianty
        </span>
        <span v-if="stockLabel" class="meta-text">
          {{ stockLabel }}
        </span>
      </div>

      <div class="product-card__footer">
        <strong v-if="product.primary_variant?.price" class="product-card__price">
          {{ product.primary_variant.price.formatted }}
        </strong>
        <span v-else class="product-card__price product-card__price--muted">
          Cena na dotaz
        </span>

        <NuxtLink :to="`/eshop/products/${product.slug}`" class="pill-button product-card__cta">
          {{ mode === 'shop' ? 'Detail produktu' : 'Prohlédnout' }}
        </NuxtLink>
      </div>
    </div>
  </article>
</template>

<style scoped>
.product-card {
  overflow: hidden;
  display: flex;
  flex-direction: column;
  min-height: 100%;
}

.product-card__media-wrap {
  position: relative;
}

.product-card__media {
  display: block;
  aspect-ratio: 1 / 0.94;
  background: linear-gradient(180deg, #f7f0e6, #efe5d7);
}

.product-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.product-card__wishlist {
  position: absolute;
  top: 0.9rem;
  right: 0.9rem;
  z-index: 2;
}

.product-card__body {
  display: grid;
  gap: 0.9rem;
  padding: 1.25rem;
  flex: 1;
}

.product-card__badges {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
  min-height: 1.8rem;
}

.product-card__brand {
  margin: 0;
  color: var(--color-accent-deep);
  font-size: 0.8rem;
  font-weight: 800;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.product-card__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.95rem;
  line-height: 1;
}

.product-card__title a {
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}

.product-card__summary {
  margin: 0;
  color: var(--color-muted);
  line-height: 1.75;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
  overflow: hidden;
}

.product-card__meta {
  display: flex;
  gap: 0.8rem;
  flex-wrap: wrap;
}

.product-card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: auto;
  padding-top: 0.35rem;
}

.product-card__price {
  font-size: 1.18rem;
}

.product-card__price--muted {
  color: var(--color-muted);
}

.product-card__cta {
  min-width: 8.85rem;
  flex-shrink: 0;
}

@media (max-width: 720px) {
  .product-card__wishlist {
    top: 0.75rem;
    right: 0.75rem;
  }

  .product-card__footer {
    flex-direction: column;
    align-items: stretch;
  }

  .product-card__cta {
    width: 100%;
  }
}
</style>
