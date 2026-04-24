<template>
  <div class="site-shell">
    <NuxtLoadingIndicator color="var(--color-accent)" />
    <NuxtRouteAnnouncer />
    <SiteHeader />
    <main class="site-main">
      <NuxtPage />
    </main>
    <SiteFooter />
    <ShopCartDrawer />
  </div>
</template>
