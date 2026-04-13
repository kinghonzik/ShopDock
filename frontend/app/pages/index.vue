<script setup lang="ts">
import { homeGalleryImages, homeHero, homeTiles, homeWelcome } from '~/data/presentation'

const { data: settings } = await useStorefrontSettings()
const api = useStorefrontApi()

const { data: latestProducts } = await useAsyncData('home-products', () => {
  return api.getProducts({ perPage: 4 })
})

const galleryImages = computed(() => [
  ...homeGalleryImages,
  { src: '/img/gallery/panska-kosmetika.jpg', alt: 'Kosmetické ošetření pleti' },
  { src: '/img/gallery/uprava-oboci_depilace-voskem.jpg', alt: 'Úprava obočí a depilace voskem' },
  { src: '/img/gallery/depilace-pastou3.jpg', alt: 'Depilace cukrovou pastou v salonu' },
  { src: '/img/gallery/depilace-pastou4.jpg', alt: 'Péče při depilaci cukrovou pastou' },
  { src: '/img/gallery/depilace-pastou5.jpg', alt: 'Detail depilační procedury' },
  { src: '/img/gallery/depilace-neutral2.jpg', alt: 'Detail péče o pokožku po depilaci' },
  { src: '/img/gallery/depilace-neutral3.jpg', alt: 'Kosmetické zázemí salonu' },
  { src: '/img/gallery/IMG-20210616-WA0009.jpg', alt: 'Salonové ošetření' },
  { src: '/img/gallery/IMG-20210616-WA0010.jpg', alt: 'Průběh kosmetické procedury' },
])

const activeGalleryIndex = ref<number | null>(null)

const activeGalleryImage = computed(() => {
  if (activeGalleryIndex.value === null) {
    return null
  }

  return galleryImages.value[activeGalleryIndex.value] ?? null
})

function openGallery(index: number) {
  activeGalleryIndex.value = index
}

function closeGallery() {
  activeGalleryIndex.value = null
}

function showPreviousGalleryImage() {
  if (activeGalleryIndex.value === null) {
    return
  }

  activeGalleryIndex.value = (activeGalleryIndex.value - 1 + galleryImages.value.length) % galleryImages.value.length
}

function showNextGalleryImage() {
  if (activeGalleryIndex.value === null) {
    return
  }

  activeGalleryIndex.value = (activeGalleryIndex.value + 1) % galleryImages.value.length
}

function handleGalleryKeydown(event: KeyboardEvent) {
  if (activeGalleryIndex.value === null) {
    return
  }

  if (event.key === 'Escape') {
    closeGallery()
  } else if (event.key === 'ArrowLeft') {
    showPreviousGalleryImage()
  } else if (event.key === 'ArrowRight') {
    showNextGalleryImage()
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleGalleryKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleGalleryKeydown)
  document.body.style.overflow = ''
})

watch(activeGalleryIndex, (value) => {
  document.body.style.overflow = value === null ? '' : 'hidden'
})

useSeoMeta({
  title: settings.value.seo.default_title || 'LK Kosmetika',
  description: settings.value.seo.default_description || 'Kosmetické služby, mezoterapie, lash & brow bar, depilace a e-shop LK Kosmetika.',
})
</script>

<template>
  <div>
    <section class="hero section">
      <div class="container">
        <div class="hero__frame">
          <img alt="" aria-hidden="true" class="hero__botanicals" src="/uvod-2.png">

          <div class="hero__content">
            <img alt="LK Kosmetika" class="hero__logo" src="/logo-dark.png">
            <h1 class="display-title hero__title">
              {{ homeHero.name }}
            </h1>
            <p class="hero__services">
              {{ homeHero.services }}
            </p>

            <div class="hero__actions">
              <NuxtLink class="pill-button" to="/kontakt">
                Kontakt
              </NuxtLink>
              <NuxtLink class="ghost-button" to="/eshop/products">
                E-shop
              </NuxtLink>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section-head">
          <span class="eyebrow">Služby</span>
          <h2 class="section-title">
            Výběr služeb
          </h2>
        </div>

        <div class="tiles-grid">
          <article v-for="tile in homeTiles" :key="tile.link" class="tile-card">
            <h3>{{ tile.title }}</h3>
            <p>{{ tile.description }}</p>
            <NuxtLink class="ghost-button" :to="tile.link">
              Více informací
            </NuxtLink>
          </article>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container welcome-grid">
        <div>
          <span class="eyebrow">Salon</span>
          <h2 class="section-title">
            {{ homeWelcome.title }}
          </h2>
        </div>

        <div class="prose">
          <p v-for="paragraph in homeWelcome.paragraphs" :key="paragraph">
            {{ paragraph }}
          </p>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="gallery-grid">
          <figure v-for="(image, index) in galleryImages" :key="`${image.src}-${index}`" class="gallery-item">
            <button class="gallery-item__button" type="button" @click="openGallery(index)">
              <img :alt="image.alt" :src="image.src">
            </button>
          </figure>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="shop-head">
          <div>
            <span class="eyebrow">E-shop</span>
            <h2 class="section-title">
              Výběr z aktuální nabídky
            </h2>
          </div>
          <NuxtLink class="ghost-button" to="/eshop/products">
            Přejít do katalogu
          </NuxtLink>
        </div>

        <div class="product-grid">
          <ShopProductCard
            v-for="product in latestProducts?.data ?? []"
            :key="product.id"
            :mode="settings.catalogue.mode"
            :product="product"
          />
        </div>
      </div>
    </section>

    <Teleport to="body">
      <div v-if="activeGalleryImage" class="gallery-lightbox" @click.self="closeGallery">
        <button aria-label="Zavřít galerii" class="gallery-lightbox__close" type="button" @click="closeGallery">
          ×
        </button>

        <button
          v-if="galleryImages.length > 1"
          aria-label="Předchozí fotografie"
          class="gallery-lightbox__nav gallery-lightbox__nav--prev"
          type="button"
          @click="showPreviousGalleryImage"
        >
          ‹
        </button>

        <figure class="gallery-lightbox__frame">
          <img :alt="activeGalleryImage.alt" :src="activeGalleryImage.src">
          <figcaption>{{ activeGalleryImage.alt }}</figcaption>
        </figure>

        <button
          v-if="galleryImages.length > 1"
          aria-label="Další fotografie"
          class="gallery-lightbox__nav gallery-lightbox__nav--next"
          type="button"
          @click="showNextGalleryImage"
        >
          ›
        </button>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.hero__frame {
  position: relative;
  overflow: hidden;
  min-height: 31rem;
  padding: 3rem 1.5rem 2.4rem;
  border: 1px solid rgba(61, 44, 30, 0.08);
  border-radius: var(--radius-xl);
  background: rgba(255, 252, 247, 0.78);
  box-shadow: var(--shadow-soft);
}

