<script setup lang="ts">
import type { CartLinePayload } from '~/types/storefront'

const { isOpen, close } = useCartDrawer()
const { data: settings } = await useStorefrontSettings()
const { cart, ensureLoaded, initialized, pending, removeLine, updateLine } = useStorefrontCart()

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

function onKeyDown(event: KeyboardEvent) {
  if (event.key === 'Escape' && isOpen.value) {
    close()
  }
}

watch(isOpen, (value) => {
  if (!import.meta.client) {
    return
  }

  if (value) {
    void ensureLoaded()
    document.body.style.overflow = 'hidden'
  } else {
    document.body.style.overflow = ''
    actionError.value = null
  }
})

onMounted(() => {
  window.addEventListener('keydown', onKeyDown)
})

onBeforeUnmount(() => {
  if (import.meta.client) {
    window.removeEventListener('keydown', onKeyDown)
    document.body.style.overflow = ''
  }
})
</script>

<template>
  <Teleport to="body">
    <Transition name="cart-drawer">
      <div v-if="isOpen" class="cart-drawer" role="dialog" aria-modal="true" aria-label="Košík">
        <div class="cart-drawer__backdrop" @click="close" />

        <aside class="cart-drawer__panel">
          <header class="cart-drawer__header">
            <div>
              <span class="eyebrow eyebrow--plain">Košík</span>
              <h2 class="cart-drawer__title">
                <template v-if="cart.item_count">
                  {{ cart.item_count }} <span class="cart-drawer__title-meta">{{ cart.item_count === 1 ? 'položka' : cart.item_count < 5 ? 'položky' : 'položek' }}</span>
                </template>
                <template v-else>
                  Prázdno
                </template>
              </h2>
            </div>

            <button type="button" class="cart-drawer__close" aria-label="Zavřít košík" @click="close">
              <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                <path d="M5 5l14 14M19 5L5 19" />
              </svg>
            </button>
          </header>

          <div class="cart-drawer__body">
            <StoreModeNotice class="cart-drawer__notice" />

            <p v-if="actionError" class="cart-drawer__error">
              {{ actionError }}
            </p>

            <div v-if="isLoadingCart" class="cart-drawer__empty">
              <p class="meta-text">
                Načítám košík…
              </p>
            </div>

            <div v-else-if="cart.is_empty" class="cart-drawer__empty">
              <span class="eyebrow eyebrow--plain">Prázdný košík</span>
              <h3 class="cart-drawer__empty-title">
                Zatím je tu <em class="italic-accent">klid</em>
              </h3>
              <p class="meta-text">
                Prohlédni si katalog a přidej svou první péči.
              </p>
              <NuxtLink class="btn btn--primary" to="/eshop/products" @click="close">
                Do katalogu
              </NuxtLink>
            </div>

            <ul v-else class="cart-drawer__lines">
              <li v-for="line in cart.lines" :key="line.id" class="cart-drawer__line">
                <NuxtLink
                  :to="line.product.slug ? `/eshop/products/${line.product.slug}` : '/eshop/products'"
                  class="cart-drawer__line-media"
                  @click="close"
                >
                  <img :alt="line.product.name || 'Produkt'" :src="line.product.thumbnail_url || '/uvod-2.png'">
                </NuxtLink>

                <div class="cart-drawer__line-body">
                  <div class="cart-drawer__line-top">
                    <NuxtLink
                      :to="line.product.slug ? `/eshop/products/${line.product.slug}` : '/eshop/products'"
                      class="cart-drawer__line-title"
                      @click="close"
                    >
                      {{ line.product.name }}
                    </NuxtLink>
                    <button
                      :disabled="pending"
                      type="button"
                      class="cart-drawer__line-remove"
                      aria-label="Odebrat položku"
                      @click="removeItem(line.id)"
                    >
                      <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                        <path d="M5 5l14 14M19 5L5 19" />
                      </svg>
                    </button>
                  </div>

                  <p class="cart-drawer__line-variant">
                    {{ variantLabel(line) }}
                  </p>

                  <div class="cart-drawer__line-bottom">
                    <div class="cart-drawer__qty">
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

                    <strong class="cart-drawer__line-price">
                      {{ line.line_total?.formatted || line.unit_price?.formatted || 'Cena na dotaz' }}
                    </strong>
                  </div>
                </div>
              </li>
            </ul>
          </div>

          <footer v-if="!cart.is_empty && !isLoadingCart" class="cart-drawer__footer">
            <div class="cart-drawer__progress">
              <template v-if="freeShippingProgress.reached">
                <p class="cart-drawer__progress-text">
                  <span class="cart-drawer__progress-badge">✓</span>
                  Doprava zdarma
                </p>
              </template>
              <template v-else>
                <p class="cart-drawer__progress-text">
                  Do dopravy zdarma zbývá <strong>{{ freeShippingProgress.remaining.toLocaleString('cs-CZ') }} Kč</strong>
                </p>
                <div class="cart-drawer__progress-bar">
                  <span :style="{ width: `${freeShippingProgress.percent}%` }" />
                </div>
              </template>
            </div>

            <div class="cart-drawer__total">
              <span class="cart-drawer__total-label">Mezisoučet</span>
              <strong class="cart-drawer__total-value">
                {{ cart.totals.sub_total?.formatted || '0 Kč' }}
              </strong>
            </div>

            <p class="cart-drawer__total-note meta-text">
              Dopravu a platbu vybereš v pokladně.
            </p>

            <div class="cart-drawer__actions">
              <NuxtLink
                :class="{ 'is-disabled': checkoutDisabled }"
                :tabindex="checkoutDisabled ? -1 : 0"
                class="btn btn--primary cart-drawer__cta"
                :to="checkoutDisabled ? '/eshop/products' : '/pokladna'"
                @click="close"
              >
                {{ settings.catalogue.mode === 'shop' ? 'Do pokladny' : 'Objednávky vypnuté' }}
              </NuxtLink>
              <NuxtLink class="btn btn--ghost cart-drawer__secondary" to="/kosik" @click="close">
                Přejít do košíku
              </NuxtLink>
            </div>
          </footer>
        </aside>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.cart-drawer {
  position: fixed;
  inset: 0;
  z-index: 100;
  display: flex;
  justify-content: flex-end;
}

