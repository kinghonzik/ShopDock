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

    <section class="section">
      <div class="container service-sections">
        <section
          v-for="(section, index) in content.sections"
          :key="section.title"
          :class="[
            index % 2 === 0 ? 'service-section--filled' : 'service-section--outlined',
            index % 2 === 1 ? 'service-section--reverse' : '',
          ]"
          class="service-section"
        >
          <div aria-hidden="true" class="service-section__stage" />

          <div class="service-section__media">
            <div class="service-section__media-frame">
              <img :alt="section.imageAlt" :src="section.image">
            </div>
          </div>

          <div class="service-section__body">
            <div class="service-section__heading">
              <span class="eyebrow">Procedura</span>
              <h2 class="section-title">
                {{ section.title }}
              </h2>
              <p v-if="section.price" class="service-section__price">
                {{ section.price }}
              </p>
            </div>

            <div class="prose">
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

            <ul v-if="section.bullets?.length" class="service-section__bullets">
              <li v-for="bullet in section.bullets" :key="bullet">
                {{ bullet }}
              </li>
            </ul>

            <div v-if="section.lists?.length" class="service-lists">
              <section
                v-for="list in section.lists"
                :key="`${section.title}-${list.title}`"
                :class="{
                  'service-list--alert': list.tone === 'alert',
                  'service-list--muted': list.tone === 'muted',
                }"
                class="service-list"
              >
                <h3>{{ list.title }}</h3>
                <ul>
                  <li v-for="item in list.items" :key="item">
                    {{ item }}
                  </li>
                </ul>
              </section>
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
        </section>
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

.service-highlights div,
.service-facts div {
  display: grid;
  gap: 0.35rem;
}

.service-highlights dt,
.service-facts dt {
  color: var(--color-muted);
  font-size: 0.8rem;
  font-weight: 800;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}

.service-highlights dd,
.service-facts dd {
  margin: 0;
  line-height: 1.6;
}

.service-sections {
  display: grid;
}

.service-section {
  position: relative;
  isolation: isolate;
  display: grid;
  grid-template-columns: minmax(26rem, 38rem) minmax(0, 1fr);
  gap: clamp(2.8rem, 4vw, 4.6rem);
  align-items: start;
  padding: 3.1rem 0;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.service-section:last-child {
  border-bottom: 1px solid rgba(45, 36, 29, 0.08);
}

.service-section__stage {
  position: absolute;
  top: 1.35rem;
  bottom: 1.6rem;
  left: clamp(1rem, 2.2vw, 1.85rem);
  width: clamp(19rem, 33vw, 35rem);
  border-radius: 1.8rem;
  pointer-events: none;
  z-index: 0;
}

.service-section--filled .service-section__stage {
  background: linear-gradient(165deg, rgba(181, 155, 87, 0.24), rgba(181, 155, 87, 0.17) 38%, rgba(181, 155, 87, 0.08) 68%, rgba(181, 155, 87, 0.02) 100%);
}

.service-section--outlined .service-section__stage {
  border: 5px double rgba(181, 155, 87, 0.5);
}

.service-section__media {
  display: flex;
  align-self: start;
  justify-content: flex-start;
  position: relative;
  z-index: 1;
}

.service-section__media-frame {
  position: relative;
  width: min(100%, 34.5rem);
}

.service-section__media img {
  position: relative;
  z-index: 1;
  width: 100%;
  height: auto;
  border: 1px solid rgba(45, 36, 29, 0.08);
  border-radius: 14px;
  object-fit: contain;
  background: rgba(255, 255, 255, 0.82);
  box-shadow: 0 14px 28px rgba(44, 32, 22, 0.1);
}

.service-section__body {
  display: grid;
  gap: 1.25rem;
  max-width: 56rem;
  position: relative;
  z-index: 1;
}

.service-section--reverse .service-section__stage {
  left: auto;
  right: clamp(1rem, 2.2vw, 1.85rem);
}

.service-section--reverse .service-section__media {
  order: 2;
  justify-content: flex-end;
}

.service-section--reverse .service-section__body {
  order: 1;
}

.service-section__heading {
  display: grid;
  gap: 0.7rem;
}

.service-section__heading .section-title {
  font-size: clamp(1.95rem, 3.2vw, 2.8rem);
  max-width: 46rem;
}

.service-section__price {
  margin: 0;
  color: var(--color-accent-deep);
  font-size: 1rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.service-facts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr));
  gap: 1rem 1.4rem;
  margin: 0;
  padding-top: 0.25rem;
}

.service-section__bullets {
  margin: 0;
  padding-left: 1.2rem;
  color: var(--color-muted);
}

.service-section__bullets li + li {
  margin-top: 0.6rem;
}

.service-lists {
  display: grid;
  gap: 1rem;
}

.service-list {
  padding-left: 1rem;
  border-left: 2px solid rgba(45, 36, 29, 0.1);
}

.service-list--muted {
  border-left-color: rgba(181, 155, 87, 0.42);
}

.service-list--alert {
  border-left-color: rgba(163, 84, 64, 0.42);
}

.service-list h3,
.service-pricing__table h3 {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: 2rem;
  line-height: 1.02;
}

.service-list ul {
  margin: 0.8rem 0 0;
  padding-left: 1.15rem;
  color: var(--color-muted);
  line-height: 1.75;
}

.service-list li + li {
  margin-top: 0.45rem;
}

.service-pricing {
  display: grid;
  gap: 1rem;
}

.service-pricing__table {
  padding-top: 0.2rem;
}

.service-pricing__rows {
  display: grid;
  gap: 0.45rem;
  margin: 0.95rem 0 0;
}

.service-pricing__rows div {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 1rem;
  align-items: baseline;
  padding: 0.8rem 0;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.service-pricing__rows div:first-child {
  padding-top: 0;
  border-top: 0;
}

.service-pricing__rows dt {
  color: var(--color-muted);
}

.service-pricing__rows dd {
  margin: 0;
  font-weight: 800;
}

@media (max-width: 960px) {
  .service-section {
    grid-template-columns: 1fr;
    gap: 1.8rem;
    padding: 2.6rem 0;
  }

  .service-section__stage {
    top: 0.8rem;
    bottom: auto;
    left: 0.6rem;
    width: min(calc(100% - 0.6rem), 29rem);
    height: min(68vw, 20rem);
  }

  .service-section__media {
    justify-content: center;
  }

  .service-section--reverse .service-section__stage {
    left: 0.6rem;
    right: auto;
  }

  .service-section__media-frame {
    width: min(100%, 29rem);
  }

  .service-section--reverse .service-section__media,
  .service-section--reverse .service-section__body {
    order: initial;
  }
}

@media (max-width: 720px) {
  .service-pricing__rows div {
    grid-template-columns: 1fr;
    gap: 0.25rem;
  }
}
</style>
