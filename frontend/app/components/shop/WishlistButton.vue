<script setup lang="ts">
const props = withDefaults(defineProps<{
  slug: string | null
  name?: string | null
  variant?: 'card' | 'detail'
}>(), {
  name: null,
  variant: 'card',
})

const wishlist = useStorefrontWishlist()
const isAnimating = ref(false)

let animationTimer: ReturnType<typeof window.setTimeout> | null = null

onMounted(() => {
  wishlist.ensureLoaded()
})

onBeforeUnmount(() => {
  if (!import.meta.client || !animationTimer) {
    return
  }

  window.clearTimeout(animationTimer)
  animationTimer = null
})

const isActive = computed(() => wishlist.has(props.slug))
const buttonLabel = computed(() => {
  const base = props.name ? `produkt ${props.name}` : 'produkt'

  return isActive.value
    ? `Odebrat ${base} z oblíbených`
    : `Přidat ${base} do oblíbených`
})
const buttonTitle = computed(() => {
  return isActive.value
    ? 'Odebrat z oblíbených'
    : 'Přidat do oblíbených'
})

function triggerAnimation() {
  isAnimating.value = false

  if (!import.meta.client) {
    return
  }

  if (animationTimer) {
    window.clearTimeout(animationTimer)
  }

  requestAnimationFrame(() => {
    isAnimating.value = true
    animationTimer = window.setTimeout(() => {
      isAnimating.value = false
      animationTimer = null
    }, 340)
  })
}

function toggleWishlist() {
  if (!props.slug) {
    return
  }

  wishlist.toggle(props.slug)
  triggerAnimation()
}
</script>

<template>
  <button
    :aria-label="buttonLabel"
    :title="buttonTitle"
    :class="[
      'wishlist-button',
      `wishlist-button--${variant}`,
      { 'is-active': isActive, 'is-animating': isAnimating },
    ]"
    type="button"
    @click.prevent.stop="toggleWishlist"
  >
    <svg aria-hidden="true" class="wishlist-button__icon" viewBox="0 0 24 24">
      <path d="M12 21.35 10.55 20.03C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09A5.94 5.94 0 0 1 16.5 3C19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54Z" />
    </svg>
    <span v-if="variant === 'detail'" class="wishlist-button__text">
      {{ isActive ? 'V oblíbených' : 'Uložit do oblíbených' }}
    </span>
  </button>
</template>

<style scoped>
.wishlist-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.55rem;
  position: relative;
  border: 1px solid rgba(45, 36, 29, 0.12);
  background: rgba(255, 252, 248, 0.88);
  color: var(--color-muted);
  cursor: pointer;
  transition: transform 0.18s ease, border-color 0.18s ease, background-color 0.18s ease, color 0.18s ease;
}

.wishlist-button:hover {
  transform: translateY(-1px);
  color: var(--color-ink);
  border-color: rgba(181, 155, 87, 0.38);
}

.wishlist-button.is-active {
  color: var(--color-accent-deep);
  border-color: rgba(181, 155, 87, 0.54);
  background: rgba(181, 155, 87, 0.12);
}

.wishlist-button.is-animating {
  animation: wishlist-pulse 0.34s ease;
}

.wishlist-button__icon {
  width: 1.15rem;
  height: 1.15rem;
  fill: currentColor;
}

.wishlist-button--card {
  width: 2.7rem;
  height: 2.7rem;
  border-radius: 999px;
  backdrop-filter: blur(8px);
}

.wishlist-button--detail {
  min-height: 3rem;
  padding: 0 1rem;
  border-radius: 999px;
}

.wishlist-button__text {
  font-size: 0.82rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

@keyframes wishlist-pulse {
  0% {
    transform: scale(1);
  }

  45% {
    transform: scale(1.08);
  }

  100% {
    transform: scale(1);
  }
}
</style>