.cart-drawer__backdrop {
  position: absolute;
  inset: 0;
  background: rgba(19, 20, 16, 0.32);
  backdrop-filter: blur(4px);
  -webkit-backdrop-filter: blur(4px);
}

.cart-drawer__panel {
  position: relative;
  display: flex;
  flex-direction: column;
  width: min(28rem, 100vw);
  background: var(--color-bg);
  box-shadow: -24px 0 64px rgba(19, 20, 16, 0.18);
  max-height: 100vh;
}

.cart-drawer__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.75rem 1.75rem 1.25rem;
  border-bottom: 1px solid var(--color-line);
}

.cart-drawer__header .eyebrow {
  margin-bottom: 0.5rem;
}

.cart-drawer__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 2rem;
  line-height: 1;
  color: var(--color-ink);
}

.cart-drawer__title-meta {
  font-size: 1.2rem;
  color: var(--color-muted);
  font-style: italic;
  margin-left: 0.2rem;
}

.cart-drawer__close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.4rem;
  height: 2.4rem;
  border: 1px solid var(--color-line);
  background: transparent;
  color: var(--color-ink-soft);
  transition: color 0.2s var(--ease), border-color 0.2s var(--ease), background-color 0.2s var(--ease);
}

.cart-drawer__close:hover {
  color: var(--color-ink);
  border-color: var(--color-line-strong);
  background: var(--color-surface);
}

.cart-drawer__body {
  flex: 1;
  overflow-y: auto;
  padding: 1rem 1.75rem;
}

.cart-drawer__notice {
  margin-bottom: 0.75rem;
}

.cart-drawer__error {
  margin: 0 0 1rem;
  padding: 0.75rem 0.95rem;
  border: 1px solid rgba(163, 84, 64, 0.28);
  background: rgba(163, 84, 64, 0.08);
  color: #8b4b3b;
  font-size: 0.9rem;
  line-height: 1.55;
}

.cart-drawer__empty {
  display: grid;
  justify-items: center;
  gap: 0.8rem;
  padding: 3rem 1rem;
  text-align: center;
}

.cart-drawer__empty-title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 2rem;
  line-height: 1.15;
  color: var(--color-ink);
}

.cart-drawer__empty .btn {
  margin-top: 0.5rem;
}

.cart-drawer__lines {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
}

.cart-drawer__line {
  display: grid;
  grid-template-columns: 5.5rem minmax(0, 1fr);
  gap: 1rem;
  padding: 1.25rem 0;
  border-top: 1px solid var(--color-line);
}

.cart-drawer__line:first-child {
  border-top: 0;
  padding-top: 0.5rem;
}

