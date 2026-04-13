<script setup lang="ts">
import { defaultContact, navigationLinks } from '~/data/presentation'

const year = new Date().getFullYear()
const { data: settings } = await useStorefrontSettings()

const companyName = computed(() => settings.value.business.company_name || defaultContact.companyName)
const email = computed(() => settings.value.contact.mail_from || defaultContact.email)
const phone = computed(() => settings.value.contact.phone || defaultContact.phone)
const street = computed(() => settings.value.business.address.street || defaultContact.street)
const zip = computed(() => settings.value.business.address.zip || defaultContact.zip)
const ico = computed(() => settings.value.business.ico || defaultContact.ico)
const facebook = computed(() => settings.value.social.facebook || defaultContact.facebook)
const instagram = computed(() => settings.value.social.instagram || defaultContact.instagram)

const addressLine = computed(() => `${street.value}, PSČ ${zip.value}`)

const footerLinks = navigationLinks.map(item => ({ label: item.label, to: item.to }))
const legalLinks = [
  { label: 'Zpracování osobních údajů', to: '/gdpr' },
  { label: 'Obchodní podmínky', to: '/obchodni-podminky' },
]
</script>

<template>
  <footer class="site-footer">
    <div class="container">
      <div class="site-footer__top">
        <section class="site-footer__column site-footer__column--contact">
          <span class="eyebrow">Kontakt</span>
          <h2 class="site-footer__title">
            {{ companyName }}
          </h2>

          <div class="site-footer__list">
            <a :href="`mailto:${email}`">{{ email }}</a>
            <a :href="`tel:${phone.replaceAll(' ', '')}`">{{ phone }}</a>
            <span>{{ addressLine }}</span>
            <span>IČ: {{ ico }}</span>
          </div>

          <div class="site-footer__legal site-footer__legal--contact">
            <NuxtLink v-for="item in legalLinks" :key="item.to" :to="item.to">
              {{ item.label }}
            </NuxtLink>
          </div>
        </section>

        <div class="site-footer__brand-column">
          <NuxtLink class="site-footer__brand" to="/">
            <img alt="LK Kosmetika" class="site-footer__logo" src="/logo-light.png">
          </NuxtLink>
        </div>

        <nav class="site-footer__column site-footer__column--nav">
          <span class="eyebrow">Navigace</span>

          <div class="site-footer__nav">
            <NuxtLink v-for="item in footerLinks" :key="item.to" :to="item.to">
              {{ item.label }}
            </NuxtLink>
          </div>
        </nav>
      </div>

      <div class="site-footer__bottom">
        <div class="site-footer__socials">
          <a v-if="facebook" :href="facebook" aria-label="Facebook" rel="noreferrer" target="_blank">
            <img alt="Facebook" src="/facebook.png">
          </a>
          <a v-if="instagram" :href="instagram" aria-label="Instagram" rel="noreferrer" target="_blank">
            <img alt="Instagram" src="/instagram.png">
          </a>
        </div>

        <p class="site-footer__copyright">
          LK Kosmetika © {{ year }}
        </p>
      </div>
    </div>
  </footer>
</template>

<style scoped>
.site-footer {
  margin-top: 4rem;
  background: var(--color-dark);
  color: rgba(255, 249, 242, 0.92);
  padding: 3.2rem 0 1.35rem;
}

.site-footer__top {
  display: flex;
  align-items: flex-start;
  justify-content: center;
  gap: clamp(1.5rem, 3vw, 2.75rem);
  width: 100%;
  max-width: 47rem;
  margin: 0 auto;
}

.site-footer__column,
.site-footer__brand-column {
  display: grid;
  flex: 1 1 0;
  justify-items: center;
  align-content: start;
  text-align: center;
  min-width: 0;
  width: auto;
}

.site-footer__brand-column {
  gap: 1.75rem;
}

.site-footer__title {
  margin: 0.85rem 0 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(1.45rem, 2.2vw, 1.95rem);
  line-height: 1.06;
  max-width: 14rem;
}

.site-footer__list,
.site-footer__nav,
.site-footer__legal {
  display: grid;
  gap: 0.5rem;
}

.site-footer__list {
  margin-top: 1rem;
}

.site-footer__legal {
  width: min(100%, 13rem);
  justify-items: center;
  padding-top: 1rem;
  border-top: 1px solid rgba(255, 249, 242, 0.12);
}

.site-footer__legal--contact {
  margin-top: 1.15rem;
}

.site-footer__list a,
.site-footer__list span,
.site-footer__nav a,
.site-footer__legal a {
  color: rgba(255, 249, 242, 0.72);
  line-height: 1.65;
}

.site-footer__brand {
  display: flex;
  align-items: center;
  justify-content: center;
}

.site-footer__logo {
  width: 9.8rem;
}

.site-footer__bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-top: 2.2rem;
  padding-top: 1.1rem;
  border-top: 1px solid rgba(255, 249, 242, 0.12);
}

.site-footer__socials {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.site-footer__socials a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.08);
}

.site-footer__socials img {
  width: 1.32rem;
  height: 1.32rem;
}

.site-footer__copyright {
  margin: 0;
  color: rgba(255, 249, 242, 0.58);
  text-align: right;
}

@media (max-width: 960px) {
  .site-footer__top {
    flex-direction: column;
    align-items: center;
    gap: 1.8rem;
  }

  .site-footer__column,
  .site-footer__brand-column {
    width: 100%;
  }

  .site-footer__bottom {
    flex-direction: column;
  }

  .site-footer__socials {
    justify-content: center;
  }

  .site-footer__copyright {
    text-align: center;
  }
}
</style>
