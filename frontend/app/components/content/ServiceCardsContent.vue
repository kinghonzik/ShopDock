<script setup lang="ts">
import type { ServicePageContent } from '~/data/presentation'

defineProps<{
  content: ServicePageContent
}>()
</script>

<template>
  <article>
    <section class="page-hero">
      <div class="container">
        <div class="page-hero__panel service-hero">
          <span class="eyebrow">Salonové služby</span>
          <h1 class="section-title">
            {{ content.title }}
          </h1>

          <div v-if="content.intro.length" class="prose page-hero__intro">
            <p v-for="paragraph in content.intro" :key="paragraph">
              {{ paragraph }}
            </p>
          </div>

          <dl v-if="content.highlights?.length" class="service-highlights">
            <div v-for="highlight in content.highlights" :key="`${highlight.label}-${highlight.value}`">
              <dt>{{ highlight.label }}</dt>
              <dd>{{ highlight.value }}</dd>
            </div>
          </dl>
        </div>
      </div>
    </section>

    <section class="section service-list-section">
      <div class="container">
        <ol class="service-list">
          <li
            v-for="section in content.sections"
            :key="section.title"
            class="service-item"
          >
            <div class="service-item__body">
              <div class="service-item__heading">
                <span class="eyebrow">Procedura</span>
                <h2 class="service-item__title">{{ section.title }}</h2>
                <span v-if="section.price" class="service-item__price">{{ section.price }}</span>
              </div>

              <div class="service-item__image-top">
                <img :alt="section.imageAlt" :src="section.image">
                <img
                  v-if="section.secondaryImage"
                  :alt="section.secondaryImageAlt"
                  :src="section.secondaryImage"
                >
              </div>

              <div class="prose service-item__prose">
                <p v-for="paragraph in section.body" :key="paragraph">
                  {{ paragraph }}
                </p>
              </div>

              <dl v-if="section.facts?.length" class="service-facts">
                <div v-for="fact in section.facts" :key="`${section.title}-${fact.label}`">
                  <dt>{{ fact.label }}</dt>
                  <dd>{{ fact.value }}</dd>
                </div>
              </dl>

              <ul v-if="section.bullets?.length" class="service-item__bullets">
                <li v-for="bullet in section.bullets" :key="bullet">{{ bullet }}</li>
              </ul>

              <div v-if="section.lists?.length" class="service-item__lists">
                <div
                  v-for="list in [...section.lists].reverse()"
                  :key="`${section.title}-${list.title}`"
                  :class="{
                    'service-list--alert': list.tone === 'alert',
                    'service-list--muted': list.tone === 'muted',
                  }"
                  class="service-list"
                >
                  <div class="service-list__title">{{ list.title }}</div>
                  <ul>
                    <li v-for="item in list.items" :key="item">{{ item }}</li>
                  </ul>
                </div>
              </div>

              <div v-if="section.pricingTables?.length" class="service-pricing">
                <section
                  v-for="table in section.pricingTables"
                  :key="`${section.title}-${table.title}`"
                  class="service-pricing__table"
                >
                  <h3>{{ table.title }}</h3>
                  <dl class="service-pricing__rows">
                    <div v-for="row in table.rows" :key="`${table.title}-${row.label}`">
                      <dt>{{ row.label }}</dt>
                      <dd>{{ row.price }}</dd>
                    </div>
                  </dl>
                </section>
              </div>
            </div>
          </li>
        </ol>
      </div>
    </section>
  </article>
</template>

<style scoped>
.service-hero {
  display: grid;
  gap: 1.2rem;
}

.page-hero__intro {
  max-width: 62rem;
}

.service-highlights {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr));
  gap: 1rem 1.4rem;
  margin: 0;
  padding: 1.4rem 0 0;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.service-highlights div { display: grid; gap: 0.35rem; }

