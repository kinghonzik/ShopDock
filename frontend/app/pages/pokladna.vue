<script setup lang="ts">
import type { CheckoutOrderPayload } from '~/types/storefront'

const { data: settings } = await useStorefrontSettings()
const { cart, checkout, ensureLoaded, initialized, pending } = useStorefrontCart()
const completedOrderStorageKey = 'shopdock.checkout.completed-order'

const submitError = ref<string | null>(null)
const completedOrder = ref<CheckoutOrderPayload | null>(null)

const form = reactive({
  email: '',
  phone: '',
  shipping_method: '',
  payment_method: '',
  shipping_same_as_billing: true,
  note: '',
  billing_address: {
    first_name: '',
    last_name: '',
    company_name: '',
    line_one: '',
    line_two: '',
    city: '',
    postcode: '',
    country_code: 'CZ',
  },
  shipping_address: {
    first_name: '',
    last_name: '',
    company_name: '',
    line_one: '',
    line_two: '',
    city: '',
    postcode: '',
    country_code: 'CZ',
  },
})

const isLoadingCheckout = computed(() => !initialized.value)
const shippingMethods = computed(() => settings.value.shipping_methods.filter(method => method.allowed))

const availablePaymentMethods = computed(() => {
  return settings.value.payment_methods.filter((method) => {
    if (!method.allowed) {
      return false
    }

    if (!form.shipping_method || method.shipping_methods.length === 0) {
      return true
    }

    return method.shipping_methods.includes(form.shipping_method)
  })
})

const selectedShippingMethod = computed(() => {
  return shippingMethods.value.find(method => method.handle === form.shipping_method) || null
})

const selectedPaymentMethod = computed(() => {
  return availablePaymentMethods.value.find(method => method.handle === form.payment_method) || null
})

const estimatedShipping = computed(() => checkoutPrice(selectedShippingMethod.value?.price))
const estimatedPayment = computed(() => checkoutPrice(selectedPaymentMethod.value?.price))
const estimatedGrandTotal = computed(() => {
  return (cart.value.totals.sub_total?.value || 0) + estimatedShipping.value + estimatedPayment.value
})

const checkoutNotice = computed(() => {
  if (settings.value.catalogue.mode !== 'shop') {
    return 'Objednávky jsou momentálně vypnuté.'
  }

  if (!shippingMethods.value.length) {
    return 'Doprava zatím není nastavená.'
  }

  if (form.shipping_method && !availablePaymentMethods.value.length) {
    return 'Pro zvolenou dopravu není dostupná žádná platba.'
  }

  return null
})

const canSubmit = computed(() => {
  return !isLoadingCheckout.value
    && !cart.value.is_empty
    && settings.value.catalogue.mode === 'shop'
    && Boolean(form.shipping_method)
    && Boolean(form.payment_method)
    && shippingMethods.value.length > 0
    && availablePaymentMethods.value.length > 0
})

function extractErrorMessage(error: any) {
  const validation = error?.data?.errors

  if (validation && typeof validation === 'object') {
    const firstEntry = Object.values(validation)[0]

    if (Array.isArray(firstEntry) && firstEntry[0]) {
      return String(firstEntry[0])
    }
  }

  return error?.data?.message || error?.message || 'Objednávku se nepodařilo dokončit.'
}

function checkoutPrice(value: number | null | undefined) {
  if (value === null || value === undefined) {
    return 0
  }

  return value
}

function formatCurrency(value: number | null | undefined, currency = 'CZK') {
  return new Intl.NumberFormat('cs-CZ', {
    currency,
    style: 'currency',
  }).format(checkoutPrice(value))
}

function variantLabel(line: typeof cart.value.lines[number]) {
  const options = line.variant.options.filter(Boolean)

  if (options.length) {
    return options.join(' / ')
  }

  return line.variant.option || line.variant.sku || 'Varianta'
}

function persistCompletedOrder(order: CheckoutOrderPayload | null) {
  if (!import.meta.client) {
    return
  }

  if (!order) {
    window.sessionStorage.removeItem(completedOrderStorageKey)

    return
  }

  window.sessionStorage.setItem(completedOrderStorageKey, JSON.stringify(order))
}

