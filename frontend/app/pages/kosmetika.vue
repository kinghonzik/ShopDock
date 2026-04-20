<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages.kosmetika

useSeoMeta({
  title: content.seoTitle,
  description: content.seoDescription,
})
</script>

<template>
  <ContentServiceCardsContent :content="content" />
</template>
