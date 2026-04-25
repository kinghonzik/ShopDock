<script setup lang="ts">
import type { CartLinePayload } from '~/types/storefront'

const { data: settings } = await useStorefrontSettings()
const { cart, ensureLoaded, initialized, pending, removeLine, updateLine, clear } = useStorefrontCart()

const actionError = ref<string | null>(null)

const isLoadingCart = computed(() => !initialized.value)
const checkoutDisabled = computed(() => {
  return isLoadingCart.value || cart.value.is_empty || settings.value.catalogue.mode !== 'shop'
})

const FREE_SHIPPING_THRESHOLD = 1500

const freeShippingProgress = computed(() => {
  const subtotal = cart.value.totals.sub_total?.value || 0
  const remaining = Math.max(0, FREE_SHIPPING_THRESHOLD - subtotal)
  const percent = Math.min(100, Math.round((subtotal / FREE_SHIPPING_THRESHOLD) * 100))

  return {
    remaining,
    percent,
    reached: subtotal >= FREE_SHIPPING_THRESHOLD,
  }
})

function extractErrorMessage(error: any) {
  const validation = error?.data?.errors

  if (validation && typeof validation === 'object') {
    const firstEntry = Object.values(validation)[0]

    if (Array.isArray(firstEntry) && firstEntry[0]) {
      return String(firstEntry[0])
    }
  }

  return error?.data?.message || error?.message || 'Košík se nepodařilo upravit.'
}

function variantLabel(line: CartLinePayload) {
  const options = line.variant.options.filter(Boolean)

  if (options.length) {
    return options.join(' / ')
  }

  return line.variant.option || line.variant.sku || 'Varianta'
}

async function changeQuantity(lineId: number, quantity: number) {
  actionError.value = null

  try {
    if (quantity <= 0) {
      await removeLine(lineId)
      return
    }

    await updateLine(lineId, Math.min(99, quantity))
  } catch (error: any) {
    actionError.value = extractErrorMessage(error)
  }
}

async function removeItem(lineId: number) {
  actionError.value = null

  try {
    await removeLine(lineId)
  } catch (error: any) {
    actionError.value = extractErrorMessage(error)
  }
}

async function clearCart() {
  actionError.value = null

  try {
    await clear()
  } catch (error: any) {
    actionError.value = extractErrorMessage(error)
  }
}

onMounted(() => {
  void ensureLoaded()
})

useStorefrontSeo({
  title: 'Košík',
  description: 'Přehled vybraných produktů před dokončením objednávky.',
})
</script>

