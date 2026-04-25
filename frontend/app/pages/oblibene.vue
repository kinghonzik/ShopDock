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

useStorefrontSeo({
  title: 'Oblíbené',
  description: 'Produkty uložené pro pozdější návrat.',
})
</script>

<template>
  <article class="wishlist-page">
    <section class="service-hero">
      <div class="container service-hero__inner">
        <span class="eyebrow eyebrow--center">E-shop</span>
        <h1 class="display-title service-hero__title">
          Moje <em class="italic-accent">oblíbené</em>
        </h1>
        <p class="service-hero__tagline">
          Produkty, ke kterým se chceš vrátit. Uloženo lokálně v tomto zařízení.
        </p>
      </div>
    </section>

    <section class="section wishlist-section">
      <div class="container">
        <div v-if="pending" class="wishlist-empty">
          <p class="meta-text">
            Načítám oblíbené produkty…
          </p>
        </div>

        <div v-else-if="error" class="wishlist-empty">
          <p class="meta-text">
            {{ error }}
          </p>
        </div>

        <div v-else-if="!wishlistCount" class="wishlist-empty">
          <span class="eyebrow eyebrow--center">Prázdný seznam</span>
          <h2 class="section-title">
            Zatím je tu <em class="italic-accent">prázdno</em>
          </h2>
          <p class="lead">
            Uloženým srdíčkem si odložíš produkt pro pozdější návrat.
          </p>
          <NuxtLink class="btn btn--primary" to="/eshop/products">
            Do katalogu
          </NuxtLink>
        </div>

        <div v-else-if="!products.length" class="wishlist-empty">
          <p class="meta-text">
            Některé uložené produkty už nejsou dostupné.
          </p>
        </div>

        <template v-else>
          <div class="wishlist-toolbar">
            <span class="eyebrow">{{ productCountLabel }}</span>
            <button
              class="wishlist-clear"
              type="button"
              @click="clearWishlist"
            >
              Vymazat oblíbené
            </button>
          </div>

          <div class="wishlist-grid">
            <ShopProductCard
              v-for="product in products"
              :key="product.id"
              :mode="settings.catalogue.mode"
              :product="product"
            />
          </div>
        </template>
      </div>
    </section>
  </article>
</template>

<style scoped>
.service-hero {
  padding: clamp(3rem, 7vw, 5.5rem) 0 clamp(2rem, 5vw, 3.5rem);
}

.service-hero__inner {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 1rem;
}

.service-hero__title {
  margin: 0;
}

.service-hero__tagline {
  max-width: 34rem;
  margin: 0;
  color: var(--color-ink-soft);
  line-height: 1.6;
}

.wishlist-section {
  padding-top: 0;
  padding-bottom: clamp(4rem, 8vw, 6rem);
}

.wishlist-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding-bottom: 1.2rem;
  margin-bottom: 1.8rem;
  border-bottom: 1px solid var(--color-line);
}

.wishlist-clear {
  border: 0;
  background: transparent;
  padding: 0;
  font-size: 0.72rem;
  font-weight: 500;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-ink-soft);
  cursor: pointer;
  transition: color 0.2s var(--ease);
}

.wishlist-clear:hover {
  color: var(--color-accent-deep);
}

.wishlist-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 1.4rem;
}

.wishlist-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 1.1rem;
  padding: clamp(3rem, 6vw, 4.5rem) 1.5rem;
}

.wishlist-empty .section-title {
  margin: 0;
}

.wishlist-empty .lead {
  max-width: 32rem;
  margin: 0;
  color: var(--color-ink-soft);
}

.wishlist-empty .btn {
  margin-top: 0.4rem;
}

@media (max-width: 1120px) {
  .wishlist-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .wishlist-grid {
    grid-template-columns: 1fr;
  }

  .wishlist-toolbar {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