function restoreCompletedOrder() {
  if (!import.meta.client) {
    return
  }

  const storedOrder = window.sessionStorage.getItem(completedOrderStorageKey)

  if (!storedOrder) {
    return
  }

  try {
    completedOrder.value = JSON.parse(storedOrder) as CheckoutOrderPayload
  } catch {
    persistCompletedOrder(null)
  }
}

function clearCompletedOrder() {
  completedOrder.value = null
  persistCompletedOrder(null)
}

function syncDefaultMethods() {
  if (!shippingMethods.value.some(method => method.handle === form.shipping_method)) {
    const selectedShipping = cart.value.selected.shipping_method
    const fallbackShipping = selectedShipping && shippingMethods.value.some(method => method.handle === selectedShipping)
      ? selectedShipping
      : shippingMethods.value[0]?.handle || ''

    form.shipping_method = fallbackShipping
  }

  if (!availablePaymentMethods.value.some(method => method.handle === form.payment_method)) {
    const selectedPayment = cart.value.selected.payment_method
    const fallbackPayment = selectedPayment && availablePaymentMethods.value.some(method => method.handle === selectedPayment)
      ? selectedPayment
      : availablePaymentMethods.value[0]?.handle || ''

    form.payment_method = fallbackPayment
  }
}

async function submitCheckout() {
  if (!canSubmit.value) {
    return
  }

  submitError.value = null

  try {
    completedOrder.value = await checkout({
      email: form.email,
      phone: form.phone,
      payment_method: form.payment_method,
      shipping_method: form.shipping_method,
      shipping_same_as_billing: form.shipping_same_as_billing,
      note: form.note,
      billing_address: form.billing_address,
      shipping_address: form.shipping_same_as_billing ? null : form.shipping_address,
    })
    persistCompletedOrder(completedOrder.value)

    if (import.meta.client) {
      window.scrollTo({ top: 0, behavior: 'smooth' })
    }
  } catch (error: any) {
    submitError.value = extractErrorMessage(error)
  }
}

watch([shippingMethods, availablePaymentMethods], () => {
  syncDefaultMethods()
}, { immediate: true })

watch(() => form.shipping_method, () => {
  syncDefaultMethods()
})

onMounted(async () => {
  await ensureLoaded()

  if (cart.value.is_empty) {
    restoreCompletedOrder()
  } else {
    clearCompletedOrder()
  }

  syncDefaultMethods()
})

useSeoMeta({
  title: 'Pokladna',
  description: 'Doprava, platba a dokončení objednávky.',
})
</script>