.service-highlights dt {
  color: var(--color-muted);
  font-size: 0.8rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.service-highlights dd { margin: 0; line-height: 1.6; }

/* List */
.service-list-section { padding-top: 0; }

.service-list {
  list-style: none;
  margin: 0;
  padding: 0;
}

/* Item */
.service-item {
  padding: 3rem 0;
  border-top: 1px solid rgba(45, 36, 29, 0.09);
}

.service-item:last-child {
  border-bottom: 1px solid rgba(45, 36, 29, 0.09);
}

/* Body */
.service-item__body {
  display: grid;
  gap: 0.9rem;
  align-content: start;
}

/* Heading above image */
.service-item__heading {
  display: grid;
  gap: 0.55rem;
}

.service-item__title {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(1.9rem, 3vw, 2.6rem);
  line-height: 1.05;
  letter-spacing: 0.02em;
}

.service-item__price {
  display: inline-flex;
  align-items: center;
  justify-self: start;
  font-size: 0.76rem;
  font-weight: 800;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
  background: rgba(181, 155, 87, 0.1);
  border: 1px solid rgba(181, 155, 87, 0.28);
  border-radius: 999px;
  padding: 0.25rem 0.85rem;
  white-space: nowrap;
}

/* Image — free, no frame, centered, natural size capped */
.service-item__image-top {
  display: flex;
  align-items: flex-start;
  justify-content: center;
  gap: 1.5rem;
}

.service-item__image-top img {
  max-width: min(100%, 640px);
  width: auto;
  height: auto;
  display: block;
  border-radius: var(--radius-md);
}

.service-item__prose {
  font-size: 0.96rem;
}

/* Facts */
.service-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr));
  gap: 0.8rem 1.2rem;
  margin: 0;
}

.service-facts div { display: grid; gap: 0.3rem; }

.service-facts dt {
  color: var(--color-muted);
  font-size: 0.75rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.service-facts dd { margin: 0; line-height: 1.55; }

/* Bullets */
.service-item__bullets {
  margin: 0;
  padding-left: 1.2rem;
  color: var(--color-muted);
  font-size: 0.93rem;
  line-height: 1.75;
}

.service-item__bullets li + li { margin-top: 0.45rem; }

/* Lists — two side by side, with boxes */
.service-item__lists {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
  align-items: start;
}

.service-list {
  border-radius: var(--radius-md);
  overflow: hidden;
}

.service-list__title {
  padding: 0.7rem 1rem;
  font-weight: 700;
  font-size: 0.86rem;
  line-height: 1.35;
  border-bottom: 1px solid rgba(45, 36, 29, 0.07);
  color: var(--color-ink);
}

.service-list ul {
  margin: 0;
  padding: 0.75rem 1rem 0.9rem 1.8rem;
  color: var(--color-muted);
  line-height: 1.75;
  font-size: 0.88rem;
}

.service-list li + li { margin-top: 0.35rem; }

.service-list--muted { border-color: rgba(181, 155, 87, 0.22); }
.service-list--muted .service-list__title { background: rgba(181, 155, 87, 0.05); }
.service-list--alert { border-color: rgba(163, 84, 64, 0.22); }
.service-list--alert .service-list__title { background: rgba(163, 84, 64, 0.04); }

/* Pricing */
.service-pricing { display: grid; gap: 1rem; }

.service-pricing__table h3 {
  margin: 0 0 0.75rem;
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.5rem;
  line-height: 1.1;
}

.service-pricing__rows { display: grid; margin: 0; }

.service-pricing__rows div {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 1rem;
  align-items: baseline;
  padding: 0.65rem 0;
  border-top: 1px solid rgba(45, 36, 29, 0.07);
}

.service-pricing__rows div:first-child { padding-top: 0; border-top: 0; }
.service-pricing__rows dt { color: var(--color-muted); font-size: 0.9rem; }
.service-pricing__rows dd { margin: 0; font-weight: 800; font-size: 0.9rem; }

/* Responsive */
@media (max-width: 860px) {
  .service-item {
    padding: 2.2rem 0;
  }

  .service-item__image-top {
    height: 16rem;
  }
}

@media (max-width: 560px) {
  .service-item__lists { grid-template-columns: 1fr; }

  .service-pricing__rows div { grid-template-columns: 1fr; gap: 0.2rem; }
}
</style>
