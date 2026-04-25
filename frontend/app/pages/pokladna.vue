<script setup lang="ts">
import type { CartLinePayload, CheckoutOrderPayload } from '~/types/storefront'

const { data: settings } = await useStorefrontSettings()
const { cart, checkout, ensureLoaded, initialized, pending } = useStorefrontCart()
const completedOrderStorageKey = 'shopdock.checkout.completed-order'

const submitError = ref<string | null>(null)
const completedOrder = ref<CheckoutOrderPayload | null>(null)
const openStep = ref<number>(1)
const visitedSteps = ref<Set<number>>(new Set([1]))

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

const emailValid = computed(() => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email))

const step1Valid = computed(() => emailValid.value)

const step2Valid = computed(() => {
  const b = form.billing_address
  const baseValid = Boolean(b.first_name && b.last_name && b.line_one && b.city && b.postcode)

  if (form.shipping_same_as_billing) {
    return baseValid
  }

  const s = form.shipping_address
  return baseValid && Boolean(s.first_name && s.last_name && s.line_one && s.city && s.postcode)
})

const step3Valid = computed(() => {
  return Boolean(form.shipping_method && form.payment_method)
    && shippingMethods.value.length > 0
    && availablePaymentMethods.value.length > 0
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
    && step1Valid.value
    && step2Valid.value
    && step3Valid.value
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
    maximumFractionDigits: 0,
  }).format(checkoutPrice(value))
}

