<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages['brow-lash-bar']

useStorefrontSeo({
  title: content.seoTitle,
  description: content.seoDescription,
  image: '/img/lash-lifting.jpg',
})
</script>

<template>
  <ContentServiceDetailPage :content="content">
    <template #hero>
      <span class="eyebrow eyebrow--center">Salonová péče</span>
      <h1 class="display-title service-hero__title">
        Brow &amp; Lash <em class="italic-accent">Bar</em>
      </h1>
      <p class="service-hero__tagline">
        Precizní architektura obočí, bio henna a&nbsp;lash lifting Bomb —
        přirozený rám obličeje a&nbsp;pohled, který ohromí.
      </p>
    </template>

    <template #cta>
      <span class="eyebrow eyebrow--center">Rezervace</span>
      <h2 class="section-title service-cta__title">
        Objednejte si <em class="italic-accent">úpravu</em>
      </h2>
      <p class="service-cta__text">
        Ráda s&nbsp;vámi najdu váš ideální tvar obočí nebo proberu, jestli je
        pro vás lash lifting vhodný. Stačí se ozvat.
      </p>
    </template>
  </ContentServiceDetailPage>
</template>
