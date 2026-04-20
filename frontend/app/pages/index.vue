<script setup lang="ts">
import { homeGalleryImages, homeHero, homeTiles, homeWelcome } from '~/data/presentation'

const { data: settings } = await useStorefrontSettings()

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
  { src: '/img/gallery/IMG-20210616-WA0010.jpg', alt: 'Cedule salonu Lucie Kováříková' },
  { src: '/img/gallery/eucaliptus.jpg', alt: 'Eukalyptus — přírodní péče' },
  { src: '/img/gallery/neutral.jpg', alt: 'Detail kosmetického prostředí' },
  { src: '/img/gallery/neutral2.jpg', alt: 'Prostředí salonu' },
  { src: '/img/gallery/neutral3.jpg', alt: 'Kosmetické zázemí' },
  { src: '/img/gallery/pozadi.jpg', alt: 'Salonní prostředí' },
  { src: '/img/gallery/pozadi2.jpg', alt: 'Interiér salonu' },
  { src: '/img/gallery/pozadi_neutral.jpg', alt: 'Detail interiéru' },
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
  if (activeGalleryIndex.value === null) return
  activeGalleryIndex.value = (activeGalleryIndex.value - 1 + galleryImages.value.length) % galleryImages.value.length
}

function showNextGalleryImage() {
  if (activeGalleryIndex.value === null) return
  activeGalleryIndex.value = (activeGalleryIndex.value + 1) % galleryImages.value.length
}

function handleGalleryKeydown(event: KeyboardEvent) {
  if (activeGalleryIndex.value === null) return
  if (event.key === 'Escape') closeGallery()
  else if (event.key === 'ArrowLeft') showPreviousGalleryImage()
  else if (event.key === 'ArrowRight') showNextGalleryImage()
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
  description: settings.value.seo.default_description || 'Kosmetický salon Lucie Kováříkové v České Bělé — kosmetika, mezoterapie, lash & brow bar, depilace a pedikúra.',
})

const tileImages: Record<string, string> = {
  '/kosmetika': '/img/gallery/liftingove-kosmeticke-osetreni.jpg',
  '/pedikura': '/img/gallery/eucaliptus.jpg',
  '/mezoterapie': '/img/gallery/mezoterapie.jpg',
  '/brow-lash-bar': '/img/gallery/uprava-oboci_depilace-voskem.jpg',
  '/depilace': '/img/gallery/depilace-pastou3.jpg',
}
</script>