<template>
  <article class="cart-page">
    <section class="service-hero">
      <div class="container service-hero__inner">
        <span class="eyebrow eyebrow--center">E-shop</span>
        <h1 class="display-title service-hero__title">
          Tvůj <em class="italic-accent">košík</em>
        </h1>
        <p class="service-hero__tagline">
          Zkontroluj výběr. Dopravu a platbu doplníš v dalším kroku.
        </p>
      </div>
    </section>

    <section class="section cart-section">
      <div class="container">
        <StoreModeNotice />

        <p v-if="actionError" class="cart-alert">
          {{ actionError }}
        </p>

        <div v-if="isLoadingCart" class="cart-empty">
          <p class="meta-text">
            Načítám košík…
          </p>
        </div>

        <div v-else-if="cart.is_empty" class="cart-empty">
          <span class="eyebrow eyebrow--center">Prázdný košík</span>
          <h2 class="section-title">
            Zatím je tu <em class="italic-accent">klid</em>
          </h2>
          <p class="lead">
            Prohlédni si katalog a přidej svou první péči.
          </p>
          <NuxtLink class="btn btn--primary" to="/eshop/products">
            Do katalogu
          </NuxtLink>
        </div>

        <div v-else class="cart-layout">
          <div class="cart-lines">
            <div class="cart-lines__head">
              <span class="eyebrow">Položky</span>
              <button :disabled="pending" type="button" class="cart-clear" @click="clearCart">
                Vyprázdnit košík
              </button>
            </div>

            <ul class="cart-lines__list">
              <li v-for="line in cart.lines" :key="line.id" class="cart-line">
                <NuxtLink
                  :to="line.product.slug ? `/eshop/products/${line.product.slug}` : '/eshop/products'"
                  class="cart-line__media"
                >
                  <img :alt="line.product.name || 'Produkt'" :src="line.product.thumbnail_url || '/uvod-2.png'">
                </NuxtLink>

                <div class="cart-line__body">
                  <div class="cart-line__top">
                    <NuxtLink
                      :to="line.product.slug ? `/eshop/products/${line.product.slug}` : '/eshop/products'"
                      class="cart-line__title"
                    >
                      {{ line.product.name }}
                    </NuxtLink>
                    <strong class="cart-line__price">
                      {{ line.line_total?.formatted || line.unit_price?.formatted || 'Cena na dotaz' }}
                    </strong>
                  </div>

                  <p class="cart-line__variant">
                    {{ variantLabel(line) }}
                  </p>

                  <div class="cart-line__controls">
                    <div class="cart-qty">
                      <button
                        :disabled="pending"
                        type="button"
                        aria-label="Snížit množství"
                        @click="changeQuantity(line.id, line.quantity - 1)"
                      >−</button>
                      <span>{{ line.quantity }}</span>
                      <button
                        :disabled="pending"
                        type="button"
                        aria-label="Zvýšit množství"
                        @click="changeQuantity(line.id, line.quantity + 1)"
                      >+</button>
                    </div>

                    <button
                      :disabled="pending"
                      type="button"
                      class="cart-line__remove"
                      @click="removeItem(line.id)"
                    >
                      Odebrat
                    </button>
                  </div>
                </div>
              </li>
            </ul>
          </div>

          <aside class="cart-summary">
            <span class="eyebrow">Souhrn</span>
            <h2 class="cart-summary__title">
              {{ cart.totals.sub_total?.formatted || '0 Kč' }}
            </h2>
            <p class="cart-summary__count">
              {{ cart.item_count }} {{ cart.item_count === 1 ? 'položka' : cart.item_count < 5 ? 'položky' : 'položek' }} · mezisoučet
            </p>

            <div class="cart-summary__progress">
              <template v-if="freeShippingProgress.reached">
                <p class="cart-summary__progress-text">
                  <span class="cart-summary__progress-badge">✓</span>
                  Máš dopravu zdarma
                </p>
              </template>
              <template v-else>
                <p class="cart-summary__progress-text">
                  Do dopravy zdarma zbývá <strong>{{ freeShippingProgress.remaining.toLocaleString('cs-CZ') }} Kč</strong>
                </p>
                <div class="cart-summary__progress-bar">
                  <span :style="{ width: `${freeShippingProgress.percent}%` }" />
                </div>
              </template>
            </div>

            <dl class="cart-summary__rows">
              <div>
                <dt>Mezisoučet</dt>
                <dd>{{ cart.totals.sub_total?.formatted || '0 Kč' }}</dd>
              </div>
              <div>
                <dt>Doprava a platba</dt>
                <dd class="cart-summary__soft">
                  Vyberete v pokladně
                </dd>
              </div>
            </dl>

            <div class="cart-summary__actions">
              <NuxtLink
                :class="{ 'is-disabled': checkoutDisabled }"
                :tabindex="checkoutDisabled ? -1 : 0"
                class="btn btn--primary cart-summary__cta"
                :to="checkoutDisabled ? '/eshop/products' : '/pokladna'"
              >
                {{ settings.catalogue.mode === 'shop' ? 'Pokračovat do pokladny' : 'Objednávky jsou vypnuté' }}
              </NuxtLink>
              <NuxtLink class="btn btn--ghost cart-summary__cta" to="/eshop/products">
                Pokračovat v nákupu
              </NuxtLink>
            </div>
          </aside>
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.cart-section {
  padding-top: 2.5rem;
}

.cart-alert {
  margin: 0 0 1.5rem;
  padding: 0.85rem 1rem;
  border: 1px solid rgba(163, 84, 64, 0.28);
  background: rgba(163, 84, 64, 0.08);
  color: #8b4b3b;
  font-size: 0.92rem;
  line-height: 1.55;
}

.cart-empty {
  display: grid;
  justify-items: center;
  gap: 1rem;
  padding: 3rem 1rem 5rem;
  text-align: center;
}

.cart-empty .btn {
  margin-top: 0.4rem;
}

.cart-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(20rem, 24rem);
  gap: 3.5rem;
  align-items: start;
}

.cart-lines__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--color-line);
}

.cart-clear {
  border: 0;
  background: transparent;
  padding: 0;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-muted);
  transition: color 0.2s var(--ease);
}

.cart-clear:hover:not(:disabled) {
  color: var(--color-ink);
}

.cart-clear:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.cart-lines__list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.cart-line {
  display: grid;
  grid-template-columns: 7rem minmax(0, 1fr);
  gap: 1.5rem;
  padding: 1.5rem 0;
  border-bottom: 1px solid var(--color-line);
}

