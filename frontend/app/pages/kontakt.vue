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
          <div class="contact-panel__header">
            <span class="eyebrow">Kontakt</span>
            <h1 class="section-title">
              Ozvěte se nebo se stavte v salonu
            </h1>
          </div>

          <div class="contact-panel__body">
            <section>
              <h2 class="section-title contact-panel__title">
                {{ companyName }}
              </h2>

              <div class="contact-table">
                <div>E-mail</div>
                <a :href="`mailto:${email}`">{{ email }}</a>
                <div>Mobil</div>
                <a :href="`tel:${phone.replaceAll(' ', '')}`">{{ phone }}</a>
                <div>Adresa</div>
                <span>{{ addressLine }}</span>
                <div>IČ</div>
                <span>{{ ico }}</span>
              </div>
            </section>

            <aside class="contact-panel__aside">
              <span class="eyebrow">Návštěva</span>

              <div class="prose contact-panel__copy">
                <p>Pokud si nejste jistá, které ošetření zvolit, napište nebo zavolejte. Společně vybereme variantu podle typu pleti, citlivosti i očekávání.</p>
                <p>Na první návštěvě je vždy důležitější správná volba postupu než co největší množství úkonů navíc.</p>
              </div>
            </aside>
          </div>

          <section class="contact-panel__map">
            <div class="contact-panel__map-header">
              <span class="eyebrow">Mapa</span>
              <a :href="mapLink" rel="noreferrer" target="_blank">Otevřít v mapách</a>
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
  padding-bottom: 1.25rem;
}

.contact-panel {
  display: grid;
  gap: 2.15rem;
  background:
    linear-gradient(180deg, rgba(181, 155, 87, 0) 0%, rgba(181, 155, 87, 0.01) 34%, rgba(181, 155, 87, 0.028) 60%, rgba(181, 155, 87, 0.05) 84%, rgba(181, 155, 87, 0.075) 100%),
    radial-gradient(circle at 18% 100%, rgba(181, 155, 87, 0.075) 0%, rgba(181, 155, 87, 0.045) 22%, rgba(181, 155, 87, 0.018) 42%, rgba(181, 155, 87, 0.005) 58%, rgba(181, 155, 87, 0) 76%),
    linear-gradient(160deg, rgba(255, 250, 244, 0.98) 0%, rgba(247, 239, 228, 0.95) 52%, rgba(241, 232, 217, 0.92) 100%);
}

.contact-panel__header {
  display: grid;
  gap: 0.9rem;
}

.contact-panel__body {
  display: grid;
  grid-template-columns: minmax(0, 1.08fr) minmax(21rem, 0.92fr);
  gap: 1.9rem;
  align-items: start;
  padding-top: 1.7rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.contact-panel__title {
  margin-bottom: 1.45rem;
}

.contact-panel__aside {
  display: grid;
  gap: 1.2rem;
  align-content: start;
  padding-left: 1.8rem;
  border-left: 1px solid rgba(45, 36, 29, 0.08);
}

.contact-table {
  display: grid;
  grid-template-columns: 10rem 1fr;
  gap: 1rem 1.25rem;
}

.contact-table div {
  font-weight: 800;
}

.contact-table a,
.contact-table span {
  color: var(--color-muted);
}

.contact-panel__copy {
  max-width: 28rem;
}

.contact-panel__map {
  display: grid;
  gap: 1rem;
  padding-top: 1.7rem;
  border-top: 1px solid rgba(45, 36, 29, 0.08);
}

.contact-panel__map-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.contact-panel__map-header a {
  color: var(--color-muted);
  font-size: 0.95rem;
}

.contact-panel__map-frame {
  overflow: hidden;
  border-radius: 1.2rem;
  border: 1px solid rgba(45, 36, 29, 0.14);
  background: rgba(255, 255, 255, 0.92);
  box-shadow: 0 6px 16px rgba(44, 32, 22, 0.025);
}

.contact-panel__map-frame iframe {
  display: block;
  width: 100%;
  height: 25rem;
  border: 0;
}

@media (max-width: 720px) {
  .contact-panel__body,
  .contact-table {
    grid-template-columns: 1fr;
  }

  .contact-panel__body {
    gap: 1rem;
    padding-top: 1.2rem;
  }

  .contact-panel__aside {
    padding-left: 0;
    padding-top: 1.2rem;
    border-left: 0;
    border-top: 1px solid rgba(45, 36, 29, 0.08);
  }

  .contact-table {
    gap: 0.35rem;
  }

  .contact-panel__map {
    padding-top: 1.2rem;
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