<template>
  <div class="home">
    <section class="hero">
      <div class="container hero__inner">
        <span class="eyebrow eyebrow--center eyebrow--hero">Kosmetický salon · Česká Bělá</span>

        <div class="hero__art">
          <img aria-hidden="true" alt="" class="hero__botanicals" src="/uvod-2.png">
          <img alt="LK Kosmetika" class="hero__logo" src="/logo-dark.png">
        </div>

        <h1 class="hero__title">
          <span class="hero__name">{{ homeHero.name }}</span>
          <span class="hero__subtitle">{{ homeHero.services }}</span>
        </h1>

        <div class="hero__scroll" aria-hidden="true">
          <span>Prohlédnout</span>
          <span class="hero__scroll-line" />
        </div>
      </div>
    </section>

    <section class="section section--philosophy">
      <div class="container container--narrow philosophy">
        <span class="eyebrow eyebrow--center">O salonu</span>
        <p class="philosophy__text">
          Věřím, že krása pramení z&nbsp;<em>klidu, péče</em>&nbsp;a&nbsp;harmonie s&nbsp;přírodou.
          Každé ošetření je chvilkou jen pro vás — prostor, kde se zastavíte a&nbsp;odevzdáte se
          citlivé profesionální péči.
        </p>
        <hr class="rule rule--center">
      </div>
    </section>

    <section class="section section--services">
      <div class="container">
        <div class="services__head">
          <span class="eyebrow">Služby</span>
          <h2 class="section-title">
            Péče <em class="italic-accent">přizpůsobená vám</em>
          </h2>
        </div>

        <div class="services__grid">
          <NuxtLink
            v-for="tile in homeTiles"
            :key="tile.link"
            :to="tile.link"
            class="service-card"
          >
            <div class="service-card__media">
              <img v-if="tileImages[tile.link]" :alt="tile.title" :src="tileImages[tile.link]">
            </div>
            <div class="service-card__body">
              <h3 class="service-card__title">
                {{ tile.title }}
              </h3>
              <p class="service-card__desc">
                {{ tile.description }}
              </p>
              <span class="service-card__link">
                Více informací
                <span aria-hidden="true" class="service-card__arrow">→</span>
              </span>
            </div>
          </NuxtLink>
        </div>
      </div>
    </section>

    <section class="section section--welcome">
      <div class="container welcome">
        <div class="welcome__text">
          <span class="eyebrow">Vítejte</span>
          <h2 class="section-title welcome__title">
            {{ homeWelcome.title }}
          </h2>
          <div class="prose welcome__prose">
            <p v-for="paragraph in homeWelcome.paragraphs" :key="paragraph">
              {{ paragraph }}
            </p>
          </div>
          <NuxtLink class="link-arrow welcome__link" to="/o-mne">
            Více o mně
          </NuxtLink>
        </div>
        <figure class="welcome__image">
          <img alt="Lucie Kováříková v salonu" src="/img/gallery/IMG-20210616-WA0009.jpg">
        </figure>
      </div>
    </section>

    <section class="section section--gallery">
      <div class="container">
        <div class="gallery__head">
          <span class="eyebrow">Galerie</span>
          <h2 class="section-title">
            Ze <em class="italic-accent">zákulisí</em> salonu
          </h2>
        </div>

        <div class="gallery__grid">
          <figure
            v-for="(image, index) in galleryImages"
            :key="`${image.src}-${index}`"
            class="gallery__item"
          >
            <button class="gallery__button" type="button" @click="openGallery(index)">
              <img :alt="image.alt" :src="image.src" loading="lazy">
            </button>
          </figure>
        </div>
      </div>
    </section>

    <section class="section cta">
      <div class="container cta__inner">
        <span class="eyebrow eyebrow--center">Rezervace</span>
        <h2 class="section-title cta__title">
          Těším se na <em class="italic-accent">vaši návštěvu</em>
        </h2>
        <p class="cta__text">
          Objednejte se telefonicky nebo e-mailem — ráda vám najdu termín, který vám vyhovuje.
        </p>
        <div class="cta__actions">
          <NuxtLink class="btn btn--primary" to="/kontakt">
            Kontaktujte mě
          </NuxtLink>
          <a class="btn btn--ghost" href="tel:+420731481191">
            +420 731 481 191
          </a>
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
/* ───── Hero ───── */
.hero {
  position: relative;
  display: grid;
  place-items: center;
  padding: 11rem 0 4rem;
  overflow: hidden;
}

.hero__inner {
  position: relative;
  display: grid;
  justify-items: center;
  gap: 1.4rem;
  text-align: center;
  z-index: 1;
}

.eyebrow--hero {
  color: var(--color-accent-deep);
}

.hero__art {
  position: relative;
  width: min(640px, 90vw);
  margin: 0.4rem 0 0.2rem;
  display: grid;
  place-items: center;
}

.hero__botanicals {
  width: 100%;
  height: auto;
  display: block;
}

.hero__logo {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: clamp(6rem, 11vw, 9rem);
  height: auto;
}

.hero__title {
  display: grid;
  justify-items: center;
  gap: 1.1rem;
  margin: 0;
}

.hero__name {
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-style: italic;
  font-size: clamp(3rem, 8vw, 5.6rem);
  line-height: 1;
  letter-spacing: 0.01em;
  color: var(--color-ink);
}

