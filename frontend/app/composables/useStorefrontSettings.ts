import { defaultContact } from '~/data/presentation'
import type { StorefrontSettings } from '~/types/storefront'

const fallbackSettings: StorefrontSettings = {
  social: {
    facebook: defaultContact.facebook,
    instagram: defaultContact.instagram,
  },
  business: {
    company_name: defaultContact.companyName,
    company_legal_name: defaultContact.companyName,
    ico: defaultContact.ico,
    dic: null,
    address: {
      street: defaultContact.street,
      city: defaultContact.city,
      zip: defaultContact.zip,
      country: 'Česká republika',
    },
    bank_account: null,
    bank_iban: null,
    bank_bic: null,
    vat_rate: null,
    price_unit: 'Kč',
    qr_payments_enabled: false,
    qr_payment_note: null,
  },
  contact: {
    phone: defaultContact.phone,
    mail_from: defaultContact.email,
    notification_emails: [],
  },
  catalogue: {
    mode: 'catalog',
    new_orders_allowed: false,
    info_message: null,
    source: 'static',
  },
  seo: {
    default_title: 'LK Kosmetika',
    default_description: 'Kosmetické služby, lash & brow bar, mezoterapie, depilace a e-shop.',
  },
  shipping_methods: [],
  payment_methods: [],
}

export function useStorefrontSettings() {
  const api = useStorefrontApi()
  const nuxtApp = useNuxtApp()

  return useAsyncData('store-settings', async () => {
    const shared = (nuxtApp as any)._storeSettingsPromise as Promise<StorefrontSettings> | undefined
    if (shared) return shared

    const promise = api.getStoreSettings().catch(() => fallbackSettings)
    ;(nuxtApp as any)._storeSettingsPromise = promise
    return await promise
  }, {
    default: () => fallbackSettings,
    dedupe: 'defer',
  })
}
