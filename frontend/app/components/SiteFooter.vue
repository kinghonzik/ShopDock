<script setup lang="ts">
import { defaultContact } from '~/data/presentation'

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

const serviceLinks = [
  { label: 'Kosmetika', to: '/kosmetika' },
  { label: 'Mezoterapie', to: '/mezoterapie' },
  { label: 'Lash & Brow Bar', to: '/brow-lash-bar' },
  { label: 'Depilace', to: '/depilace' },
  { label: 'Pedikúra', to: '/pedikura' },
]

const aboutLinks = [
  { label: 'Úvod', to: '/' },
  { label: 'O mně', to: '/o-mne' },
  { label: 'Kontakt', to: '/kontakt' },
  { label: 'E-shop', to: '/eshop/products' },
]

const legalLinks = [
  { label: 'Zpracování osobních údajů', to: '/gdpr' },
  { label: 'Obchodní podmínky', to: '/obchodni-podminky' },
]
</script>

<template>
  <footer class="site-footer">
    <div class="container site-footer__inner">
      <div class="site-footer__brand">
        <img alt="LK Kosmetika" class="site-footer__logo" src="/logo-light.png">
        <p class="site-footer__tagline">
          Kosmetický salon<br>
          <em>Lucie Kováříková</em>
        </p>
      </div>

      <section class="site-footer__col">
        <h3 class="site-footer__heading">
          Kontakt
        </h3>
        <ul class="site-footer__list">
          <li><a :href="`tel:${phone.replaceAll(' ', '')}`">{{ phone }}</a></li>
          <li><a :href="`mailto:${email}`">{{ email }}</a></li>
          <li>{{ street }}</li>
          <li>PSČ {{ zip }}</li>
          <li class="site-footer__muted">
            IČ: {{ ico }}
          </li>
        </ul>
      </section>

      <section class="site-footer__col">
        <h3 class="site-footer__heading">
          Služby
        </h3>
        <ul class="site-footer__list">
          <li v-for="item in serviceLinks" :key="item.to">
            <NuxtLink :to="item.to">
              {{ item.label }}
            </NuxtLink>
          </li>
        </ul>
      </section>

      <section class="site-footer__col">
        <h3 class="site-footer__heading">
          Salon
        </h3>
        <ul class="site-footer__list">
          <li v-for="item in aboutLinks" :key="item.to">
            <NuxtLink :to="item.to">
              {{ item.label }}
            </NuxtLink>
          </li>
        </ul>

        <div class="site-footer__socials">
          <a v-if="facebook" :href="facebook" aria-label="Facebook" rel="noreferrer" target="_blank">
            <svg aria-hidden="true" fill="currentColor" height="26" viewBox="0 0 24 24" width="26">
              <path d="M13.5 21.88V13.5h2.78l.42-3.22H13.5V8.22c0-.93.26-1.57 1.6-1.57h1.71V3.77c-.3-.04-1.31-.13-2.5-.13-2.47 0-4.17 1.51-4.17 4.28v2.38H7.34v3.22h2.8v8.36z" />
            </svg>
          </a>
          <a v-if="instagram" :href="instagram" aria-label="Instagram" rel="noreferrer" target="_blank">
            <svg aria-hidden="true" fill="none" height="16" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" width="16">
              <rect height="18" rx="5" width="18" x="3" y="3" />
              <circle cx="12" cy="12" r="3.5" />
              <circle cx="17.5" cy="6.5" fill="currentColor" r="1" stroke="none" />
            </svg>
          </a>
        </div>
      </section>
    </div>

    <div class="container site-footer__bottom">
      <p class="site-footer__copyright">
        {{ companyName }} · © {{ year }}
      </p>
      <div class="site-footer__legal">
        <NuxtLink v-for="item in legalLinks" :key="item.to" :to="item.to">
          {{ item.label }}
        </NuxtLink>
      </div>
    </div>
  </footer>
</template>

<style scoped>
.site-footer {
  background: var(--color-dark);
  color: rgba(250, 247, 242, 0.78);
  padding: 5rem 0 1.5rem;
  margin-top: 0;
}

.site-footer__inner {
  display: grid;
  grid-template-columns: 1.3fr 1fr 1fr 1fr;
  gap: 3rem;
  padding-bottom: 3rem;
}

.site-footer__brand {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 1.2rem;
}

.site-footer__logo {
  width: 8rem;
  height: auto;
}

.site-footer__tagline {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.3rem;
  line-height: 1.4;
  color: rgba(250, 247, 242, 0.88);
}

.site-footer__tagline em {
  font-style: italic;
  color: var(--color-accent);
}

.site-footer__heading {
  margin: 0 0 1.1rem;
  font-family: 'Manrope', sans-serif;
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 0.32em;
  text-transform: uppercase;
  color: var(--color-accent);
}

.site-footer__list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.55rem;
}

.site-footer__list a,
.site-footer__list li {
  color: rgba(250, 247, 242, 0.72);
  font-size: 0.92rem;
  line-height: 1.5;
  transition: color 0.2s var(--ease);
}

.site-footer__list a:hover {
  color: var(--color-accent);
}

.site-footer__muted {
  opacity: 0.6;
  padding-top: 0.4rem;
  border-top: 1px solid rgba(250, 247, 242, 0.1);
  margin-top: 0.3rem;
}

.site-footer__socials {
  display: inline-flex;
  gap: 0.8rem;
  margin-top: 1.5rem;
}

.site-footer__socials a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 3.3rem;
  height: 3.3rem;
  border: 1px solid rgba(250, 247, 242, 0.22);
  color: rgba(250, 247, 242, 0.78);
  transition: border-color 0.2s var(--ease), color 0.2s var(--ease), background-color 0.2s var(--ease);
}

.site-footer__socials a:hover {
  border-color: var(--color-accent);
  color: var(--color-accent);
  background: rgba(158, 165, 116, 0.08);
}

.site-footer__bottom {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1.2rem;
  padding-top: 1.5rem;
  border-top: 1px solid rgba(250, 247, 242, 0.1);
}

.site-footer__copyright {
  margin: 0;
  font-size: 0.78rem;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: rgba(250, 247, 242, 0.48);
}

.site-footer__legal {
  display: inline-flex;
  gap: 1.4rem;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.site-footer__legal a {
  font-size: 0.78rem;
  color: rgba(250, 247, 242, 0.58);
  transition: color 0.2s var(--ease);
}

.site-footer__legal a:hover {
  color: var(--color-accent);
}

@media (max-width: 1000px) {
  .site-footer__inner {
    grid-template-columns: 1fr 1fr;
    gap: 2.5rem;
  }

  .site-footer__brand {
    grid-column: 1 / -1;
  }
}

@media (max-width: 600px) {
  .site-footer__inner {
    grid-template-columns: 1fr;
    gap: 2.4rem;
  }

  .site-footer__col {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
  }

  .site-footer__list {
    justify-items: center;
  }

  .site-footer__muted {
    border-top: 0;
    padding-top: 0;
    margin-top: 0;
  }

  .site-footer__socials {
    justify-content: center;
  }

  .site-footer__bottom {
    flex-direction: column;
    align-items: center;
    text-align: center;
  }

  .site-footer__legal {
    justify-content: center;
  }
}
</style>
