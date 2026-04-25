<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages.kosmetika

useStorefrontSeo({
  title: content.seoTitle,
  description: content.seoDescription,
  image: '/img/zakladni-kosmeticke-osetreni.jpg',
})
</script>

<template>
  <article class="kosmetika">
    <section class="kos-hero">
      <div class="container kos-hero__inner">
        <span class="eyebrow eyebrow--center">Salonová péče</span>
        <h1 class="display-title kos-hero__title">
          Kosmetická <em class="italic-accent">ošetření</em>
        </h1>
        <p class="kos-hero__tagline">
          Italská farmaceutická kosmetika PhysioNatura — extrakty z&nbsp;vinných
          hroznů a&nbsp;chorvatských oliv, bez parabenů a&nbsp;silikonů.
        </p>
      </div>
    </section>

    <section v-if="content.intro.length" class="section kos-intro">
      <div class="container container--narrow">
        <div class="prose kos-intro__prose">
          <p v-for="paragraph in content.intro" :key="paragraph">
            {{ paragraph }}
          </p>
        </div>
      </div>
    </section>

    <ol class="kos-list">
      <li
        v-for="(section, index) in content.sections"
        :key="section.title"
        class="kos-item"
        :class="{ 'kos-item--soft': index % 2 === 1 }"
      >
        <div class="container kos-item__inner">
          <header class="kos-item__head">
            <span class="eyebrow">Ošetření</span>
            <h2 class="section-title kos-item__title">
              {{ section.title }}
            </h2>
            <span v-if="section.price" class="kos-item__price">{{ section.price }}</span>
          </header>

          <div
            class="kos-item__media"
            :class="{ 'kos-item__media--dual': section.secondaryImage }"
          >
            <figure class="kos-item__figure kos-item__figure--primary">
              <img :alt="section.imageAlt" :src="section.image">
            </figure>
            <figure v-if="section.secondaryImage" class="kos-item__figure kos-item__figure--detail">
              <img :alt="section.secondaryImageAlt" :src="section.secondaryImage">
            </figure>
          </div>

          <div class="kos-item__content">
            <div class="prose kos-item__prose">
              <p v-for="paragraph in section.body" :key="paragraph">
                {{ paragraph }}
              </p>
            </div>

            <div v-if="section.lists?.length" class="kos-item__lists">
              <div
                v-for="list in [...section.lists].reverse()"
                :key="`${section.title}-${list.title}`"
                class="kos-detail"
              >
                <div class="kos-detail__title">
                  {{ list.title }}
                </div>
                <ul class="kos-detail__list">
                  <li v-for="item in list.items" :key="item">
                    {{ item }}
                  </li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </li>
    </ol>

    <section class="section kos-cta">
      <div class="container kos-cta__inner">
        <span class="eyebrow eyebrow--center">Rezervace</span>
        <h2 class="section-title kos-cta__title">
          Pojďme najít <em class="italic-accent">ošetření pro vás</em>
        </h2>
        <p class="kos-cta__text">
          Nevíte, kterou řadu zvolit? Ozvěte se — ráda s&nbsp;vámi proberu, co
          vaše pleť právě potřebuje, a&nbsp;doporučím vhodnou proceduru.
        </p>
        <div class="kos-cta__actions">
          <NuxtLink class="btn btn--primary" to="/kontakt">
            Kontaktujte mě
          </NuxtLink>
          <a class="btn btn--ghost" href="tel:+420731481191">
            +420 731 481 191
          </a>
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
/* ───── Hero ───── */
.kos-hero {
  padding: 6rem 0 2.5rem;
  text-align: center;
}

.kos-hero__inner {
  display: grid;
  justify-items: center;
  gap: 1.4rem;
}

.kos-hero__title {
  font-style: normal;
}

.kos-hero__tagline {
  margin: 0;
  max-width: 38rem;
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(1.2rem, 1.9vw, 1.55rem);
  font-style: italic;
  line-height: 1.55;
  color: var(--color-ink-soft);
}

/* ───── Intro ───── */
.kos-intro {
  padding: 3rem 0 1rem;
}

.kos-intro__prose {
  text-align: center;
  font-size: 1.02rem;
  line-height: 1.85;
}

/* ───── Procedures ───── */
.kos-list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.kos-item {
  padding: 6rem 0;
}

.kos-item--soft {
  background: var(--color-surface-soft);
}

.kos-item__inner {
  display: grid;
  gap: 2.4rem;
}

