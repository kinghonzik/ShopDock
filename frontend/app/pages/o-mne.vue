<script setup lang="ts">
import { aboutParagraphs } from '~/data/presentation'

useSeoMeta({
  title: 'O mně',
  description: 'Lucie Kováříková a její profesní cesta, vzdělávání a zaměření salonu.',
})
</script>

<template>
  <article>
    <section class="page-hero">
      <div class="container">
        <div class="page-hero__panel">
          <span class="eyebrow">O mně</span>
          <h1 class="section-title">
            Lucie Kováříková
          </h1>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container about-grid">
        <div class="about-photo">
          <img alt="Lucie Kováříková" src="/img/o-me.jpg">
        </div>

        <div class="about-copy prose">
          <p v-for="paragraph in aboutParagraphs" :key="paragraph">
            {{ paragraph }}
          </p>
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.about-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.72fr) minmax(0, 1fr);
  gap: 2rem;
  align-items: start;
}

.about-photo img {
  width: min(100%, 32rem);
  height: auto;
  border-radius: var(--radius-lg);
}

.about-copy {
  padding-top: 0.35rem;
}

@media (max-width: 900px) {
  .about-grid {
    grid-template-columns: 1fr;
  }
}
</style>
