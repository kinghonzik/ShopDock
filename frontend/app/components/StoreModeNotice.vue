<script setup lang="ts">
const { data: settings } = await useStorefrontSettings()

const isCatalogMode = computed(() => settings.value.catalogue.mode === 'catalog')
</script>

<template>
  <p v-if="isCatalogMode" class="catalogue-notice">
    Produkty je možné procházet, ale objednávky jsou dočasně vypnuté.
  </p>
</template>

<style scoped>
.catalogue-notice {
  margin: 0;
  padding: 0.9rem 1rem;
  border-left: 3px solid rgba(181, 155, 87, 0.7);
  background: rgba(255, 255, 255, 0.46);
  color: var(--color-muted);
  line-height: 1.75;
}
</style>
