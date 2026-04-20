<script setup lang="ts">
import type { ProductDetail } from '~/types/storefront'

const api = useStorefrontApi()
const { data: settings } = await useStorefrontSettings()
const wishlist = useStorefrontWishlist()
const pending = ref(false)
const error = ref<string | null>(null)
const products = ref<ProductDetail[]>([])
const wishlistCount = computed(() => wishlist.count.value)

const productCountLabel = computed(() => {
  const count = products.value.length

  if (count === 1) {
    return '1 produkt'
  }

  if (count >= 2 && count <= 4) {
    return `${count} produkty`
  }

  return `${count} produktů`
})

async function loadWishlistProducts() {
  if (!import.meta.client) {
    return
  }

  wishlist.ensureLoaded()

  if (!wishlist.slugs.value.length) {
    products.value = []
    error.value = null
    return
  }

  pending.value = true
  error.value = null

  try {
    const results = await Promise.allSettled(
      wishlist.slugs.value.map(async slug => await api.getProduct(slug)),
    )

    products.value = results
      .filter((result): result is PromiseFulfilledResult<ProductDetail> => result.status === 'fulfilled')
      .map(result => result.value)
  } catch {
    error.value = 'Oblíbené produkty se nepodařilo načíst.'
  } finally {
    pending.value = false
  }
}

function clearWishlist() {
  wishlist.clear()
}

onMounted(async () => {
  wishlist.ensureLoaded()
  await loadWishlistProducts()
})

watch(() => wishlist.slugs.value.join('|'), async () => {
  if (!import.meta.client) {
    return
  }

  await loadWishlistProducts()
})

useSeoMeta({
  title: 'Oblíbené',
  description: 'Produkty uložené pro pozdější návrat.',
})
</script>

<template>
  <article>
    <section class="page-hero">
      <div class="container">
        <div class="page-hero__panel">
          <span class="eyebrow">E-shop</span>
          <h1 class="section-title">
            Oblíbené
          </h1>
          <p class="lead wishlist-lead">
            Produkty, ke kterým se chcete vrátit později. Zatím fungují lokálně jen v tomto zařízení.
          </p>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container wishlist-layout">
        <div class="wishlist-header">
          <div>
            <span class="eyebrow">Seznam</span>
            <h2 class="section-title">
              {{ productCountLabel }}
            </h2>
          </div>

          <button
            v-if="wishlistCount"
            class="ghost-button"
            type="button"
            @click="clearWishlist"
          >
            Vymazat oblíbené
          </button>
        </div>

        <div v-if="pending" class="surface-card empty-state">
          Načítám oblíbené produkty…
        </div>

        <div v-else-if="error" class="surface-card empty-state">
          {{ error }}
        </div>

        <div v-else-if="!wishlistCount" class="surface-card empty-state">
          <p>Ještě tu nemáte žádný uložený produkt.</p>
          <NuxtLink class="pill-button" to="/eshop/products">
            Projít katalog
          </NuxtLink>
        </div>

        <div v-else-if="!products.length" class="surface-card empty-state">
          Některé uložené produkty už nejsou dostupné.
        </div>

        <div v-else class="wishlist-grid">
          <ShopProductCard
            v-for="product in products"
            :key="product.id"
            :mode="settings.catalogue.mode"
            :product="product"
          />
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.wishlist-lead {
  margin-top: 1rem;
  max-width: 40rem;
}

.wishlist-layout {
  display: grid;
  gap: 1.2rem;
}

.wishlist-header {
  display: flex;
  align-items: end;
  justify-content: space-between;
  gap: 1rem;
}

.wishlist-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.2rem;
}

.empty-state {
  padding: 2rem;
  color: var(--color-muted);
}

@media (max-width: 1120px) {
  .wishlist-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 720px) {
  .wishlist-grid {
    grid-template-columns: 1fr;
  }

  .wishlist-header {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
