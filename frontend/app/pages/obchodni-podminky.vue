<script setup lang="ts">
const api = useStorefrontApi()
const { data: document } = await useAsyncData('document-conditions', () => api.getDocument('conditions'))

useStorefrontSeo({
  title: 'Obchodní podmínky',
  description: 'Obchodní podmínky webu a e-shopu LK Kosmetika.',
})
</script>

<template>
  <article class="legal-page">
    <section class="service-hero">
      <div class="container service-hero__inner">
        <span class="eyebrow eyebrow--center">Právní informace</span>
        <h1 class="display-title service-hero__title">
          {{ document?.title || 'Obchodní podmínky' }}
        </h1>
        <p class="service-hero__tagline">
          Pravidla nákupu, dodání a reklamací v e-shopu LK Kosmetika.
        </p>
      </div>
    </section>

    <section class="section legal-section">
      <div class="container">
        <div class="legal-content content-html" v-html="document?.content_html" />
      </div>
    </section>
  </article>
</template>

<style scoped>
.service-hero {
  padding: clamp(3rem, 7vw, 5.5rem) 0 clamp(1.5rem, 4vw, 2.5rem);
}

.service-hero__inner {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 1rem;
}

.service-hero__title {
  margin: 0;
}

.service-hero__tagline {
  max-width: 34rem;
  margin: 0;
  color: var(--color-ink-soft);
  line-height: 1.6;
}

.legal-section {
  padding-top: 0;
  padding-bottom: clamp(4rem, 8vw, 6rem);
}

.legal-content {
  max-width: 62rem;
  margin: 0 auto;
  font-size: 1.02rem;
}

.legal-content :deep(*) {
  background: transparent !important;
  font-size: inherit !important;
  font-family: inherit !important;
  line-height: inherit !important;
}

.legal-content :deep(p),
.legal-content :deep(li),
.legal-content :deep(span) {
  color: var(--color-ink-soft) !important;
}

.legal-content :deep(p) {
  margin: 0 0 1.1rem !important;
}

.legal-content :deep(a),
.legal-content :deep(a span) {
  color: var(--color-accent-deep) !important;
}

.legal-content {
  line-height: 1.75;
}

.legal-content :deep(h2) {
  margin: 2.4rem 0 0.9rem;
  font-size: clamp(1.4rem, 2.4vw, 1.8rem);
}

.legal-content :deep(h3) {
  margin: 1.8rem 0 0.6rem;
  font-size: clamp(1.15rem, 2vw, 1.35rem);
}

.legal-content :deep(h2:first-child),
.legal-content :deep(h3:first-child) {
  margin-top: 0;
}

.legal-content :deep(p) {
  margin: 0 0 1.1rem;
}

.legal-content :deep(ul),
.legal-content :deep(ol) {
  margin: 0 0 1.3rem;
  padding-left: 1.3rem;
}

.legal-content :deep(li) {
  margin-bottom: 0.45rem;
}

.legal-content :deep(a) {
  transition: color 0.2s var(--ease);
}

.legal-content :deep(a:hover) {
  color: var(--color-ink);
}

.legal-content :deep(hr) {
  border: 0;
  border-top: 1px solid var(--color-line);
  margin: 2.4rem 0;
}
</style>