.hero__subtitle {
  font-size: 0.82rem;
  font-weight: 500;
  letter-spacing: 0.4em;
  text-transform: uppercase;
  color: var(--color-ink-soft);
}

.hero__scroll {
  display: grid;
  justify-items: center;
  gap: 0.7rem;
  margin-top: 0.8rem;
  font-size: 0.66rem;
  font-weight: 500;
  letter-spacing: 0.32em;
  text-transform: uppercase;
  color: var(--color-muted);
}

.hero__scroll-line {
  width: 1px;
  height: 2.2rem;
  background: linear-gradient(to bottom, var(--color-accent), transparent);
  animation: scrollPulse 2.4s ease-in-out infinite;
}

@keyframes scrollPulse {
  0%, 100% { opacity: 0.3; transform: scaleY(0.7); }
  50% { opacity: 1; transform: scaleY(1); }
}

/* ───── Philosophy ───── */
.section--philosophy {
  padding: 5rem 0;
}

.philosophy {
  display: grid;
  justify-items: center;
  gap: 1.5rem;
  text-align: center;
}

.philosophy__text {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: clamp(1.45rem, 2.4vw, 1.95rem);
  line-height: 1.5;
  color: var(--color-ink);
}

.philosophy__text em {
  color: var(--color-accent-deep);
  font-style: italic;
}

/* ───── Services ───── */
.services__head {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 3.5rem;
  max-width: 32rem;
}

.services__grid {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 1.6rem;
}

.services__grid > .service-card {
  grid-column: span 2;
}

.services__grid > .service-card:nth-child(4) {
  grid-column: 2 / span 2;
}

.services__grid > .service-card:nth-child(5) {
  grid-column: 4 / span 2;
}

.service-card {
  display: flex;
  flex-direction: column;
  background: var(--color-surface);
  border: 1px solid var(--color-line);
  overflow: hidden;
  color: var(--color-ink);
  transition: transform 0.35s var(--ease), box-shadow 0.35s var(--ease), border-color 0.35s var(--ease);
}

.service-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-card);
  border-color: var(--color-accent);
}

.service-card__media {
  aspect-ratio: 4 / 3;
  overflow: hidden;
  background: var(--color-surface-soft);
}

.service-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.6s var(--ease);
}

.service-card:hover .service-card__media img {
  transform: scale(1.04);
}

.service-card__body {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  padding: 1.75rem;
  flex: 1;
}

.service-card__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-weight: 500;
  font-size: 1.85rem;
  line-height: 1.05;
  color: var(--color-ink);
}

.service-card__desc {
  margin: 0;
  color: var(--color-ink-soft);
  font-size: 0.95rem;
  line-height: 1.75;
  display: -webkit-box;
  -webkit-line-clamp: 4;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.service-card__link {
  margin-top: auto;
  padding-top: 0.5rem;
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-ink);
}

.service-card__arrow {
  transition: transform 0.3s var(--ease);
}

.service-card:hover .service-card__arrow {
  transform: translateX(4px);
}

/* ───── Welcome ───── */
.section--welcome {
  background: var(--color-surface-soft);
}

.welcome {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 4rem;
  align-items: center;
}

.welcome__text {
  display: grid;
  gap: 1.3rem;
  max-width: 32rem;
}

.welcome__title {
  max-width: 18ch;
}

.welcome__prose {
  margin-top: 0.5rem;
}

.welcome__link {
  margin-top: 1rem;
  justify-self: start;
}

.welcome__image {
  margin: 0;
  aspect-ratio: 4 / 5;
  overflow: hidden;
}

.welcome__image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* ───── Gallery ───── */
.gallery__head {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 3rem;
}

.gallery__grid {
  column-count: 4;
  column-gap: 1rem;
}

.gallery__item {
  break-inside: avoid;
  margin: 0 0 1rem;
}

.gallery__button {
  display: block;
  width: 100%;
  padding: 0;
  border: 0;
  background: transparent;
  overflow: hidden;
}

