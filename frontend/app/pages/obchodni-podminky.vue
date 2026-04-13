<script setup lang="ts">
const api = useStorefrontApi()
const { data: document } = await useAsyncData('document-conditions', () => api.getDocument('conditions'))

useSeoMeta({
  title: 'Obchodní podmínky',
  description: 'Obchodní podmínky webu a e-shopu LK Kosmetika.',
})
</script>

<template>
  <article>
    <section class="page-hero">
      <div class="container">
        <div class="page-hero__panel">
          <span class="eyebrow">Právní informace</span>
          <h1 class="section-title">
            {{ document?.title || 'Obchodní podmínky' }}
          </h1>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="surface-card legal-card">
          <div class="content-html" v-html="document?.content_html" />
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.legal-card {
  padding: clamp(1.4rem, 3vw, 2.5rem);
}
</style>