<template>
  <article>
    <section class="page-hero">
      <div class="container">
        <div class="page-hero__panel">
          <span class="eyebrow">E-shop</span>
          <h1 class="section-title">
            Pokladna
          </h1>
          <p class="lead" style="margin-top: 1rem; max-width: 42rem;">
            Vyplňte kontaktní údaje, vyberte dopravu a platbu. Objednávku dokončíte v jednom kroku.
          </p>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container checkout-layout">
        <div class="checkout-main">
          <StoreModeNotice />

          <div v-if="completedOrder" class="surface-card checkout-success">
            <span class="eyebrow">Hotovo</span>
            <h2 class="section-title">
              Objednávka {{ completedOrder.reference }}
            </h2>
            <p class="checkout-success__lead">
              Stav: <strong>{{ completedOrder.status_label }}</strong>
            </p>
            <p v-if="completedOrder.payment_instructions" class="checkout-success__instructions">
              {{ completedOrder.payment_instructions }}
            </p>

            <dl class="checkout-success__rows">
              <div v-if="completedOrder.shipping_method_name || completedOrder.shipping_method">
                <dt>Zvolená doprava</dt>
                <dd>{{ completedOrder.shipping_method_name || completedOrder.shipping_method }}</dd>
              </div>
              <div v-if="completedOrder.payment_method_name || completedOrder.payment_method">
                <dt>Zvolená platba</dt>
                <dd>{{ completedOrder.payment_method_name || completedOrder.payment_method }}</dd>
              </div>
              <div>
                <dt>Mezisoučet</dt>
                <dd>{{ completedOrder.totals.sub_total?.formatted || '0 Kč' }}</dd>
              </div>
              <div>
                <dt>Doprava</dt>
                <dd>{{ completedOrder.totals.shipping_total?.formatted || '0 Kč' }}</dd>
              </div>
              <div v-if="completedOrder.totals.payment_total">
                <dt>Platba</dt>
                <dd>{{ completedOrder.totals.payment_total.formatted }}</dd>
              </div>
              <div class="checkout-success__total">
                <dt>Celkem</dt>
                <dd>{{ completedOrder.totals.grand_total?.formatted || '0 Kč' }}</dd>
              </div>
            </dl>

            <div class="checkout-success__actions">
              <NuxtLink class="pill-button" to="/eshop/products" @click="clearCompletedOrder">
                Zpět do katalogu
              </NuxtLink>
              <NuxtLink class="ghost-button" to="/kosik" @click="clearCompletedOrder">
                Nový košík
              </NuxtLink>
            </div>
          </div>

          <div v-else-if="isLoadingCheckout" class="surface-card checkout-message">
            <p>Načítám košík a možnosti dopravy…</p>
          </div>

          <div v-else-if="cart.is_empty" class="surface-card checkout-message">
            <p>Košík je prázdný, takže zatím není co dokončit.</p>
            <NuxtLink class="pill-button" to="/eshop/products">
              Přejít do katalogu
            </NuxtLink>
          </div>

          <form v-else class="checkout-form surface-card" @submit.prevent="submitCheckout">
            <section class="checkout-section">
              <span class="eyebrow">Kontakt</span>
              <div class="checkout-grid checkout-grid--two">
                <label class="checkout-field">
                  <span>E-mail</span>
                  <input v-model.trim="form.email" autocomplete="email" required type="email">
                </label>
                <label class="checkout-field">
                  <span>Telefon</span>
                  <input v-model.trim="form.phone" autocomplete="tel" type="tel">
                </label>
              </div>
            </section>

            <section class="checkout-section">
              <span class="eyebrow">Fakturační údaje</span>
              <div class="checkout-grid checkout-grid--two">
                <label class="checkout-field">
                  <span>Jméno</span>
                  <input v-model.trim="form.billing_address.first_name" autocomplete="given-name" required type="text">
                </label>
                <label class="checkout-field">
                  <span>Příjmení</span>
                  <input v-model.trim="form.billing_address.last_name" autocomplete="family-name" required type="text">
                </label>
                <label class="checkout-field checkout-field--full">
                  <span>Firma</span>
                  <input v-model.trim="form.billing_address.company_name" autocomplete="organization" type="text">
                </label>
                <label class="checkout-field checkout-field--full">
                  <span>Ulice a číslo</span>
                  <input v-model.trim="form.billing_address.line_one" autocomplete="address-line1" required type="text">
                </label>
                <label class="checkout-field checkout-field--full">
                  <span>Upřesnění adresy</span>
                  <input v-model.trim="form.billing_address.line_two" autocomplete="address-line2" type="text">
                </label>
                <label class="checkout-field">
                  <span>Město</span>
                  <input v-model.trim="form.billing_address.city" autocomplete="address-level2" required type="text">
                </label>
                <label class="checkout-field">
                  <span>PSČ</span>
                  <input v-model.trim="form.billing_address.postcode" autocomplete="postal-code" required type="text">
                </label>
              </div>
            </section>

            <section class="checkout-section">
              <label class="checkout-toggle">
                <input v-model="form.shipping_same_as_billing" type="checkbox">
                <span aria-hidden="true" class="checkout-toggle__indicator" />
                <span>Doručovací adresa je stejná jako fakturační</span>
              </label>

              <div v-if="!form.shipping_same_as_billing" class="checkout-grid checkout-grid--two">
                <label class="checkout-field">
                  <span>Jméno</span>
                  <input v-model.trim="form.shipping_address.first_name" autocomplete="shipping given-name" type="text">
                </label>
                <label class="checkout-field">
                  <span>Příjmení</span>
                  <input v-model.trim="form.shipping_address.last_name" autocomplete="shipping family-name" type="text">
                </label>
                <label class="checkout-field checkout-field--full">
                  <span>Firma</span>
                  <input v-model.trim="form.shipping_address.company_name" autocomplete="shipping organization" type="text">
                </label>
                <label class="checkout-field checkout-field--full">
                  <span>Ulice a číslo</span>
                  <input v-model.trim="form.shipping_address.line_one" autocomplete="shipping address-line1" type="text">
                </label>
                <label class="checkout-field checkout-field--full">
                  <span>Upřesnění adresy</span>
                  <input v-model.trim="form.shipping_address.line_two" autocomplete="shipping address-line2" type="text">
                </label>
                <label class="checkout-field">
                  <span>Město</span>
                  <input v-model.trim="form.shipping_address.city" autocomplete="shipping address-level2" type="text">
                </label>
                <label class="checkout-field">
                  <span>PSČ</span>
                  <input v-model.trim="form.shipping_address.postcode" autocomplete="shipping postal-code" type="text">
                </label>
              </div>
            </section>

            <section class="checkout-section">
              <span class="eyebrow">Doprava</span>
              <div v-if="shippingMethods.length" class="checkout-options">
                <label
                  v-for="method in shippingMethods"
                  :key="method.handle"
                  :class="{ 'is-active': form.shipping_method === method.handle }"
                  class="checkout-option"
                >
                  <input v-model="form.shipping_method" :value="method.handle" type="radio">
                  <span aria-hidden="true" class="checkout-option__indicator" />
                  <div class="checkout-option__body">
                    <strong>{{ method.name }}</strong>
                    <p v-if="method.description">{{ method.description }}</p>
                  </div>
                  <span class="checkout-option__price">{{ formatCurrency(method.price, cart.currency || 'CZK') }}</span>
                </label>
              </div>
              <p v-else class="checkout-help">
                Doprava zatím není nakonfigurovaná.
              </p>
            </section>

            <section class="checkout-section">
              <span class="eyebrow">Platba</span>
              <div v-if="availablePaymentMethods.length" class="checkout-options">
                <label
                  v-for="method in availablePaymentMethods"
                  :key="method.handle"
                  :class="{ 'is-active': form.payment_method === method.handle }"
                  class="checkout-option"
                >
                  <input v-model="form.payment_method" :value="method.handle" type="radio">
                  <span aria-hidden="true" class="checkout-option__indicator" />
                  <div class="checkout-option__body">
                    <strong>{{ method.name }}</strong>
                    <p v-if="method.description">{{ method.description }}</p>
                  </div>
                  <span class="checkout-option__price">{{ formatCurrency(method.price, cart.currency || 'CZK') }}</span>
                </label>
              </div>
              <p v-else class="checkout-help">
                Pro zvolenou dopravu není dostupná žádná platba.
              </p>

              <p v-if="selectedPaymentMethod?.instructions" class="checkout-payment-note">
                {{ selectedPaymentMethod.instructions }}
              </p>
            </section>

            <section class="checkout-section">
              <span class="eyebrow">Poznámka</span>
              <label class="checkout-field">
                <span>Poznámka k objednávce</span>
                <textarea v-model.trim="form.note" rows="4" />
              </label>
            </section>

            <p v-if="checkoutNotice" class="checkout-help">
              {{ checkoutNotice }}
            </p>

            <div v-if="submitError" class="checkout-error">
              {{ submitError }}
            </div>

            <button
              :disabled="pending || !canSubmit"
              class="pill-button checkout-submit"
              type="submit"
            >
              {{ pending ? 'Dokončuji objednávku…' : 'Dokončit objednávku' }}
            </button>
          </form>
        </div>

        <aside v-if="!completedOrder && !isLoadingCheckout && !cart.is_empty" class="checkout-summary surface-card">
          <span class="eyebrow">Souhrn</span>
          <h2 class="section-title checkout-summary__title">
            {{ cart.item_count }} produktů
          </h2>

          <div class="checkout-summary__lines">
            <article v-for="line in cart.lines" :key="line.id" class="checkout-summary__line">
              <div>
                <strong>{{ line.product.name }}</strong>
                <p>{{ variantLabel(line) }} · {{ line.quantity }} ks</p>
              </div>
              <span>{{ line.line_total?.formatted || line.unit_price?.formatted || 'Cena na dotaz' }}</span>
            </article>
          </div>

          <dl class="checkout-summary__rows">
            <div>
              <dt>Mezisoučet</dt>
              <dd>{{ cart.totals.sub_total?.formatted || '0 Kč' }}</dd>
            </div>
            <div>
              <dt>Doprava</dt>
              <dd>{{ formatCurrency(estimatedShipping, cart.currency || 'CZK') }}</dd>
            </div>
            <div>
              <dt>Platba</dt>
              <dd>{{ formatCurrency(estimatedPayment, cart.currency || 'CZK') }}</dd>
            </div>
            <div class="checkout-summary__total">
              <dt>Celkem</dt>
              <dd>{{ formatCurrency(estimatedGrandTotal, cart.currency || 'CZK') }}</dd>
            </div>
          </dl>
        </aside>
      </div>
    </section>
  </article>
