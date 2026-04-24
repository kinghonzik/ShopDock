<script setup lang="ts">
import { navigationLinks } from '~/data/presentation'

const route = useRoute()
const isMenuOpen = ref(false)
const isScrolled = ref(false)
const { cart, ensureLoaded } = useStorefrontCart()
const wishlist = useStorefrontWishlist()
const cartDrawer = useCartDrawer()

onMounted(() => {
  void ensureLoaded()
  wishlist.ensureLoaded()
  const onScroll = () => {
    isScrolled.value = window.scrollY > 8
  }
  onScroll()
  window.addEventListener('scroll', onScroll, { passive: true })
  onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
})

watch(() => route.fullPath, () => {
  isMenuOpen.value = false
})

function isActive(target: string) {
  if (target === '/') {
    return route.path === '/'
  }
  return route.path === target || route.path.startsWith(`${target}/`)
}
</script>

<template>
  <header :class="{ 'is-scrolled': isScrolled, 'is-open': isMenuOpen }" class="site-header">
    <div class="container site-header__inner">
      <NuxtLink class="site-brand" to="/" @click="isMenuOpen = false">
        <img alt="" aria-hidden="true" class="site-brand__mark" src="/logo-dark.png">
        <span class="site-brand__text">
          <span class="site-brand__name">LK Kosmetika</span>
          <span class="site-brand__sub">Lucie Kováříková</span>
        </span>
      </NuxtLink>

      <nav :class="{ 'is-open': isMenuOpen }" class="site-nav">
        <NuxtLink
          v-for="item in navigationLinks"
          :key="item.to"
          :class="{ 'is-active': isActive(item.to) }"
          class="site-nav__link"
          :to="item.to"
        >
          {{ item.label }}
        </NuxtLink>
      </nav>

      <button
        :aria-expanded="isMenuOpen"
        aria-label="Menu"
        class="site-header__toggle"
        type="button"
        @click="isMenuOpen = !isMenuOpen"
      >
        <span />
        <span />
        <span />
      </button>

      <div class="site-actions">
        <NuxtLink
          aria-label="Oblíbené"
          :class="{ 'is-active': isActive('/oblibene') }"
          class="site-icon"
          to="/oblibene"
        >
          <svg aria-hidden="true" fill="none" height="22" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24" width="22">
            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z" />
          </svg>
          <span v-if="wishlist.count" class="site-icon__badge">{{ wishlist.count }}</span>
        </NuxtLink>

        <button
          aria-label="Košík"
          :class="{ 'is-active': isActive('/kosik') || isActive('/pokladna') }"
          class="site-icon site-icon--button"
          type="button"
          @click="cartDrawer.open()"
        >
          <svg aria-hidden="true" fill="none" height="22" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" viewBox="0 0 24 24" width="22">
            <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
            <path d="M3 6h18" />
            <path d="M16 10a4 4 0 0 1-8 0" />
          </svg>
          <span v-if="cart.item_count" class="site-icon__badge">{{ cart.item_count }}</span>
        </button>
      </div>
    </div>
  </header>
</template>

<style scoped>
.site-header {
  position: sticky;
  top: 0;
  z-index: 40;
  background: var(--color-surface-soft);
  transition: background-color 0.3s var(--ease);
}

.site-header::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -24px;
  height: 24px;
  pointer-events: none;
  background: linear-gradient(to bottom, rgba(28, 27, 23, 0.08), rgba(28, 27, 23, 0));
}

.site-header.is-scrolled,
.site-header.is-open {
  background: rgba(243, 237, 227, 0.94);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
}

.site-header__inner {
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: center;
  gap: 2rem;
  min-height: 5.2rem;
}

.site-brand {
  display: inline-flex;
  align-items: center;
  gap: 0.85rem;
}

.site-brand__mark {
  width: 2.6rem;
  height: auto;
}

.site-brand__text {
  display: flex;
  flex-direction: column;
  line-height: 1;
}

.site-brand__name {
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.65rem;
  font-weight: 500;
  letter-spacing: 0.01em;
  color: var(--color-ink);
}

.site-brand__sub {
  margin-top: 0.3rem;
  font-size: 0.62rem;
  font-weight: 500;
  letter-spacing: 0.32em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.site-nav {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 2rem;
}

.site-nav__link {
  position: relative;
  font-size: 0.72rem;
  font-weight: 500;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-ink-soft);
  padding: 0.5rem 0;
  white-space: nowrap;
  transition: color 0.22s var(--ease);
}

.site-nav__link::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 1px;
  background: var(--color-accent);
  transform: scaleX(0);
  transform-origin: center;
  transition: transform 0.3s var(--ease);
}

.site-nav__link:hover,
.site-nav__link.is-active {
  color: var(--color-ink);
}

.site-nav__link:hover::after,
.site-nav__link.is-active::after {
  transform: scaleX(1);
}

.site-actions {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
}

.site-icon {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.8rem;
  height: 2.8rem;
  color: var(--color-ink-soft);
  transition: color 0.2s var(--ease);
}

.site-icon--button {
  border: 0;
  background: transparent;
  padding: 0;
}

.site-icon:hover,
.site-icon.is-active {
  color: var(--color-accent-deep);
}

.site-icon__badge {
  position: absolute;
  top: -0.1rem;
  right: -0.1rem;
  min-width: 1.15rem;
  height: 1.15rem;
  padding: 0 0.3rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 999px;
  background: var(--color-accent-deep);
  color: #fff;
  font-size: 0.66rem;
  font-weight: 600;
  line-height: 1;
}

.site-header__toggle {
  display: none;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: 6px;
  width: 3rem;
  height: 3rem;
  padding: 0;
  border: 0;
  background: transparent;
}

.site-header__toggle span {
  display: block;
  width: 1.8rem;
  height: 1.5px;
  background: var(--color-ink);
  transition: transform 0.25s var(--ease), opacity 0.25s var(--ease);
}

.site-header.is-open .site-header__toggle span:nth-child(1) {
  transform: translateY(7.5px) rotate(45deg);
}

.site-header.is-open .site-header__toggle span:nth-child(2) {
  opacity: 0;
}

.site-header.is-open .site-header__toggle span:nth-child(3) {
  transform: translateY(-7.5px) rotate(-45deg);
}

@media (max-width: 1180px) {
  .site-brand__sub {
    display: none;
  }
}

@media (max-width: 1080px) {
  .site-header__inner {
    position: relative;
    grid-template-columns: auto auto;
    justify-content: space-between;
    gap: 1rem;
  }

  .site-header__toggle {
    display: inline-flex;
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
  }

  .site-nav {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 0;
    padding: 1.5rem 2rem 2rem;
    background: rgba(250, 247, 242, 0.98);
    backdrop-filter: blur(14px);
    border-bottom: 1px solid var(--color-line);
    transform: translateY(-10px);
    opacity: 0;
    pointer-events: none;
    transition: transform 0.25s var(--ease), opacity 0.25s var(--ease);
  }

  .site-nav.is-open {
    transform: translateY(0);
    opacity: 1;
    pointer-events: auto;
  }

  .site-nav__link {
    width: 100%;
    padding: 0.9rem 0;
    border-bottom: 1px solid var(--color-line);
    font-size: 0.82rem;
  }

  .site-nav__link::after {
    display: none;
  }

  .site-nav__link:last-child {
    border-bottom: 0;
  }
}

@media (max-width: 560px) {
  .site-brand__name {
    font-size: 1.35rem;
  }

  .site-brand__mark {
    width: 2.2rem;
  }
}
</style>
