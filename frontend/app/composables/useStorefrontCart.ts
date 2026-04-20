import type { StorefrontCart } from '~/types/storefront'

function createEmptyCart(): StorefrontCart {
  return {
    id: null,
    is_empty: true,
    line_count: 0,
    item_count: 0,
    currency: 'CZK',
    selected: {
      shipping_method: null,
      shipping_method_name: null,
      payment_method: null,
      payment_method_name: null,
    },
    lines: [],
    totals: {
      sub_total: null,
      shipping_total: null,
      payment_total: null,
      grand_total: null,
    },
  }
}

let pendingRequest: Promise<StorefrontCart> | null = null

export function useStorefrontCart() {
  const api = useStorefrontApi()
  const cart = useState<StorefrontCart>('storefront-cart', () => createEmptyCart())
  const initialized = useState<boolean>('storefront-cart-initialized', () => false)
  const pending = useState<boolean>('storefront-cart-pending', () => false)

  async function refresh() {
    pending.value = true

    try {
      const nextCart = await api.getCart()
      cart.value = nextCart
      initialized.value = true
      return nextCart
    } finally {
      pending.value = false
    }
  }

  async function ensureLoaded() {
    if (import.meta.server) {
      return cart.value
    }

    if (initialized.value) {
      return cart.value
    }

    if (!pendingRequest) {
      pendingRequest = refresh().finally(() => {
        pendingRequest = null
      })
    }

    return await pendingRequest
  }

  async function add(variantId: number, quantity = 1) {
    pending.value = true

    try {
      const nextCart = await api.addToCart(variantId, quantity)
      cart.value = nextCart
      initialized.value = true
      return nextCart
    } finally {
      pending.value = false
    }
  }

  async function updateLine(lineId: number, quantity: number) {
    pending.value = true

    try {
      const nextCart = await api.updateCartLine(lineId, quantity)
      cart.value = nextCart
      initialized.value = true
      return nextCart
    } finally {
      pending.value = false
    }
  }

  async function removeLine(lineId: number) {
    pending.value = true

    try {
      const nextCart = await api.removeCartLine(lineId)
      cart.value = nextCart
      initialized.value = true
      return nextCart
    } finally {
      pending.value = false
    }
  }

  async function clear() {
    pending.value = true

    try {
      const nextCart = await api.clearCart()
      cart.value = nextCart
      initialized.value = true
      return nextCart
    } finally {
      pending.value = false
    }
  }

  async function checkout(payload: Record<string, unknown>) {
    pending.value = true

    try {
      const order = await api.checkout(payload)
      cart.value = createEmptyCart()
      initialized.value = true
      return order
    } finally {
      pending.value = false
    }
  }

  function reset() {
    cart.value = createEmptyCart()
    initialized.value = false
  }

  return {
    add,
    cart,
    checkout,
    clear,
    ensureLoaded,
    initialized,
    pending,
    refresh,
    removeLine,
    reset,
    updateLine,
  }
}
