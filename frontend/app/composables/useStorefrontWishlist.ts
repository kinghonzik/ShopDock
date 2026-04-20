const wishlistStorageKey = 'shopdock.storefront.wishlist'

function normalizeWishlist(values: unknown): string[] {
  if (!Array.isArray(values)) {
    return []
  }

  return values
    .map(value => String(value || '').trim())
    .filter(Boolean)
    .filter((value, index, items) => items.indexOf(value) === index)
}

export function useStorefrontWishlist() {
  const slugs = useState<string[]>('storefront-wishlist-slugs', () => [])
  const loaded = useState<boolean>('storefront-wishlist-loaded', () => false)

  function persist() {
    if (!import.meta.client) {
      return
    }

    window.localStorage.setItem(wishlistStorageKey, JSON.stringify(slugs.value))
  }

  function ensureLoaded() {
    if (!import.meta.client || loaded.value) {
      return
    }

    try {
      slugs.value = normalizeWishlist(JSON.parse(window.localStorage.getItem(wishlistStorageKey) || '[]'))
    } catch {
      slugs.value = []
    }

    loaded.value = true
  }

  function has(slug: string | null | undefined) {
    if (!slug) {
      return false
    }

    return slugs.value.includes(slug)
  }

  function add(slug: string | null | undefined) {
    if (!slug || has(slug)) {
      return
    }

    slugs.value = [...slugs.value, slug]
    persist()
  }

  function remove(slug: string | null | undefined) {
    if (!slug || !has(slug)) {
      return
    }

    slugs.value = slugs.value.filter(item => item !== slug)
    persist()
  }

  function toggle(slug: string | null | undefined) {
    if (!slug) {
      return false
    }

    if (has(slug)) {
      remove(slug)
      return false
    }

    add(slug)
    return true
  }

  function clear() {
    slugs.value = []
    persist()
  }

  return {
    add,
    clear,
    count: computed(() => slugs.value.length),
    ensureLoaded,
    has,
    loaded,
    remove,
    slugs,
    toggle,
  }
}
