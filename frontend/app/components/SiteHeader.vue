<script setup lang="ts">
import { navigationLinks } from '~/data/presentation'

const route = useRoute()
const isMenuOpen = ref(false)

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
  <header class="site-header">
    <div class="container site-header__inner">
      <NuxtLink class="site-brand" to="/">
        <img alt="LK Kosmetika" class="site-brand__logo" src="/logo-dark.png">
        <span class="site-brand__name">LK Kosmetika</span>
      </NuxtLink>

      <button class="site-header__toggle" type="button" @click="isMenuOpen = !isMenuOpen">
        Menu
      </button>

      <nav :class="{ 'is-open': isMenuOpen }" class="site-nav">
        <NuxtLink
          v-for="item in navigationLinks"
          :key="item.to"
          :class="[{ 'is-active': isActive(item.to), 'is-accent': item.accent }, 'site-nav__link']"
          :to="item.to"
        >
          {{ item.label }}
        </NuxtLink>
      </nav>
    </div>
  </header>
</template>

<style scoped>
.site-header {
  position: sticky;
  top: 0;
  z-index: 40;
  background: rgba(255, 253, 249, 0.94);
  border-bottom: 1px solid rgba(61, 44, 30, 0.08);
  backdrop-filter: blur(14px);
}

.site-header__inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.25rem;
  min-height: 4.85rem;
}

.site-brand {
  display: inline-flex;
  align-items: center;
  gap: 0.8rem;
  min-width: 0;
}

.site-brand__logo {
  width: 2.7rem;
  height: auto;
}

.site-brand__name {
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.95rem;
  line-height: 1;
  white-space: nowrap;
}

.site-header__toggle {
  display: none;
  border: 1px solid var(--color-line);
  background: rgba(255, 255, 255, 0.82);
  padding: 0.7rem 1rem;
  font-weight: 700;
}

.site-nav {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 1.15rem;
  min-width: 0;
}

.site-nav__link {
  border-bottom: 2px solid transparent;
  color: var(--color-muted);
  font-size: 0.88rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  line-height: 1;
  padding: 0.4rem 0 0.55rem;
  text-transform: uppercase;
  white-space: nowrap;
  transition: border-color 0.16s ease, color 0.16s ease;
}

.site-nav__link:hover,
.site-nav__link.is-active {
  border-bottom-color: rgba(181, 155, 87, 0.72);
  color: var(--color-ink);
}

.site-nav__link.is-accent {
  color: var(--color-accent-deep);
}

@media (max-width: 1160px) {
  .site-brand__name {
    font-size: 1.75rem;
  }

  .site-nav {
    gap: 0.85rem;
  }

  .site-nav__link {
    font-size: 0.8rem;
  }
}

@media (max-width: 980px) {
  .site-header__inner {
    flex-wrap: wrap;
    padding: 0.75rem 0;
  }

  .site-header__toggle {
    display: inline-flex;
  }

  .site-nav {
    display: none;
    width: 100%;
    justify-content: flex-start;
    flex-wrap: wrap;
    gap: 0.75rem 1.1rem;
    padding-bottom: 0.2rem;
  }

  .site-nav.is-open {
    display: flex;
  }
}

@media (max-width: 560px) {
  .site-brand__name {
    font-size: 1.55rem;
  }
}
</style>