function variantLabel(line: CartLinePayload) {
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

function continueToStep(step: number) {
  openStep.value = step
  visitedSteps.value.add(step)
  if (import.meta.client) {
    nextTick(() => {
      const el = document.getElementById(`checkout-step-${step}`)
      el?.scrollIntoView({ behavior: 'smooth', block: 'start' })
    })
  }
}

function toggleStep(step: number) {
  openStep.value = openStep.value === step ? 0 : step
  if (openStep.value === step) {
    visitedSteps.value.add(step)
  }
}

function isStepComplete(step: number, valid: boolean) {
  return valid && visitedSteps.value.has(step) && openStep.value !== step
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

const billingSummary = computed(() => {
  const b = form.billing_address
  const parts = [`${b.first_name} ${b.last_name}`.trim(), b.line_one, `${b.postcode} ${b.city}`.trim()]
  return parts.filter(Boolean).join(' · ')
})

const deliverySummary = computed(() => {
  const parts: string[] = []

  if (selectedShippingMethod.value) {
    parts.push(selectedShippingMethod.value.name)
  }

  if (selectedPaymentMethod.value) {
    parts.push(selectedPaymentMethod.value.name)
  }

  return parts.join(' · ')
})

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

useStorefrontSeo({
  title: 'Pokladna',
  description: 'Doprava, platba a dokončení objednávky.',
})
</script>

<template>
  <article class="checkout-page">
    <section class="service-hero">
      <div class="container service-hero__inner">
        <span class="eyebrow eyebrow--center">Pokladna</span>
        <h1 class="display-title service-hero__title">
          Za chvíli <em class="italic-accent">hotovo</em>
        </h1>
        <p class="service-hero__tagline">
          Tři krátké kroky a objednávka je na cestě.
        </p>
      </div>
    </section>

    <section class="section checkout-section">
      <div class="container">
        <StoreModeNotice />

        <div v-if="completedOrder" class="checkout-success">
          <span class="eyebrow eyebrow--center">Hotovo</span>
          <h2 class="section-title checkout-success__title">
            Objednávka <em class="italic-accent">{{ completedOrder.reference }}</em>
          </h2>
          <p class="checkout-success__lead">
            Stav: <strong>{{ completedOrder.status_label }}</strong>
          </p>
          <p v-if="completedOrder.payment_instructions" class="checkout-success__instructions">
            {{ completedOrder.payment_instructions }}
          </p>

          <dl class="checkout-success__rows">
            <div v-if="completedOrder.shipping_method_name || completedOrder.shipping_method">
              <dt>Doprava</dt>
              <dd>{{ completedOrder.shipping_method_name || completedOrder.shipping_method }}</dd>
            </div>
            <div v-if="completedOrder.payment_method_name || completedOrder.payment_method">
              <dt>Platba</dt>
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
            <NuxtLink class="btn btn--primary" to="/eshop/products" @click="clearCompletedOrder">
              Zpět do katalogu
            </NuxtLink>
            <NuxtLink class="btn btn--ghost" to="/kosik" @click="clearCompletedOrder">
              Nový košík
            </NuxtLink>
          </div>
        </div>

        <div v-else-if="isLoadingCheckout" class="checkout-empty">
          <p class="meta-text">
            Načítám košík a možnosti dopravy…
          </p>
        </div>

        <div v-else-if="cart.is_empty" class="checkout-empty">
          <span class="eyebrow eyebrow--center">Prázdný košík</span>
          <h2 class="section-title">
            Košík je <em class="italic-accent">prázdný</em>
          </h2>
          <p class="lead">
            Bez položek zatím není co dokončovat.
          </p>
          <NuxtLink class="btn btn--primary" to="/eshop/products">
            Do katalogu
          </NuxtLink>
        </div>

        <div v-else class="checkout-layout">
          <form class="checkout-main" @submit.prevent="submitCheckout">
            <!-- Krok 1 -->
            <section id="checkout-step-1" :class="['checkout-step', { 'is-open': openStep === 1, 'is-complete': isStepComplete(1, step1Valid)}]">
              <button type="button" class="checkout-step__head" @click="toggleStep(1)">
                <span class="checkout-step__badge">
                  <span v-if="isStepComplete(1, step1Valid)" aria-hidden="true">✓</span>
                  <span v-else>1</span>
                </span>
                <span class="checkout-step__heading">
                  <span class="checkout-step__label">Kontakt</span>
                  <span v-if="isStepComplete(1, step1Valid)" class="checkout-step__summary">
                    {{ form.email }}
                  </span>
                </span>
                <span class="checkout-step__edit">
                  {{ isStepComplete(1, step1Valid) ? 'Změnit' : '' }}
                </span>
              </button>

              <div v-show="openStep === 1" class="checkout-step__body">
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

                <div class="checkout-step__actions">
                  <button
                    :disabled="!step1Valid"
                    type="button"
                    class="btn btn--primary"
                    @click="continueToStep(2)"
                  >
                    Pokračovat
                  </button>
                </div>
              </div>
            </section>

            <!-- Krok 2 -->
            <section id="checkout-step-2" :class="['checkout-step', { 'is-open': openStep === 2, 'is-complete': isStepComplete(2, step2Valid)}]">
              <button type="button" class="checkout-step__head" @click="toggleStep(2)">
                <span class="checkout-step__badge">
                  <span v-if="isStepComplete(2, step2Valid)" aria-hidden="true">✓</span>
                  <span v-else>2</span>
                </span>
                <span class="checkout-step__heading">
                  <span class="checkout-step__label">Doručení</span>
                  <span v-if="isStepComplete(2, step2Valid)" class="checkout-step__summary">
                    {{ billingSummary }}
                  </span>
                </span>
                <span class="checkout-step__edit">
                  {{ isStepComplete(2, step2Valid) ? 'Změnit' : '' }}
                </span>
              </button>

              <div v-show="openStep === 2" class="checkout-step__body">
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
                    <span>Firma <span class="checkout-field__hint">nepovinné</span></span>
                    <input v-model.trim="form.billing_address.company_name" autocomplete="organization" type="text">
                  </label>
                  <label class="checkout-field checkout-field--full">
                    <span>Ulice a číslo</span>
                    <input v-model.trim="form.billing_address.line_one" autocomplete="address-line1" required type="text">
                  </label>
                  <label class="checkout-field checkout-field--full">
                    <span>Upřesnění adresy <span class="checkout-field__hint">nepovinné</span></span>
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

                <label class="checkout-toggle">
                  <input v-model="form.shipping_same_as_billing" type="checkbox">
                  <span aria-hidden="true" class="checkout-toggle__indicator" />
                  <span>Doručovací adresa je stejná jako fakturační</span>
                </label>

                <div v-if="!form.shipping_same_as_billing" class="checkout-grid checkout-grid--two">
                  <label class="checkout-field">
                    <span>Jméno</span>
                    <input v-model.trim="form.shipping_address.first_name" autocomplete="shipping given-name" required type="text">
                  </label>
                  <label class="checkout-field">
                    <span>Příjmení</span>
                    <input v-model.trim="form.shipping_address.last_name" autocomplete="shipping family-name" required type="text">
                  </label>
                  <label class="checkout-field checkout-field--full">
                    <span>Firma <span class="checkout-field__hint">nepovinné</span></span>
                    <input v-model.trim="form.shipping_address.company_name" autocomplete="shipping organization" type="text">
                  </label>
                  <label class="checkout-field checkout-field--full">
                    <span>Ulice a číslo</span>
                    <input v-model.trim="form.shipping_address.line_one" autocomplete="shipping address-line1" required type="text">
                  </label>
                  <label class="checkout-field checkout-field--full">
                    <span>Upřesnění adresy <span class="checkout-field__hint">nepovinné</span></span>
                    <input v-model.trim="form.shipping_address.line_two" autocomplete="shipping address-line2" type="text">
                  </label>
                  <label class="checkout-field">
                    <span>Město</span>
                    <input v-model.trim="form.shipping_address.city" autocomplete="shipping address-level2" required type="text">
                  </label>
                  <label class="checkout-field">
                    <span>PSČ</span>
                    <input v-model.trim="form.shipping_address.postcode" autocomplete="shipping postal-code" required type="text">
                  </label>
                </div>

                <div class="checkout-step__actions">
                  <button
                    :disabled="!step2Valid"
                    type="button"
                    class="btn btn--primary"
                    @click="continueToStep(3)"
                  >
                    Pokračovat
                  </button>
                </div>
              </div>
            </section>

            <!-- Krok 3 -->
            <section id="checkout-step-3" :class="['checkout-step', { 'is-open': openStep === 3, 'is-complete': isStepComplete(3, step3Valid)}]">
              <button type="button" class="checkout-step__head" @click="toggleStep(3)">
                <span class="checkout-step__badge">
                  <span v-if="isStepComplete(3, step3Valid)" aria-hidden="true">✓</span>
                  <span v-else>3</span>
                </span>
                <span class="checkout-step__heading">
                  <span class="checkout-step__label">Doprava a platba</span>
                  <span v-if="isStepComplete(3, step3Valid)" class="checkout-step__summary">
                    {{ deliverySummary }}
                  </span>
                </span>
                <span class="checkout-step__edit">
                  {{ isStepComplete(3, step3Valid) ? 'Změnit' : '' }}
                </span>
              </button>

              <div v-show="openStep === 3" class="checkout-step__body">
                <div class="checkout-sub">
                  <span class="eyebrow eyebrow--plain">Doprava</span>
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
                </div>

                <div class="checkout-sub">
                  <span class="eyebrow eyebrow--plain">Platba</span>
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
                </div>

                <div class="checkout-sub">
                  <span class="eyebrow eyebrow--plain">Poznámka <span class="checkout-field__hint">nepovinné</span></span>
                  <label class="checkout-field">
                    <textarea v-model.trim="form.note" rows="3" placeholder="Např. preferovaný čas doručení…" />
                  </label>
                </div>

                <p v-if="checkoutNotice" class="checkout-help">
                  {{ checkoutNotice }}
                </p>

                <div v-if="submitError" class="checkout-error">
                  {{ submitError }}
                </div>

                <div class="checkout-step__actions checkout-step__actions--final">
                  <button
                    :disabled="pending || !canSubmit"
                    class="btn btn--primary checkout-submit"
                    type="submit"
                  >
                    {{ pending ? 'Dokončuji objednávku…' : 'Dokončit objednávku' }}
                  </button>
                  <p class="checkout-terms">
                    Dokončením souhlasíte s <NuxtLink to="/obchodni-podminky">obchodními podmínkami</NuxtLink>.
                  </p>
                </div>
              </div>
            </section>
          </form>

          <aside class="checkout-summary">
            <span class="eyebrow">Souhrn</span>
            <h2 class="checkout-summary__title">
              {{ formatCurrency(estimatedGrandTotal, cart.currency || 'CZK') }}
            </h2>
            <p class="checkout-summary__count">
              {{ cart.item_count }} {{ cart.item_count === 1 ? 'položka' : cart.item_count < 5 ? 'položky' : 'položek' }} · celkem
            </p>

            <ul class="checkout-summary__lines">
              <li v-for="line in cart.lines" :key="line.id" class="checkout-summary__line">
                <NuxtLink
                  :to="line.product.slug ? `/eshop/products/${line.product.slug}` : '/eshop/products'"
                  class="checkout-summary__media"
                >
                  <img :alt="line.product.name || 'Produkt'" :src="line.product.thumbnail_url || '/uvod-2.png'">
                </NuxtLink>
                <div class="checkout-summary__line-body">
                  <strong>{{ line.product.name }}</strong>
                  <p class="checkout-summary__meta">
                    <span>{{ variantLabel(line) }}</span>
                    <span class="checkout-summary__qty">{{ line.quantity }} ks</span>
                  </p>
                </div>
                <span class="checkout-summary__line-price">
                  {{ line.line_total?.formatted || line.unit_price?.formatted || '—' }}
                </span>
              </li>
            </ul>

            <dl class="checkout-summary__rows">
              <div>
                <dt>Mezisoučet</dt>
                <dd>{{ cart.totals.sub_total?.formatted || '0 Kč' }}</dd>
              </div>
              <div>
                <dt>Doprava</dt>
                <dd>{{ formatCurrency(estimatedShipping, cart.currency || 'CZK') }}</dd>
              </div>
              <div v-if="estimatedPayment">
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
      </div>
    </section>

    <!-- Mobile sticky bottom bar -->
    <div
      v-if="!completedOrder && !isLoadingCheckout && !cart.is_empty"
      class="checkout-bottom-bar"
    >
      <div class="checkout-bottom-bar__inner">
        <div class="checkout-bottom-bar__total">
          <span>Celkem</span>
          <strong>{{ formatCurrency(estimatedGrandTotal, cart.currency || 'CZK') }}</strong>
        </div>
        <button
          :disabled="pending || !canSubmit"
          class="btn btn--primary checkout-bottom-bar__cta"
          type="button"
          @click="submitCheckout"
        >
          {{ pending ? 'Odesílám…' : canSubmit ? 'Dokončit' : 'Vyplň formulář' }}
        </button>
      </div>
    </div>
  </article>
</template>

<style scoped>
.checkout-section {
  padding-top: 2.5rem;
  padding-bottom: 7rem;
}

.checkout-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(22rem, 26rem);
  gap: 3.5rem;
  align-items: start;
  margin-top: 1.5rem;
}

.checkout-main {
  display: grid;
  gap: 0;
}

.checkout-empty,
.checkout-success {
  display: grid;
  justify-items: center;
  gap: 1rem;
  padding: 3rem 1rem 5rem;
  text-align: center;
}

.checkout-success__title {
  margin-top: 0.2rem;
}

.checkout-success__lead {
  margin: 0;
  color: var(--color-ink-soft);
}

.checkout-success__instructions {
  margin: 0.5rem auto;
  padding: 1rem 1.25rem;
  background: var(--color-accent-soft);
  color: var(--color-accent-deep);
  line-height: 1.75;
  max-width: 44rem;
}

.checkout-success__rows {
  display: grid;
  gap: 0.6rem;
  margin: 1.2rem auto 0;
  padding: 1.25rem 1.5rem;
  border: 1px solid var(--color-line);
  background: var(--color-surface);
  min-width: min(28rem, 100%);
  text-align: left;
}

.checkout-success__rows > div {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.checkout-success__rows dt {
  color: var(--color-muted);
  font-size: 0.9rem;
}

.checkout-success__rows dd {
  margin: 0;
  font-weight: 600;
}

.checkout-success__total {
  padding-top: 0.75rem;
  border-top: 1px solid var(--color-line);
}

.checkout-success__total dd {
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.6rem;
  font-weight: 500;
}

.checkout-success__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.75rem;
  margin-top: 1rem;
}

/* Steps */

.checkout-step {
  border-top: 1px solid var(--color-line);
  scroll-margin-top: 6rem;
}

.checkout-step:last-child {
  border-bottom: 1px solid var(--color-line);
}

.checkout-step__head {
  width: 100%;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 1.25rem;
  align-items: center;
  padding: 1.6rem 0;
  border: 0;
  background: transparent;
  text-align: left;
  color: var(--color-ink);
}

.checkout-step__badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.2rem;
  height: 2.2rem;
  border-radius: 999px;
  border: 1px solid var(--color-line-strong);
  background: var(--color-surface);
  color: var(--color-ink-soft);
  font-size: 0.85rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  transition: all 0.2s var(--ease);
}

