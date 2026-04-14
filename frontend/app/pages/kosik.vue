<script setup lang="ts">
const { data: settings } = await useStorefrontSettings()
const { cart, ensureLoaded, initialized, pending, removeLine, updateLine, clear } = useStorefrontCart()

const actionError = ref<string | null>(null)

const isLoadingCart = computed(() => !initialized.value)
const checkoutDisabled = computed(() => {
  return isLoadingCart.value || cart.value.is_empty || settings.value.catalogue.mode !== 'shop'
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

function variantLabel(line: typeof cart.value.lines[number]) {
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

useSeoMeta({
  title: 'Košík',
  description: 'Přehled vybraných produktů před dokončením objednávky.',
})
</script>

<template>
  <article>
    <section class="page-hero">
      <div class="container">
        <div class="page-hero__panel">
          <span class="eyebrow">E-shop</span>
          <h1 class="section-title">
            Košík
          </h1>
          <p class="lead" style="margin-top: 1rem; max-width: 40rem;">
            Přehled vybraných produktů. Dopravu, platbu a kontaktní údaje doplníte v pokladně.
          </p>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container cart-layout">
        <div class="cart-main">
          <StoreModeNotice />

          <div v-if="actionError" class="surface-card cart-message cart-message--error">
            {{ actionError }}
          </div>

          <div v-if="isLoadingCart" class="surface-card cart-message">
            Načítám košík…
          </div>

          <div v-else-if="cart.is_empty" class="surface-card cart-message">
            <p>Košík je zatím prázdný.</p>
            <NuxtLink class="pill-button" to="/eshop/products">
              Pokračovat do katalogu
            </NuxtLink>
          </div>

          <div v-else class="cart-lines surface-card">
            <article v-for="line in cart.lines" :key="line.id" class="cart-line">
              <NuxtLink :to="line.product.slug ? `/eshop/products/${line.product.slug}` : '/eshop/products'" class="cart-line__media">
                <img :alt="line.product.name || 'Produkt'" :src="line.product.thumbnail_url || '/uvod-2.png'">
              </NuxtLink>

              <div class="cart-line__body">
                <div class="cart-line__top">
                  <div>
                    <h2 class="cart-line__title">
                      <NuxtLink :to="line.product.slug ? `/eshop/products/${line.product.slug}` : '/eshop/products'">
                        {{ line.product.name }}
                      </NuxtLink>
                    </h2>
                    <p class="cart-line__variant">
                      {{ variantLabel(line) }}
                    </p>
                  </div>

                  <strong class="cart-line__price">
                    {{ line.line_total?.formatted || line.unit_price?.formatted || 'Cena na dotaz' }}
                  </strong>
                </div>

                <div class="cart-line__controls">
                  <div class="cart-line__quantity">
                    <button :disabled="pending" type="button" @click="changeQuantity(line.id, line.quantity - 1)">
                      -
                    </button>
                    <span>{{ line.quantity }}</span>
                    <button :disabled="pending" type="button" @click="changeQuantity(line.id, line.quantity + 1)">
                      +
                    </button>
                  </div>

                  <button :disabled="pending" class="ghost-button cart-line__remove" type="button" @click="removeItem(line.id)">
                    Odebrat
                  </button>
                </div>
              </div>
            </article>
          </div>
        </div>

        <aside class="cart-summary surface-card">
          <template v-if="isLoadingCart">
            <span class="eyebrow">Souhrn</span>
            <h2 class="section-title cart-summary__title">
              Košík
            </h2>
            <p class="meta-text">
              Načítám položky a cenu objednávky.
            </p>
          </template>

          <template v-else>
            <span class="eyebrow">Souhrn</span>
            <h2 class="section-title cart-summary__title">
              {{ cart.item_count }} ks
            </h2>

            <dl class="cart-summary__rows">
              <div>
                <dt>Mezisoučet</dt>
                <dd>{{ cart.totals.sub_total?.formatted || '0 Kč' }}</dd>
              </div>
              <div>
                <dt>Doprava a platba</dt>
                <dd>Vyberete v pokladně</dd>
              </div>
            </dl>

            <div class="cart-summary__total">
              <span>Aktuální součet</span>
              <strong>{{ cart.totals.grand_total?.formatted || cart.totals.sub_total?.formatted || '0 Kč' }}</strong>
            </div>

            <div class="cart-summary__actions">
              <NuxtLink
                :class="{ 'is-disabled': checkoutDisabled }"
                :tabindex="checkoutDisabled ? -1 : 0"
                class="pill-button cart-summary__button"
                :to="checkoutDisabled ? '/eshop/products' : '/pokladna'"
              >
                {{ settings.catalogue.mode === 'shop' ? 'Pokračovat do pokladny' : 'Objednávky jsou vypnuté' }}
              </NuxtLink>
              <button :disabled="pending || cart.is_empty" class="ghost-button cart-summary__button" type="button" @click="clearCart">
                Vyprázdnit košík
              </button>
            </div>
          </template>
        </aside>
      </div>
    </section>
  </article>
</template>

<style scoped>
.cart-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(18rem, 22rem);
  gap: 1.4rem;
  align-items: start;
}

.cart-main {
  display: grid;
  gap: 1rem;
}

.cart-message,
.cart-lines,
.cart-summary {
  padding: 1.2rem;
}

.cart-message {
  display: grid;
  gap: 1rem;
  color: var(--color-muted);
}

.cart-message p {
  margin: 0;
}

.cart-message--error {
  background: rgba(163, 84, 64, 0.08);
  color: #8b4b3b;
}

.cart-lines {
  display: grid;
}

.cart-line {
  display: grid;
  grid-template-columns: 8rem minmax(0, 1fr);
  gap: 1.15rem;
  padding: 1rem 0;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.cart-line:first-child {
  padding-top: 0;
  border-top: 0;
}

.cart-line__media {
  display: block;
  border-radius: 16px;
  overflow: hidden;
  background: linear-gradient(180deg, #f7f0e6, #efe5d7);
}

.cart-line__media img {
  width: 100%;
  aspect-ratio: 1 / 1;
  object-fit: cover;
}

.cart-line__body {
  display: grid;
  gap: 1rem;
}

.cart-line__top {
  display: flex;
  align-items: start;
  justify-content: space-between;
  gap: 1rem;
}

.cart-line__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: 2rem;
  line-height: 1;
}

.cart-line__variant {
  margin: 0.45rem 0 0;
  color: var(--color-muted);
}

.cart-line__price {
  white-space: nowrap;
}

.cart-line__controls {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.cart-line__quantity {
  display: inline-flex;
  align-items: center;
  gap: 0.7rem;
}

.cart-line__quantity button {
  width: 2.35rem;
  height: 2.35rem;
  border: 1px solid rgba(45, 36, 29, 0.12);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.72);
  color: var(--color-ink);
  font-size: 1.15rem;
}

.cart-line__quantity span {
  min-width: 1.6rem;
  text-align: center;
  font-weight: 700;
}

.cart-line__remove {
  min-height: 2.7rem;
}

.cart-line__quantity button:disabled,
.cart-line__remove:disabled,
.cart-summary__button:disabled {
  opacity: 0.58;
  cursor: not-allowed;
  transform: none;
}

.cart-summary {
  position: sticky;
  top: 6.4rem;
  display: grid;
  gap: 1rem;
}

.cart-summary__title {
  margin-top: 0.65rem;
}

.cart-summary__rows {
  display: grid;
  gap: 0.8rem;
  margin: 0;
}

.cart-summary__rows div,
.cart-summary__total {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.cart-summary__rows dt {
  color: var(--color-muted);
}

.cart-summary__rows dd {
  margin: 0;
  text-align: right;
}

.cart-summary__total {
  padding-top: 1rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.cart-summary__total strong {
  font-size: 1.3rem;
}

.cart-summary__actions {
  display: grid;
  gap: 0.75rem;
}

.cart-summary__button {
  width: 100%;
}

.cart-summary__button.is-disabled {
  opacity: 0.58;
  pointer-events: none;
}

@media (max-width: 980px) {
  .cart-layout {
    grid-template-columns: 1fr;
  }

  .cart-summary {
    position: static;
  }
}

@media (max-width: 720px) {
  .cart-line {
    grid-template-columns: 1fr;
  }

  .cart-line__top,
  .cart-line__controls,
  .cart-summary__rows div,
  .cart-summary__total {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