.cart-line:last-child {
  border-bottom: 0;
}

.cart-line__media {
  display: block;
  background: var(--color-surface);
  border: 1px solid var(--color-line);
  overflow: hidden;
  aspect-ratio: 1 / 1;
}

.cart-line__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cart-line__body {
  display: grid;
  gap: 0.4rem;
  min-width: 0;
}

.cart-line__top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
}

.cart-line__title {
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 1.5rem;
  line-height: 1.2;
  color: var(--color-ink);
  transition: color 0.2s var(--ease);
}

.cart-line__title:hover {
  color: var(--color-accent-deep);
}

.cart-line__price {
  font-size: 1.05rem;
  font-weight: 600;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.cart-line__variant {
  margin: 0;
  font-size: 0.78rem;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.cart-line__controls {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: 0.65rem;
}

.cart-qty {
  display: inline-flex;
  align-items: center;
  border: 1px solid var(--color-line-strong);
}

.cart-qty button {
  width: 2.2rem;
  height: 2.2rem;
  border: 0;
  background: transparent;
  color: var(--color-ink);
  font-size: 1.05rem;
  line-height: 1;
  transition: background-color 0.18s var(--ease), color 0.18s var(--ease);
}

.cart-qty button:hover:not(:disabled) {
  background: var(--color-accent-soft);
  color: var(--color-accent-deep);
}

.cart-qty button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.cart-qty span {
  min-width: 2.2rem;
  text-align: center;
  font-weight: 600;
  font-size: 0.95rem;
  font-variant-numeric: tabular-nums;
}

.cart-line__remove {
  border: 0;
  background: transparent;
  padding: 0;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-muted);
  transition: color 0.2s var(--ease);
}

.cart-line__remove:hover:not(:disabled) {
  color: var(--color-ink);
}

.cart-line__remove:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.cart-summary {
  display: grid;
  gap: 1.1rem;
  padding: 2rem 2rem 2.25rem;
  border: 1px solid var(--color-line);
  background: var(--color-surface);
}

.cart-summary .eyebrow {
  margin-bottom: -0.3rem;
}

.cart-summary__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: clamp(2.4rem, 4vw, 3rem);
  line-height: 1;
  color: var(--color-ink);
  font-variant-numeric: tabular-nums;
}

.cart-summary__count {
  margin: 0;
  font-size: 0.85rem;
  color: var(--color-muted);
}

.cart-summary__progress {
  display: grid;
  gap: 0.5rem;
  padding-top: 1rem;
  border-top: 1px solid var(--color-line);
}

.cart-summary__progress-text {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  font-size: 0.88rem;
  color: var(--color-ink-soft);
}

.cart-summary__progress-text strong {
  color: var(--color-accent-deep);
  font-weight: 700;
}

.cart-summary__progress-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 1.2rem;
  height: 1.2rem;
  border-radius: 999px;
  background: var(--color-accent);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
}

.cart-summary__progress-bar {
  position: relative;
  height: 3px;
  background: var(--color-line);
  overflow: hidden;
}

.cart-summary__progress-bar span {
  position: absolute;
  inset: 0 auto 0 0;
  background: var(--color-accent);
  transition: width 0.4s var(--ease);
}

.cart-summary__rows {
  display: grid;
  gap: 0.7rem;
  margin: 0;
  padding-top: 1rem;
  border-top: 1px solid var(--color-line);
}

.cart-summary__rows > div {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.cart-summary__rows dt {
  font-size: 0.9rem;
  color: var(--color-muted);
}

.cart-summary__rows dd {
  margin: 0;
  text-align: right;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.cart-summary__soft {
  font-weight: 400 !important;
  color: var(--color-muted);
  font-size: 0.85rem;
}

.cart-summary__actions {
  display: grid;
  gap: 0.55rem;
  margin-top: 0.4rem;
}

.cart-summary__cta {
  width: 100%;
}

.cart-summary__cta.is-disabled {
  opacity: 0.5;
  pointer-events: none;
}

@media (max-width: 980px) {
  .cart-layout {
    grid-template-columns: 1fr;
    gap: 2rem;
  }

  .cart-summary {
    padding: 1.5rem 1.5rem 1.75rem;
  }
}

@media (max-width: 560px) {
  .cart-line {
    grid-template-columns: 5.5rem minmax(0, 1fr);
    gap: 1rem;
    padding: 1.2rem 0;
  }

  .cart-line__title {
    font-size: 1.2rem;
  }

  .cart-line__price {
    font-size: 0.95rem;
  }
}
</style>