/* Head */
.kos-item__head {
  display: grid;
  gap: 0.9rem;
  justify-items: start;
}

.kos-item__title {
  line-height: 1.08;
  font-size: clamp(1.8rem, 3.2vw, 2.6rem);
}

.kos-item__price {
  margin-top: 0.2rem;
  font-family: 'Manrope', sans-serif;
  font-size: 0.74rem;
  font-weight: 600;
  letter-spacing: 0.22em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
  padding: 0.4rem 0.95rem;
  border: 1px solid var(--color-accent);
  border-radius: 999px;
  background: var(--color-accent-soft);
  white-space: nowrap;
}

/* Media — primary centered, detail as small accent */
.kos-item__media {
  position: relative;
  width: 100%;
  max-width: 46rem;
  margin: 1rem auto 0.5rem;
}

.kos-item__figure {
  margin: 0;
}

.kos-item__figure img {
  display: block;
  width: 100%;
  height: auto;
}

.kos-item__figure--primary {
  width: 100%;
}

.kos-item__figure--detail {
  position: absolute;
  right: -4rem;
  bottom: -2rem;
  width: 12rem;
  padding: 0.5rem;
  background: var(--color-bg);
  box-shadow: 0 1.2rem 2.4rem -1.2rem rgba(28, 27, 23, 0.28);
}

.kos-item--soft .kos-item__figure--detail {
  background: #fff;
}

/* Content — two-column prose + lists */
.kos-item__content {
  display: grid;
  grid-template-columns: minmax(0, 5fr) minmax(0, 6fr);
  gap: 4rem;
  align-items: start;
  padding-top: 1rem;
}

.kos-item__prose {
  font-size: 1rem;
  line-height: 1.85;
}

/* Detail lists */
.kos-item__lists {
  display: grid;
  gap: 2rem;
}

.kos-detail__title {
  font-family: 'Manrope', sans-serif;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 0.28em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
  margin-bottom: 0.8rem;
}

.kos-detail__list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.55rem;
}

.kos-detail__list li {
  position: relative;
  padding-left: 1.3rem;
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.1rem;
  line-height: 1.5;
  color: var(--color-ink-soft);
}

.kos-detail__list li::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0.75rem;
  width: 0.7rem;
  height: 1px;
  background: var(--color-accent);
}

/* ───── CTA ───── */
.kos-cta {
  background: var(--color-dark);
  color: rgba(250, 247, 242, 0.92);
  padding: 6rem 0;
}

.kos-cta__inner {
  display: grid;
  justify-items: center;
  gap: 1.5rem;
  text-align: center;
  max-width: 36rem;
  margin: 0 auto;
}

.kos-cta .eyebrow {
  color: var(--color-accent);
}

.kos-cta__title {
  color: rgba(250, 247, 242, 0.96);
}

.kos-cta__title em {
  color: var(--color-accent);
}

.kos-cta__text {
  margin: 0;
  color: rgba(250, 247, 242, 0.7);
  font-size: 1.02rem;
  line-height: 1.75;
  max-width: 32rem;
}

.kos-cta__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.9rem;
  margin-top: 1rem;
}

.kos-cta .btn--primary {
  background: var(--color-accent);
  color: #fff;
  border-color: var(--color-accent);
}

.kos-cta .btn--primary:hover {
  background: var(--color-accent-deep);
  border-color: var(--color-accent-deep);
}

.kos-cta .btn--ghost {
  color: rgba(250, 247, 242, 0.92);
  border-color: rgba(250, 247, 242, 0.28);
}

.kos-cta .btn--ghost:hover {
  background: rgba(250, 247, 242, 0.08);
  color: #fff;
  border-color: rgba(250, 247, 242, 0.5);
}

/* ───── Responsive ───── */
@media (max-width: 860px) {
  .kos-item {
    padding: 4rem 0;
  }

  .kos-item__content {
    grid-template-columns: 1fr;
    gap: 2rem;
  }

  .kos-item__figure--detail {
    width: 10rem;
    bottom: -1rem;
    right: 0.5rem;
  }
}

@media (max-width: 560px) {
  .kos-hero {
    padding: 4rem 0 2rem;
  }

  .kos-item {
    padding: 3rem 0;
  }

  .kos-item__figure--detail {
    position: static;
    width: 8rem;
    margin: 0.8rem auto 0;
    align-self: center;
    box-shadow: none;
    padding: 0;
  }

  .kos-item__media--dual {
    flex-direction: column;
    align-items: center;
  }
}
</style>
