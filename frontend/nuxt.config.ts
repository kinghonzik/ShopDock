export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: false },
  css: ['~/assets/css/main.css'],
  runtimeConfig: {
    public: {
      apiBaseUrl: process.env.NUXT_PUBLIC_API_BASE_URL ?? 'http://localhost:8080/api',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL ?? 'http://localhost:3000',
    },
  },
  nitro: {
    prerender: {
      crawlLinks: true,
      failOnError: false,
    },
  },
  hooks: {
    async 'nitro:config'(nitroConfig) {
      if (process.env.NUXT_DISABLE_PRERENDER_CATALOG === '1') {
        return
      }

      const apiBase = (process.env.NUXT_PUBLIC_API_BASE_URL ?? 'http://localhost:8080/api').replace(/\/+$/, '')

      try {
        const response = await fetch(`${apiBase}/storefront/catalog`)
        if (!response.ok) {
          throw new Error(`Catalog fetch failed: ${response.status}`)
        }
        const payload = await response.json() as { data?: Array<{ slug?: string | null }> }

        const fs = await import('node:fs/promises')
        const path = await import('node:path')
        const { fileURLToPath } = await import('node:url')
        const here = path.dirname(fileURLToPath(import.meta.url))
        const targetPath = path.join(here, 'public', 'storefront-catalog.json')
        await fs.writeFile(targetPath, JSON.stringify(payload), 'utf8')

        const slugRoutes = (payload.data ?? [])
          .map(item => item?.slug ? `/eshop/products/${item.slug}` : null)
          .filter((route): route is string => Boolean(route))

        nitroConfig.prerender = nitroConfig.prerender ?? {}
        nitroConfig.prerender.routes = [
          ...(nitroConfig.prerender.routes ?? []),
          '/eshop/products',
          ...slugRoutes,
        ]

        console.info(`[prerender] wrote catalog snapshot and queued ${slugRoutes.length} product detail routes`)
      } catch (error) {
        console.warn('[prerender] catalog fetch failed, skipping product slug prerender:', error)
      }
    },
  },
  ssr: true,
  app: {
    head: {
      htmlAttrs: {
        lang: 'cs',
      },
      titleTemplate: '%s | LK Kosmetika',
      link: [
        { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' },
      ],
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { property: 'og:site_name', content: 'LK Kosmetika' },
        { property: 'og:locale', content: 'cs_CZ' },
      ],
    },
  },
});
