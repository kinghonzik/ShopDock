<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages.depilace

useStorefrontSeo({
  title: content.seoTitle,
  description: content.seoDescription,
  image: '/img/depilace-pastou2.jpg',
})
</script>

<template>
  <ContentServiceDetailPage :content="content">
    <template #hero>
      <span class="eyebrow eyebrow--center">Salonová péče</span>
      <h1 class="display-title service-hero__title">
        Depilace <em class="italic-accent">cukrovou pastou a&nbsp;voskem</em>
      </h1>
      <p class="service-hero__tagline">
        Dámská i&nbsp;pánská depilace — cukrová pasta, roll-on vosk Starpil
        a&nbsp;šetrný vosk Cirépil. Pro každou partii to nejvhodnější.
      </p>
    </template>

    <template #cta>
      <span class="eyebrow eyebrow--center">Rezervace</span>
      <h2 class="section-title service-cta__title">
        Nevíte, kterou <em class="italic-accent">metodu zvolit?</em>
      </h2>
      <p class="service-cta__text">
        Ozvěte se — ráda s&nbsp;vámi proberu, která depilace je pro konkrétní
        partii nejvhodnější a&nbsp;jak často ji opakovat.
      </p>
    </template>
  </ContentServiceDetailPage>
</template>

<style scoped>
:deep(.service-item__pricing) {
  gap: 1.2rem;
}

:deep(.service-price__title) {
  font-size: 0.72rem;
  margin-bottom: 0.7rem;
}

:deep(.service-price__row) {
  padding: 0.5rem 0;
  gap: 0.8rem;
}

:deep(.service-price__row dt) {
  font-size: 1.05rem;
  line-height: 1.3;
}

:deep(.service-price__row dd) {
  font-size: 1.1rem;
}

@media (max-width: 640px) {
  :deep(.service-price__row dt) {
    font-size: 0.98rem;
  }

  :deep(.service-price__row dd) {
    font-size: 1.02rem;
  }

  :deep(.service-price__row) {
    padding: 0.42rem 0;
  }
}
</style>