</template>

<style scoped>
.checkout-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(18rem, 23rem);
  gap: 1.4rem;
  align-items: start;
}

.checkout-main {
  display: grid;
  gap: 1rem;
}

.checkout-form,
.checkout-summary,
.checkout-success,
.checkout-message {
  padding: 1.25rem;
}

.checkout-message {
  display: grid;
  gap: 1rem;
  color: var(--color-muted);
}

.checkout-message p {
  margin: 0;
}

.checkout-form {
  display: grid;
  gap: 1.35rem;
}

.checkout-section {
  display: grid;
  gap: 0.9rem;
  padding-top: 1.2rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.checkout-section:first-child {
  padding-top: 0;
  border-top: 0;
}

.checkout-grid {
  display: grid;
  gap: 0.9rem;
}

.checkout-grid--two {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.checkout-field {
  display: grid;
  gap: 0.35rem;
}

.checkout-field--full {
  grid-column: 1 / -1;
}

.checkout-field span {
  color: var(--color-muted);
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.checkout-field input,
.checkout-field textarea {
  width: 100%;
  min-height: 3rem;
  border: 1px solid rgba(45, 36, 29, 0.12);
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.74);
  padding: 0.85rem 0.95rem;
  color: var(--color-ink);
}

.checkout-field input:focus,
.checkout-field textarea:focus {
  outline: none;
  border-color: rgba(181, 155, 87, 0.72);
  box-shadow: 0 0 0 4px rgba(181, 155, 87, 0.12);
}

.checkout-toggle {
  position: relative;
  display: inline-grid;
  grid-template-columns: auto auto 1fr;
  gap: 0.75rem;
  align-items: center;
  color: var(--color-ink);
  font-weight: 700;
  cursor: pointer;
}

.checkout-toggle input,
.checkout-option input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.checkout-toggle__indicator {
  position: relative;
  width: 1.15rem;
  height: 1.15rem;
  border-radius: 0.32rem;
  border: 1px solid rgba(45, 36, 29, 0.18);
  background: rgba(255, 255, 255, 0.76);
  transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
}

.checkout-toggle__indicator::after {
  content: '';
  position: absolute;
  top: 0.12rem;
  left: 0.35rem;
  width: 0.24rem;
  height: 0.5rem;
  border-right: 2px solid #fff;
  border-bottom: 2px solid #fff;
  opacity: 0;
  transform: rotate(45deg) scale(0.75);
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.checkout-toggle input:checked + .checkout-toggle__indicator {
  border-color: rgba(181, 155, 87, 0.95);
  background: rgba(181, 155, 87, 0.95);
  box-shadow: 0 0 0 4px rgba(181, 155, 87, 0.12);
}

.checkout-toggle input:checked + .checkout-toggle__indicator::after {
  opacity: 1;
  transform: rotate(45deg) scale(1);
}

.checkout-options {
  display: grid;
  gap: 0.8rem;
}

.checkout-option {
  position: relative;
  display: grid;
  grid-template-columns: auto auto minmax(0, 1fr) auto;
  gap: 0.85rem;
  align-items: start;
  padding: 1rem;
  border: 1px solid rgba(45, 36, 29, 0.1);
  border-radius: 18px;
  background: rgba(255, 255, 255, 0.54);
  cursor: pointer;
  transition: border-color 0.18s ease, background-color 0.18s ease, transform 0.18s ease;
}

.checkout-option:hover {
  transform: translateY(-1px);
}

.checkout-option.is-active {
  border-color: rgba(181, 155, 87, 0.8);
  background: rgba(181, 155, 87, 0.12);
}

.checkout-option__indicator {
  position: relative;
  width: 1.1rem;
  height: 1.1rem;
  margin-top: 0.18rem;
  border-radius: 999px;
  border: 1px solid rgba(45, 36, 29, 0.18);
  background: rgba(255, 255, 255, 0.8);
  transition: border-color 0.18s ease, background-color 0.18s ease;
}

.checkout-option__indicator::after {
  content: '';
  position: absolute;
  inset: 0.24rem;
  border-radius: 999px;
  background: rgba(181, 155, 87, 0.96);
  transform: scale(0);
  transition: transform 0.18s ease;
}

.checkout-option.is-active .checkout-option__indicator {
  border-color: rgba(181, 155, 87, 0.95);
}

.checkout-option.is-active .checkout-option__indicator::after {
  transform: scale(1);
}

.checkout-option__body {
  min-width: 0;
}

.checkout-option__body strong {
  display: block;
}

.checkout-option__body p {
  margin: 0.35rem 0 0;
  color: var(--color-muted);
  line-height: 1.65;
}

.checkout-option__price {
  white-space: nowrap;
  font-weight: 800;
}

.checkout-help,
.checkout-payment-note,
.checkout-success__instructions {
  margin: 0;
  padding: 0.95rem 1rem;
  border-radius: 18px;
  background: rgba(181, 155, 87, 0.12);
  color: var(--color-accent-deep);
  line-height: 1.75;
}

.checkout-error {
  padding: 0.95rem 1rem;
  border-radius: 18px;
  background: rgba(163, 84, 64, 0.12);
  color: #8b4b3b;
  line-height: 1.7;
}

.checkout-submit {
  width: 100%;
  min-height: 3.25rem;
}

.checkout-submit:disabled {
  opacity: 0.58;
  cursor: not-allowed;
  transform: none;
}

.checkout-summary {
  position: sticky;
  top: 6.4rem;
  display: grid;
  gap: 1rem;
}

.checkout-summary__title {
  margin-top: 0.65rem;
}

.checkout-summary__lines {
  display: grid;
  gap: 0.85rem;
}

.checkout-summary__line {
  display: flex;
  align-items: start;
  justify-content: space-between;
  gap: 1rem;
}

.checkout-summary__line p {
  margin: 0.3rem 0 0;
  color: var(--color-muted);
}

.checkout-summary__rows {
  display: grid;
  gap: 0.7rem;
  margin: 0;
  padding-top: 1rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.checkout-summary__rows div,
.checkout-summary__total,
.checkout-success__rows div {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.checkout-summary__rows dt,
.checkout-success__rows dt {
  color: var(--color-muted);
}

.checkout-summary__rows dd,
.checkout-success__rows dd {
  margin: 0;
  text-align: right;
}

.checkout-summary__total dd,
.checkout-success__total dd {
  font-size: 1.28rem;
  font-weight: 800;
}

.checkout-success {
  display: grid;
  gap: 1rem;
}

.checkout-success__lead {
  margin: 0;
}

.checkout-success__rows {
  display: grid;
  gap: 0.7rem;
  margin: 0;
}

.checkout-success__actions {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}

@media (max-width: 1040px) {
  .checkout-layout {
    grid-template-columns: 1fr;
  }

  .checkout-summary {
    position: static;
  }
}

@media (max-width: 720px) {
  .checkout-grid--two {
    grid-template-columns: 1fr;
  }

  .checkout-option,
  .checkout-summary__line,
  .checkout-summary__rows div,
  .checkout-summary__total,
  .checkout-success__rows div {
    grid-template-columns: 1fr;
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
