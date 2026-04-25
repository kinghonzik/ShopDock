<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages.mezoterapie


useStorefrontSeo({
  title: content.seoTitle,
  description: content.seoDescription,
  image: '/img/mezoterapie2.jpg',
})
</script>

<template>
  <ContentServiceDetailPage :content="content">
    <template #hero>
      <span class="eyebrow eyebrow--center">Salonová péče</span>
      <h1 class="display-title service-hero__title">
        Mezoterapie <em class="italic-accent">dermaperem</em>
      </h1>
      <p class="service-hero__tagline">
        Švýcarské dermapero Dermica — 900&nbsp;vpichů za sekundu, 12&nbsp;jehel
        a&nbsp;stimulace tvorby vlastního kolagenu.
      </p>
    </template>

    <template #cta>
      <span class="eyebrow eyebrow--center">Rezervace</span>
      <h2 class="section-title service-cta__title">
        Zvažujete <em class="italic-accent">mezoterapii?</em>
      </h2>
      <p class="service-cta__text">
        Ráda s&nbsp;vámi proberu, zda je procedura pro vaši pleť vhodná,
        a&nbsp;navrhnu počet ošetření podle vašich cílů.
      </p>
    </template>
  </ContentServiceDetailPage>
</template>
