<script setup lang="ts">
import { servicePages } from '~/data/presentation'

const content = servicePages['brow-lash-bar']

useSeoMeta({
  title: content.seoTitle,
  description: content.seoDescription,
})
</script>

<template>
  <ContentServicePageContent :content="content" />
</template>