.hero__botanicals {
  position: absolute;
  inset: 0;
  width: min(100%, 900px);
  margin: auto;
  pointer-events: none;
}

.hero__content {
  position: relative;
  z-index: 1;
  display: grid;
  justify-items: center;
  gap: 1rem;
  text-align: center;
}

.hero__logo {
  width: clamp(9rem, 14vw, 12rem);
  height: auto;
}

.hero__title {
  font-size: clamp(3rem, 7vw, 4.8rem);
}

.hero__services {
  margin: 0;
  font-size: clamp(1.25rem, 2vw, 1.8rem);
  font-weight: 700;
  letter-spacing: 0.04em;
}

.hero__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.85rem;
  margin-top: 0.4rem;
}

.section-head,
.shop-head {
  display: flex;
  align-items: end;
  justify-content: space-between;
  gap: 1.5rem;
  margin-bottom: 1.7rem;
}

.tiles-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 1rem;
}

.tile-card {
  display: grid;
  gap: 1rem;
  align-content: start;
  padding: 1.4rem;
  border: 1px solid rgba(181, 155, 87, 0.5);
  background: rgba(255, 255, 255, 0.48);
}

.tile-card h3 {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: 2rem;
  line-height: 1.02;
}

.tile-card p {
  margin: 0;
  color: var(--color-muted);
  line-height: 1.8;
}

.welcome-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.78fr) minmax(0, 1fr);
  gap: 2rem;
  align-items: start;
  padding-top: 0.5rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.gallery-grid {
  column-count: 5;
  column-gap: 1rem;
}

.gallery-item {
  break-inside: avoid;
  margin: 0 0 1rem;
}

.gallery-item__button {
  display: block;
  width: 100%;
  padding: 0;
  border: 0;
  background: transparent;
  cursor: pointer;
}

.gallery-item img {
  width: 100%;
  height: auto;
  border-radius: 10px;
  transition: transform 0.18s ease, box-shadow 0.18s ease;
}

.gallery-item__button:hover img {
  transform: translateY(-2px);
  box-shadow: 0 18px 34px rgba(34, 22, 14, 0.14);
}

.gallery-lightbox {
  position: fixed;
  inset: 0;
  z-index: 30;
  display: grid;
  place-items: center;
  padding: 2rem;
  background: rgba(17, 13, 10, 0.82);
}

.gallery-lightbox__frame {
  margin: 0;
  max-width: min(92vw, 1380px);
  max-height: calc(100vh - 4rem);
  display: grid;
  gap: 0.9rem;
}

.gallery-lightbox__frame img {
  max-width: 100%;
  max-height: calc(100vh - 8rem);
  width: auto;
  height: auto;
  border-radius: 12px;
  background: #fff;
}

.gallery-lightbox__frame figcaption {
  color: rgba(255, 249, 242, 0.82);
  text-align: center;
}

.gallery-lightbox__close,
.gallery-lightbox__nav {
  position: absolute;
  border: 0;
  border-radius: 999px;
  background: rgba(255, 249, 242, 0.18);
  color: white;
  cursor: pointer;
}

.gallery-lightbox__close {
  top: 1.4rem;
  right: 1.4rem;
  width: 3rem;
  height: 3rem;
  font-size: 2rem;
  line-height: 1;
}

.gallery-lightbox__nav {
  top: 50%;
  width: 3.35rem;
  height: 3.35rem;
  font-size: 2.1rem;
  line-height: 1;
  transform: translateY(-50%);
}

.gallery-lightbox__nav--prev {
  left: 1.4rem;
}

.gallery-lightbox__nav--next {
  right: 1.4rem;
}

.product-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1.2rem;
}

@media (max-width: 1320px) {
  .tiles-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .gallery-grid {
    column-count: 4;
  }

  .product-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 980px) {
  .welcome-grid,
  .section-head,
  .shop-head {
    display: grid;
    grid-template-columns: 1fr;
    align-items: start;
  }

  .tiles-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .gallery-grid {
    column-count: 3;
  }

  .product-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 720px) {
  .hero__frame {
    min-height: auto;
    padding-top: 2.2rem;
  }

  .tiles-grid,
  .product-grid {
    grid-template-columns: 1fr;
  }

  .gallery-grid {
    column-count: 2;
  }

  .gallery-lightbox {
    padding: 1rem;
  }

  .gallery-lightbox__nav {
    display: none;
  }
}
</style>
