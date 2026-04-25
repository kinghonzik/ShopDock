<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages.pedikura

useStorefrontSeo({
  title: content.seoTitle,
  description: content.seoDescription,
})
</script>

<template>
  <ContentServiceDetailPage :content="content">
    <template #hero>
      <span class="eyebrow eyebrow--center">Salonová péče</span>
      <h1 class="display-title service-hero__title">
        Pedikúra <em class="italic-accent">kosmetikou Peclavus</em>
      </h1>
      <p class="service-hero__tagline">
        Mokrá pedikúra s&nbsp;peelingem a&nbsp;relaxační masáží chodidel
        a&nbsp;lýtek — úleva od bolesti a&nbsp;uvolnění napětí.
      </p>
    </template>

    <template #cta>
      <span class="eyebrow eyebrow--center">Rezervace</span>
      <h2 class="section-title service-cta__title">
        Domluvme se na <em class="italic-accent">termínu</em>
      </h2>
      <p class="service-cta__text">
        Pravidelná pedikúra prodlouží efekt ošetření — intervaly doporučuji
        4&nbsp;až&nbsp;6 týdnů. Ráda vám najdu volný termín.
      </p>
    </template>
  </ContentServiceDetailPage>
</template>
