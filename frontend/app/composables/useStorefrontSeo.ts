import type { MaybeRefOrGetter } from 'vue'

type SeoInput = {
  title: MaybeRefOrGetter<string | undefined | null>
  description: MaybeRefOrGetter<string | undefined | null>
  image?: MaybeRefOrGetter<string | undefined | null>
  type?: 'website' | 'article' | 'product'
}

const DEFAULT_IMAGE = '/logo-dark.png'

export function useStorefrontSeo(input: SeoInput) {
  const config = useRuntimeConfig()
  const route = useRoute()
  const siteUrl = String(config.public.siteUrl || '').replace(/\/$/, '')

  const canonical = computed(() => `${siteUrl}${route.path === '/' ? '' : route.path}`)

  const ogImageAbs = computed(() => {
    const raw = toValue(input.image) || DEFAULT_IMAGE
    if (/^https?:\/\//i.test(raw)) return raw
    return `${siteUrl}${raw.startsWith('/') ? '' : '/'}${raw}`
  })

  const title = computed(() => toValue(input.title) || undefined)
  const description = computed(() => toValue(input.description) || undefined)

  useSeoMeta({
    title: () => title.value,
    description: () => description.value,
    ogTitle: () => title.value,
    ogDescription: () => description.value,
    ogUrl: () => canonical.value,
    ogType: input.type ?? 'website',
    ogImage: () => ogImageAbs.value,
    ogImageAlt: () => title.value,
    twitterTitle: () => title.value,
    twitterDescription: () => description.value,
    twitterImage: () => ogImageAbs.value,
    twitterCard: 'summary_large_image',
  })

  useHead(() => ({
    link: [{ rel: 'canonical', href: canonical.value }],
  }))
}