.checkout-step.is-open .checkout-step__badge {
  background: var(--color-ink);
  color: var(--color-bg);
  border-color: var(--color-ink);
}

.checkout-step.is-complete .checkout-step__badge {
  background: var(--color-accent);
  color: #fff;
  border-color: var(--color-accent);
}

.checkout-step__heading {
  display: grid;
  gap: 0.25rem;
  min-width: 0;
}

.checkout-step__label {
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 1.45rem;
  line-height: 1.15;
  color: var(--color-ink);
}

.checkout-step__summary {
  font-size: 0.88rem;
  color: var(--color-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.checkout-step__edit {
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
  transition: color 0.2s var(--ease);
  min-width: 3.5rem;
  text-align: right;
}

.checkout-step__head:hover .checkout-step__edit {
  color: var(--color-ink);
}

.checkout-step__body {
  display: grid;
  gap: 1.35rem;
  padding: 0.25rem 0 2rem;
}

.checkout-step__actions {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-top: 0.25rem;
}

.checkout-step__actions--final {
  flex-direction: column;
  align-items: stretch;
  gap: 0.8rem;
}

.checkout-sub {
  display: grid;
  gap: 0.8rem;
}

.checkout-sub + .checkout-sub {
  padding-top: 1.5rem;
  border-top: 1px dashed var(--color-line);
}

/* Fields */

.checkout-grid {
  display: grid;
  gap: 1rem;
}

.checkout-grid--two {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.checkout-field {
  display: grid;
  gap: 0.4rem;
}

.checkout-field--full {
  grid-column: 1 / -1;
}

.checkout-field > span {
  color: var(--color-muted);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.22em;
  text-transform: uppercase;
}

.checkout-field__hint {
  font-weight: 500;
  letter-spacing: 0.14em;
  color: var(--color-muted);
  margin-left: 0.4rem;
  text-transform: none;
  font-size: 0.7rem;
}

.checkout-field input,
.checkout-field textarea {
  width: 100%;
  min-height: 3rem;
  border: 1px solid var(--color-line-strong);
  background: var(--color-surface);
  padding: 0.85rem 0.95rem;
  color: var(--color-ink);
  font-family: inherit;
  transition: border-color 0.2s var(--ease), box-shadow 0.2s var(--ease);
}

.checkout-field textarea {
  min-height: 4.5rem;
  line-height: 1.55;
  resize: vertical;
}

.checkout-field input:focus,
.checkout-field textarea:focus {
  outline: none;
  border-color: var(--color-accent);
  box-shadow: 0 0 0 3px var(--color-accent-soft);
}

/* Toggle (checkbox) */

.checkout-toggle {
  position: relative;
  display: inline-grid;
  grid-template-columns: auto auto 1fr;
  gap: 0.7rem;
  align-items: center;
  color: var(--color-ink);
  font-size: 0.92rem;
  font-weight: 500;
  cursor: pointer;
  padding: 0.25rem 0;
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
  border: 1px solid var(--color-line-strong);
  background: var(--color-surface);
  transition: border-color 0.18s var(--ease), background-color 0.18s var(--ease);
}

.checkout-toggle__indicator::after {
  content: '';
  position: absolute;
  top: 0.12rem;
  left: 0.37rem;
  width: 0.24rem;
  height: 0.55rem;
  border-right: 2px solid #fff;
  border-bottom: 2px solid #fff;
  opacity: 0;
  transform: rotate(45deg) scale(0.75);
  transition: opacity 0.18s var(--ease), transform 0.18s var(--ease);
}

.checkout-toggle input:checked + .checkout-toggle__indicator {
  border-color: var(--color-accent);
  background: var(--color-accent);
}

.checkout-toggle input:checked + .checkout-toggle__indicator::after {
  opacity: 1;
  transform: rotate(45deg) scale(1);
}

/* Radio options */

.checkout-options {
  display: grid;
  gap: 0.6rem;
}

.checkout-option {
  position: relative;
  display: grid;
  grid-template-columns: auto auto minmax(0, 1fr) auto;
  gap: 0.85rem;
  align-items: start;
  padding: 1.1rem 1.2rem;
  border: 1px solid var(--color-line-strong);
  background: var(--color-surface);
  cursor: pointer;
  transition: border-color 0.18s var(--ease), background-color 0.18s var(--ease);
}

.checkout-option:hover {
  border-color: var(--color-accent);
}

.checkout-option.is-active {
  border-color: var(--color-accent);
  background: var(--color-accent-soft);
}

.checkout-option__indicator {
  position: relative;
  width: 1.15rem;
  height: 1.15rem;
  margin-top: 0.18rem;
  border-radius: 999px;
  border: 1px solid var(--color-line-strong);
  background: var(--color-surface);
  transition: border-color 0.18s var(--ease);
}

.checkout-option__indicator::after {
  content: '';
  position: absolute;
  inset: 0.22rem;
  border-radius: 999px;
  background: var(--color-accent);
  transform: scale(0);
  transition: transform 0.18s var(--ease);
}

.checkout-option.is-active .checkout-option__indicator {
  border-color: var(--color-accent);
}

.checkout-option.is-active .checkout-option__indicator::after {
  transform: scale(1);
}

.checkout-option__body {
  min-width: 0;
}

.checkout-option__body strong {
  display: block;
  color: var(--color-ink);
}

.checkout-option__body p {
  margin: 0.3rem 0 0;
  color: var(--color-muted);
  font-size: 0.88rem;
  line-height: 1.55;
}

.checkout-option__price {
  white-space: nowrap;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.checkout-help,
.checkout-payment-note {
  margin: 0;
  padding: 0.9rem 1rem;
  background: var(--color-accent-soft);
  color: var(--color-accent-deep);
  line-height: 1.65;
  font-size: 0.92rem;
}

.checkout-error {
  margin: 0;
  padding: 0.9rem 1rem;
  border: 1px solid rgba(163, 84, 64, 0.28);
  background: rgba(163, 84, 64, 0.08);
  color: #8b4b3b;
  line-height: 1.55;
  font-size: 0.92rem;
}

.checkout-submit {
  width: 100%;
  min-height: 3.4rem;
}

.checkout-submit:disabled,
.checkout-step__actions .btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.checkout-terms {
  margin: 0;
  font-size: 0.8rem;
  color: var(--color-muted);
  text-align: center;
}

.checkout-terms a {
  color: var(--color-accent-deep);
  border-bottom: 1px solid currentColor;
}

/* Summary aside */

.checkout-summary {
  display: grid;
  gap: 1rem;
  padding: 1.75rem 1.75rem 2rem;
  border: 1px solid var(--color-line);
  background: var(--color-surface);
}

.checkout-summary .eyebrow {
  margin-bottom: -0.3rem;
}

.checkout-summary__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: clamp(2.2rem, 3.5vw, 2.8rem);
  line-height: 1;
  color: var(--color-ink);
  font-variant-numeric: tabular-nums;
}

.checkout-summary__count {
  margin: 0;
  font-size: 0.85rem;
  color: var(--color-muted);
}

.checkout-summary__lines {
  list-style: none;
  margin: 0;
  padding: 1rem 0 0;
  border-top: 1px solid var(--color-line);
  display: grid;
  gap: 0.9rem;
}

.checkout-summary__line {
  display: grid;
  grid-template-columns: 3.4rem minmax(0, 1fr) auto;
  gap: 0.85rem;
  align-items: center;
}

.checkout-summary__media {
  position: relative;
  display: block;
  aspect-ratio: 1 / 1;
  border: 1px solid var(--color-line);
  background: var(--color-surface);
  overflow: hidden;
}

.checkout-summary__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.checkout-summary__meta {
  margin: 0;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
}

.checkout-summary__meta > span:first-child {
  font-size: 0.72rem;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.checkout-summary__qty {
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.1em;
  color: var(--color-ink-soft);
  padding: 0.18rem 0.5rem;
  border: 1px solid var(--color-line);
  border-radius: 999px;
  background: var(--color-surface);
}

.checkout-summary__line-body {
  min-width: 0;
  display: grid;
  gap: 0.15rem;
}

.checkout-summary__line-body strong {
  font-size: 0.92rem;
  font-weight: 600;
  color: var(--color-ink);
  line-height: 1.3;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.checkout-summary__line-body p {
  margin: 0;
  font-size: 0.75rem;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.checkout-summary__line-price {
  font-size: 0.9rem;
  font-weight: 600;
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}

.checkout-summary__rows {
  display: grid;
  gap: 0.65rem;
  margin: 0;
  padding-top: 1rem;
  border-top: 1px solid var(--color-line);
}

.checkout-summary__rows > div {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.checkout-summary__rows dt {
  color: var(--color-muted);
  font-size: 0.9rem;
}

.checkout-summary__rows dd {
  margin: 0;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.checkout-summary__total {
  padding-top: 0.8rem;
  border-top: 1px solid var(--color-line);
}

.checkout-summary__total dt {
  color: var(--color-ink);
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  font-size: 0.78rem;
}

.checkout-summary__total dd {
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.7rem;
  font-weight: 500;
}

/* Mobile sticky bottom bar */

.checkout-bottom-bar {
  display: none;
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 30;
  background: var(--color-bg);
  border-top: 1px solid var(--color-line);
  box-shadow: 0 -12px 32px rgba(19, 20, 16, 0.08);
}

.checkout-bottom-bar__inner {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-items: center;
  gap: 1rem;
  padding: 0.75rem 1.2rem calc(0.75rem + env(safe-area-inset-bottom, 0px));
  max-width: 40rem;
  margin: 0 auto;
}

.checkout-bottom-bar__total {
  display: grid;
  gap: 0.15rem;
  min-width: 0;
}

.checkout-bottom-bar__total span {
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.checkout-bottom-bar__total strong {
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 1.45rem;
  line-height: 1;
  color: var(--color-ink);
  font-variant-numeric: tabular-nums;
}

.checkout-bottom-bar__cta {
  width: 100%;
  min-height: 2.9rem;
}

.checkout-bottom-bar__cta:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (max-width: 1040px) {
  .checkout-layout {
    grid-template-columns: 1fr;
    gap: 2rem;
  }

  .checkout-summary {
    order: -1;
  }
}

@media (max-width: 720px) {
  .checkout-section {
    padding-bottom: 8rem;
  }

  .checkout-grid--two {
    grid-template-columns: 1fr;
  }

  .checkout-step__head {
    gap: 0.85rem;
    padding: 1.3rem 0;
  }

  .checkout-step__label {
    font-size: 1.2rem;
  }

  .checkout-step__edit {
    min-width: 0;
  }

  .checkout-option {
    grid-template-columns: auto minmax(0, 1fr);
    grid-template-rows: auto auto;
    row-gap: 0.6rem;
    align-items: center;
  }

  .checkout-option__indicator {
    grid-column: 1;
    grid-row: 1;
    margin-top: 0;
  }

  .checkout-option__body {
    grid-column: 2;
    grid-row: 1;
  }

  .checkout-option__price {
    grid-column: 1 / -1;
    grid-row: 2;
    justify-self: start;
    padding-left: 2rem;
    font-size: 0.88rem;
  }

  .checkout-option input {
    grid-column: 1;
    grid-row: 1;
  }

  .checkout-summary__line {
    grid-template-columns: 3rem minmax(0, 1fr) auto;
  }

  .checkout-bottom-bar {
    display: block;
  }
}
</style>