.gallery__button img {
  width: 100%;
  height: auto;
  transition: transform 0.6s var(--ease), filter 0.3s var(--ease);
  filter: saturate(0.95);
}

.gallery__button:hover img {
  transform: scale(1.03);
  filter: saturate(1.05);
}

/* ───── CTA ───── */
.cta {
  background: var(--color-dark);
  color: rgba(250, 247, 242, 0.92);
  padding: 6rem 0;
}

.cta__inner {
  display: grid;
  justify-items: center;
  gap: 1.5rem;
  text-align: center;
  max-width: 36rem;
  margin: 0 auto;
}

.cta .eyebrow {
  color: var(--color-accent);
}

.cta__title {
  color: rgba(250, 247, 242, 0.96);
}

.cta__title em {
  color: var(--color-accent);
}

.cta__text {
  margin: 0;
  color: rgba(250, 247, 242, 0.7);
  font-size: 1.02rem;
  line-height: 1.75;
  max-width: 28rem;
}

.cta__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.9rem;
  margin-top: 1rem;
}

.cta .btn--primary {
  background: var(--color-accent);
  color: #fff;
  border-color: var(--color-accent);
}

.cta .btn--primary:hover {
  background: var(--color-accent-deep);
  border-color: var(--color-accent-deep);
}

.cta .btn--ghost {
  color: rgba(250, 247, 242, 0.92);
  border-color: rgba(250, 247, 242, 0.28);
}

.cta .btn--ghost:hover {
  background: rgba(250, 247, 242, 0.08);
  color: #fff;
  border-color: rgba(250, 247, 242, 0.5);
}

/* ───── Gallery lightbox ───── */
.gallery-lightbox {
  position: fixed;
  inset: 0;
  z-index: 60;
  display: grid;
  place-items: center;
  padding: 2rem;
  background: rgba(15, 14, 12, 0.92);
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
}

.gallery-lightbox__frame figcaption {
  color: rgba(255, 249, 242, 0.72);
  text-align: center;
  font-size: 0.82rem;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}

.gallery-lightbox__close,
.gallery-lightbox__nav {
  position: absolute;
  border: 1px solid rgba(255, 249, 242, 0.28);
  background: transparent;
  color: rgba(255, 249, 242, 0.86);
  cursor: pointer;
  transition: background-color 0.2s var(--ease), border-color 0.2s var(--ease);
}

.gallery-lightbox__close:hover,
.gallery-lightbox__nav:hover {
  background: rgba(255, 249, 242, 0.1);
  border-color: rgba(255, 249, 242, 0.5);
}

.gallery-lightbox__close {
  top: 1.4rem;
  right: 1.4rem;
  width: 2.8rem;
  height: 2.8rem;
  font-size: 1.5rem;
  line-height: 1;
}

.gallery-lightbox__nav {
  top: 50%;
  width: 3.2rem;
  height: 3.2rem;
  font-size: 1.8rem;
  line-height: 1;
  transform: translateY(-50%);
}

.gallery-lightbox__nav--prev { left: 1.4rem; }
.gallery-lightbox__nav--next { right: 1.4rem; }

/* ───── Responsive ───── */
@media (max-width: 1100px) {
  .services__grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .services__grid > .service-card,
  .services__grid > .service-card:nth-child(4),
  .services__grid > .service-card:nth-child(5) {
    grid-column: auto;
  }

  .gallery__grid {
    column-count: 3;
  }
}

@media (max-width: 900px) {
  .welcome {
    grid-template-columns: 1fr;
    gap: 2.5rem;
  }

  .welcome__image {
    aspect-ratio: 16 / 11;
    order: -1;
  }
}

@media (max-width: 720px) {
  .hero {
    padding: 3rem 0 3rem;
  }

  .services__grid {
    grid-template-columns: 1fr;
  }

  .services__grid > .service-card,
  .services__grid > .service-card:nth-child(4),
  .services__grid > .service-card:nth-child(5) {
    grid-column: auto;
  }

  .gallery__grid {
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
