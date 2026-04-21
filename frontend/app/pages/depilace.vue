<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages.depilace

useSeoMeta({
  title: content.seoTitle,
  description: content.seoDescription,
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