.cart-drawer__line-media {
  display: block;
  background: var(--color-surface);
  border: 1px solid var(--color-line);
  overflow: hidden;
  aspect-ratio: 1 / 1;
}

.cart-drawer__line-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cart-drawer__line-body {
  display: grid;
  gap: 0.45rem;
  min-width: 0;
}

.cart-drawer__line-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}

.cart-drawer__line-title {
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 1.25rem;
  line-height: 1.2;
  color: var(--color-ink);
  transition: color 0.2s var(--ease);
}

.cart-drawer__line-title:hover {
  color: var(--color-accent-deep);
}

.cart-drawer__line-remove {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 1.9rem;
  height: 1.9rem;
  border: 0;
  background: transparent;
  color: var(--color-muted);
  transition: color 0.2s var(--ease);
}

.cart-drawer__line-remove:hover {
  color: var(--color-ink);
}

.cart-drawer__line-remove:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.cart-drawer__line-variant {
  margin: 0;
  font-size: 0.8rem;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.cart-drawer__line-bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: 0.35rem;
}

.cart-drawer__qty {
  display: inline-flex;
  align-items: center;
  border: 1px solid var(--color-line-strong);
}

.cart-drawer__qty button {
  width: 2rem;
  height: 2rem;
  border: 0;
  background: transparent;
  color: var(--color-ink);
  font-size: 1rem;
  line-height: 1;
  transition: background-color 0.18s var(--ease), color 0.18s var(--ease);
}

.cart-drawer__qty button:hover:not(:disabled) {
  background: var(--color-accent-soft);
  color: var(--color-accent-deep);
}

.cart-drawer__qty button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.cart-drawer__qty span {
  min-width: 2rem;
  text-align: center;
  font-size: 0.9rem;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.cart-drawer__line-price {
  font-size: 0.95rem;
  font-weight: 600;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.cart-drawer__footer {
  padding: 1.25rem 1.75rem 1.75rem;
  border-top: 1px solid var(--color-line);
  background: var(--color-surface);
  display: grid;
  gap: 0.85rem;
}

.cart-drawer__progress {
  display: grid;
  gap: 0.5rem;
}

.cart-drawer__progress-text {
  margin: 0;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.82rem;
  color: var(--color-ink-soft);
}

.cart-drawer__progress-text strong {
  color: var(--color-accent-deep);
  font-weight: 700;
}

.cart-drawer__progress-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 1.1rem;
  height: 1.1rem;
  border-radius: 999px;
  background: var(--color-accent);
  color: #fff;
  font-size: 0.7rem;
  font-weight: 700;
}

.cart-drawer__progress-bar {
  position: relative;
  height: 3px;
  background: var(--color-line);
  overflow: hidden;
}

.cart-drawer__progress-bar span {
  position: absolute;
  inset: 0 auto 0 0;
  background: var(--color-accent);
  transition: width 0.4s var(--ease);
}

.cart-drawer__total {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
  padding-top: 0.4rem;
  border-top: 1px solid var(--color-line);
}

.cart-drawer__total-label {
  font-size: 0.75rem;
  font-weight: 600;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.cart-drawer__total-value {
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 1.8rem;
  color: var(--color-ink);
  font-variant-numeric: tabular-nums;
}

.cart-drawer__total-note {
  margin: 0;
  font-size: 0.82rem;
}

.cart-drawer__actions {
  display: grid;
  gap: 0.5rem;
  margin-top: 0.25rem;
}

.cart-drawer__cta,
.cart-drawer__secondary {
  width: 100%;
}

.cart-drawer__cta.is-disabled {
  opacity: 0.5;
  pointer-events: none;
}

.cart-drawer-enter-active,
.cart-drawer-leave-active {
  transition: opacity 0.3s var(--ease);
}

.cart-drawer-enter-active .cart-drawer__panel,
.cart-drawer-leave-active .cart-drawer__panel {
  transition: transform 0.32s var(--ease);
}

.cart-drawer-enter-from,
.cart-drawer-leave-to {
  opacity: 0;
}

.cart-drawer-enter-from .cart-drawer__panel,
.cart-drawer-leave-to .cart-drawer__panel {
  transform: translateX(100%);
}

@media (max-width: 560px) {
  .cart-drawer__panel {
    width: 100vw;
  }

  .cart-drawer__header,
  .cart-drawer__body,
  .cart-drawer__footer {
    padding-left: 1.2rem;
    padding-right: 1.2rem;
  }

  .cart-drawer__title {
    font-size: 1.6rem;
  }
}
</style>
