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
const mapLat = 49.6434001
const mapLng = 15.6911913
const mapBboxDelta = 0.006

const mapEmbedSrc = computed(() => {
  const left = mapLng - mapBboxDelta
  const right = mapLng + mapBboxDelta
  const top = mapLat + mapBboxDelta
  const bottom = mapLat - mapBboxDelta
  return `https://www.openstreetmap.org/export/embed.html?bbox=${left}%2C${bottom}%2C${right}%2C${top}&layer=mapnik`
})
const mapLink = computed(() => `https://www.openstreetmap.org/?mlat=${mapLat}&mlon=${mapLng}#map=17/${mapLat}/${mapLng}`)

// Google Maps varianta — zakomentováno, dokud nebude souhlas s cookies
// const mapEmbedSrc = computed(() => `https://maps.google.com/maps?hl=cs&q=${mapLat},${mapLng}&z=15&output=embed`)
// const mapLink = computed(() => `https://www.google.com/maps/search/?api=1&query=${mapLat},${mapLng}`)

useStorefrontSeo({
  title: 'Kontakt',
  description: 'Kontaktní údaje a adresa salonu LK Kosmetika v České Bělé.',
})
</script>

<template>
  <article class="contact-page">
    <section class="service-hero">
      <div class="container service-hero__inner">
        <span class="eyebrow eyebrow--center">Kontakt</span>
        <h1 class="display-title service-hero__title">
          Ozvěte se, nebo se <em class="italic-accent">stavte</em>
        </h1>
        <p class="service-hero__tagline">
          {{ companyName }} — {{ street }}, {{ city }}
        </p>
      </div>
    </section>

    <section class="section contact-section">
      <div class="container contact-grid">
        <div class="contact-info">
          <span class="eyebrow">Spojení</span>
          <dl class="contact-list">
            <div class="contact-list__row">
              <dt>Mobil</dt>
              <dd><a :href="`tel:${phone.replaceAll(' ', '')}`">{{ phone }}</a></dd>
            </div>
            <div class="contact-list__row">
              <dt>E-mail</dt>
              <dd><a :href="`mailto:${email}`">{{ email }}</a></dd>
            </div>
            <div class="contact-list__row">
              <dt>Adresa</dt>
              <dd>{{ street }}<br>{{ zip }} {{ city }}</dd>
            </div>
            <div class="contact-list__row">
              <dt>IČ</dt>
              <dd>{{ ico }}</dd>
            </div>
          </dl>

          <div class="contact-actions">
            <a class="btn btn--primary" :href="`tel:${phone.replaceAll(' ', '')}`">
              Zavolat
            </a>
            <a class="btn btn--ghost" :href="`mailto:${email}`">
              Napsat e-mail
            </a>
          </div>
        </div>

        <div class="contact-map">
          <div class="contact-map__header">
            <span class="eyebrow">Mapa</span>
            <a :href="mapLink" class="contact-map__open" rel="noreferrer" target="_blank">
              Otevřít v mapách
              <svg aria-hidden="true" fill="none" height="11" viewBox="0 0 12 12" width="11" xmlns="http://www.w3.org/2000/svg">
                <path d="M2.5 9.5L9.5 2.5M9.5 2.5H4.5M9.5 2.5V7.5" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" />
              </svg>
            </a>
          </div>
          <div class="contact-map__frame">
            <iframe
              :src="mapEmbedSrc"
              allowfullscreen
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
              title="Mapa LK Kosmetika"
            />
            <svg
              aria-hidden="true"
              class="contact-map__pin"
              fill="none"
              height="44"
              viewBox="0 0 24 32"
              width="32"
              xmlns="http://www.w3.org/2000/svg"
            >
              <path
                d="M12 0C5.37 0 0 5.2 0 11.6 0 20.3 12 32 12 32s12-11.7 12-20.4C24 5.2 18.63 0 12 0z"
                fill="#d6342a"
              />
              <circle cx="12" cy="11.6" fill="#fff" r="4.4" />
            </svg>
          </div>
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
.contact-section {
  padding-top: 2rem;
  padding-bottom: 6rem;
}

.contact-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr);
  gap: 4rem;
  align-items: stretch;
}

.contact-info {
  display: grid;
  grid-template-rows: auto auto auto 1fr;
  gap: 1.25rem;
  padding-left: 3rem;
}

.contact-info > .eyebrow {
  padding-top: 0.5rem;
}

.contact-list {
  margin-top: 0.5rem;
}


.contact-list {
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0;
}

.contact-list__row {
  display: grid;
  grid-template-columns: 7rem 1fr;
  gap: 1.5rem;
  padding: 0.9rem 0;
  align-items: baseline;
}

.contact-list__row dt {
  margin: 0;
  font-size: 0.88rem;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
  font-weight: 700;
}

.contact-list__row dd {
  margin: 0;
  color: var(--color-ink);
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.45rem;
  line-height: 1.3;
}

.contact-list__row dd a {
  color: var(--color-ink);
  text-decoration: none;
  border-bottom: 1px solid var(--color-line);
  transition: border-color 0.18s ease, color 0.18s ease;
}

.contact-list__row dd a:hover {
  color: var(--color-accent-deep);
  border-bottom-color: var(--color-accent);
}

.contact-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-top: 1.5rem;
}

.contact-map {
  display: grid;
  gap: 1rem;
}

.contact-map__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.contact-map__open {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
  border: 1px solid var(--color-accent);
  border-radius: 999px;
  padding: 0.4rem 0.95rem;
  transition: background 0.18s ease, color 0.18s ease;
}

.contact-map__open:hover {
  background: var(--color-accent);
  color: #fff;
}

.contact-map__frame {
  position: relative;
  overflow: hidden;
  border-radius: var(--radius-lg);
  border: 1px solid var(--color-line-strong);
  box-shadow: var(--shadow-soft);
  background: var(--color-surface);
}

.contact-map__frame iframe {
  display: block;
  width: 100%;
  height: 28rem;
  border: 0;
}

.contact-map__pin {
  position: absolute;
  left: 50%;
  top: 50%;
  transform: translate(-50%, calc(-100% + 4px));
  pointer-events: none;
  filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.35));
  z-index: 2;
}

@media (max-width: 960px) {
  .contact-grid {
    grid-template-columns: 1fr;
    gap: 2.5rem;
    align-items: start;
  }

  .contact-info {
    padding-left: 0;
  }
}

@media (max-width: 640px) {
  .contact-section {
    padding-bottom: 4rem;
  }

  .contact-list__row {
    grid-template-columns: 6rem 1fr;
    gap: 1rem;
  }

  .contact-list__row dd {
    font-size: 1.25rem;
  }

  .contact-map__frame iframe {
    height: 22rem;
  }

  .contact-map__header {
    flex-direction: column;
    align-items: flex-start;
    gap: 0.6rem;
  }
}
</style>
