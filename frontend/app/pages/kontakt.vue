<script setup lang="ts">
import { defaultContact } from '~/data/presentation'

const { data: settings } = await useStorefrontSettings()

const companyName = computed(() => settings.value.business.company_name || defaultContact.companyName)
const email = computed(() => settings.value.contact.mail_from || defaultContact.email)
const phone = computed(() => settings.value.contact.phone || defaultContact.phone)
const street = computed(() => settings.value.business.address.street || defaultContact.street)
const city = computed(() => settings.value.business.address.city || defaultContact.city)
const zip = computed(() => settings.value.business.address.zip || defaultContact.zip)
const ico = computed(() => settings.value.business.ico || defaultContact.ico)
const mapLat = '49.6434001'
const mapLng = '15.6911913'

const addressLine = computed(() => `${street.value}, ${city.value}, PSČ ${zip.value}`)
const mapEmbedSrc = computed(() => `https://maps.google.com/maps?hl=cs&q=${mapLat},${mapLng}&z=15&output=embed`)
const mapLink = computed(() => `https://www.google.com/maps/search/?api=1&query=${mapLat},${mapLng}`)

useSeoMeta({
  title: 'Kontakt',
  description: 'Kontaktní údaje a adresa salonu LK Kosmetika v České Bělé.',
})
</script>

<template>
  <article>
    <section class="page-hero contact-shell">
      <div class="container">
        <div class="page-hero__panel contact-panel">

          <header class="contact-panel__header">
            <span class="eyebrow">Kontakt</span>
            <h1 class="section-title">Ozvěte se nebo se stavte v&nbsp;salonu</h1>
          </header>

          <div class="contact-panel__body">
            <div class="contact-panel__info">
              <h2 class="section-title contact-panel__name">
                {{ companyName }}
              </h2>

              <dl class="contact-list">
                <div class="contact-list__row">
                  <dt>E-mail</dt>
                  <dd><a :href="`mailto:${email}`">{{ email }}</a></dd>
                </div>
                <div class="contact-list__row">
                  <dt>Mobil</dt>
                  <dd><a :href="`tel:${phone.replaceAll(' ', '')}`">{{ phone }}</a></dd>
                </div>
                <div class="contact-list__row">
                  <dt>Adresa</dt>
                  <dd>{{ addressLine }}</dd>
                </div>
                <div class="contact-list__row">
                  <dt>IČ</dt>
                  <dd>{{ ico }}</dd>
                </div>
              </dl>
            </div>

            <aside class="contact-panel__aside">
              <span class="eyebrow">Návštěva</span>
              <div class="prose contact-panel__copy">
                <p>Pokud si nejste jistá, které ošetření zvolit, napište nebo zavolejte. Společně vybereme variantu podle typu pleti, citlivosti i&nbsp;očekávání.</p>
                <p>Na první návštěvě je vždy důležitější správná volba postupu než co největší množství úkonů navíc.</p>
              </div>
            </aside>
          </div>

          <section class="contact-panel__map">
            <div class="contact-panel__map-header">
              <span class="eyebrow">Mapa</span>
              <a :href="mapLink" class="map-open-btn" rel="noreferrer" target="_blank">
                Otevřít v mapách
                <svg aria-hidden="true" fill="none" height="11" viewBox="0 0 12 12" width="11" xmlns="http://www.w3.org/2000/svg">
                  <path d="M2.5 9.5L9.5 2.5M9.5 2.5H4.5M9.5 2.5V7.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
                </svg>
              </a>
            </div>

            <div class="contact-panel__map-frame">
              <iframe
                :src="mapEmbedSrc"
                allowfullscreen
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="Mapa LK Kosmetika"
              />
            </div>
          </section>

        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.contact-shell {
  padding-top: 2.5rem;
  padding-bottom: 2rem;
}

.contact-panel {
  display: grid;
  gap: 0;
  background:
    linear-gradient(180deg, rgba(181, 155, 87, 0) 0%, rgba(181, 155, 87, 0.01) 34%, rgba(181, 155, 87, 0.028) 60%, rgba(181, 155, 87, 0.05) 84%, rgba(181, 155, 87, 0.075) 100%),
    radial-gradient(circle at 18% 100%, rgba(181, 155, 87, 0.075) 0%, rgba(181, 155, 87, 0.045) 22%, rgba(181, 155, 87, 0.018) 42%, rgba(181, 155, 87, 0.005) 58%, rgba(181, 155, 87, 0) 76%),
    linear-gradient(160deg, rgba(255, 250, 244, 0.98) 0%, rgba(247, 239, 228, 0.95) 52%, rgba(241, 232, 217, 0.92) 100%);
}

.contact-panel__header {
  display: grid;
  gap: 0.75rem;
  padding-bottom: 2rem;
}

.contact-panel__body {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(20rem, 0.9fr);
  gap: 2rem;
  align-items: start;
  padding-top: 2rem;
  padding-bottom: 2rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
  border-bottom: 1px solid rgba(45, 36, 29, 0.08);
}

.contact-panel__name {
  margin-bottom: 1.5rem;
}

/* Contact list */
.contact-list {
  margin: 0;
  padding: 0;
}

.contact-list__row {
  display: grid;
  grid-template-columns: 8rem 1fr;
  gap: 1rem;
  padding: 0.5rem 0;
  align-items: baseline;
}

.contact-list__row dt {
  margin: 0;
  font-size: 0.72rem;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
  font-weight: 700;
}

.contact-list__row dd {
  margin: 0;
  color: var(--color-ink);
  font-weight: 500;
}

.contact-list__row dd a {
  color: var(--color-ink);
  transition: color 0.15s ease;
}

.contact-list__row dd a:hover {
  color: var(--color-accent-deep);
}

/* Aside */
.contact-panel__aside {
  display: grid;
  gap: 1.1rem;
  align-content: start;
  background: rgba(181, 155, 87, 0.06);
  border: 1px solid rgba(181, 155, 87, 0.18);
  border-radius: var(--radius-md);
  padding: 1.5rem 1.75rem;
}

/* Map */
.contact-panel__map {
  display: grid;
  gap: 1.1rem;
  padding-top: 2rem;
}

.contact-panel__map-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.map-open-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.8rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--color-accent-deep);
  border: 1px solid rgba(181, 155, 87, 0.35);
  border-radius: 999px;
  padding: 0.35rem 0.85rem;
  transition: background 0.18s ease, border-color 0.18s ease;
}

.map-open-btn:hover {
  background: rgba(181, 155, 87, 0.1);
  border-color: rgba(181, 155, 87, 0.5);
}

.contact-panel__map-frame {
  overflow: hidden;
  border-radius: var(--radius-lg);
  border: 1px solid rgba(45, 36, 29, 0.12);
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 6px 16px rgba(44, 32, 22, 0.025);
}

.contact-panel__map-frame iframe {
  display: block;
  width: 100%;
  height: 26rem;
  border: 0;
}

@media (max-width: 720px) {
  .contact-shell {
    padding-top: 2rem;
  }

  .contact-panel__body {
    grid-template-columns: 1fr;
    gap: 1.25rem;
    padding-top: 1.5rem;
    padding-bottom: 1.5rem;
  }

  .contact-list__row {
    grid-template-columns: 7rem 1fr;
  }

  .contact-panel__map {
    padding-top: 1.5rem;
  }

  .contact-panel__map-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .contact-panel__map-frame iframe {
    height: 21rem;
  }
}
</style>
