<script setup lang="ts">
useStorefrontSeo({
  title: 'O mně',
  description: 'Lucie Kováříková a její profesní cesta, vzdělávání a zaměření salonu.',
  type: 'article',
})

const specializations = [
  'Depilace cukrovou pastou',
  'Mezoterapie',
  'Chemický peeling',
  'Liftingová masáž obličeje',
  'Mikromasáž očního okolí',
  'Péče o aknózní pleť',
  'Lash lifting',
  'Úprava obočí bio Hennou',
  'Laminace obočí',
]
</script>

<template>
  <article class="about">
    <section class="about-hero">
      <div class="container about-hero__inner">
        <span class="eyebrow eyebrow--center">O mně</span>
        <h1 class="display-title about-hero__title">
          Lucie <em class="italic-accent">Kováříková</em>
        </h1>
        <p class="about-hero__tagline">
          Kosmetička, která věří, že péče o&nbsp;pleť je především o&nbsp;klidu,
          detailu a&nbsp;důvěře.
        </p>
      </div>
    </section>

    <section class="section about-intro">
      <div class="container about-intro__grid">
        <figure class="about-intro__portrait">
          <img alt="Lucie Kováříková" src="/img/o-me.jpg">
        </figure>

        <div class="about-intro__copy">
          <span class="eyebrow">Profesní cesta</span>
          <h2 class="section-title about-intro__title">
            Vzdělání pod záštitou ministerstva
          </h2>
          <div class="prose">
            <p>
              Jsem frekventantkou kosmetického institutu v&nbsp;Hradci Králové, kde jsem
              úspěšně zakončila profesní zkouškou akreditovaný kosmetický kurz pod záštitou
              ministerstva školství, mládeže a&nbsp;tělovýchovy.
            </p>
            <p>
              Dále jsem se pak vzdělávala v&nbsp;oboru a&nbsp;rozšiřovala si své služby
              dalšími nadstavbovými kurzy. Kurzy nekončím, svoji práci miluji a&nbsp;mojí
              největší vášní je sledovat vývoj tohoto odvětví.
            </p>
          </div>
        </div>
      </div>
    </section>

    <section class="section about-skills">
      <div class="container about-skills__inner">
        <div class="about-skills__head">
          <span class="eyebrow">Specializace</span>
          <h2 class="section-title">
            Nadstavbové <em class="italic-accent">kurzy a&nbsp;oblasti péče</em>
          </h2>
        </div>
        <ul class="about-skills__list">
          <li v-for="(item, i) in specializations" :key="item">
            <span class="about-skills__num">{{ String(i + 1).padStart(2, '0') }}</span>
            <span class="about-skills__label">{{ item }}</span>
          </li>
        </ul>
      </div>
    </section>

    <section class="section about-vision">
      <div class="container container--narrow about-vision__inner">
        <span class="eyebrow eyebrow--center">Vize</span>
        <blockquote class="about-vision__quote">
          <p>
            „Těším se na kurz depilace ve&nbsp;Španělsku, jelikož tam jsou největší mistři
            tohoto oboru. Jednou bych si přála otevřít v&nbsp;Čechách depilační centrum,
            kam budou klienti moci chodit jako k&nbsp;lékaři a&nbsp;na&nbsp;počkání
            dostat službu v&nbsp;příjemném, lázeňském prostředí."
          </p>
          <footer class="about-vision__sign">— Lucie Kováříková</footer>
        </blockquote>
      </div>
    </section>

    <section class="section about-cta">
      <div class="container about-cta__inner">
        <span class="eyebrow eyebrow--center">Rezervace</span>
        <h2 class="section-title about-cta__title">
          Rezervujte si <em class="italic-accent">svůj termín</em>
        </h2>
        <p class="about-cta__text">
          Každé ošetření je přizpůsobené vám. Ozvěte se — ráda s&nbsp;vámi probereme,
          co vaše pleť právě potřebuje.
        </p>
        <div class="about-cta__actions">
          <NuxtLink class="btn btn--primary" to="/kontakt">
            Kontaktujte mě
          </NuxtLink>
          <a class="btn btn--ghost" href="tel:+420731481191">
            +420 731 481 191
          </a>
        </div>
      </div>
    </section>
  </article>
</template>

<style scoped>
/* ───── Hero ───── */
.about-hero {
  padding: 6rem 0 2.5rem;
  text-align: center;
}

.about-hero__inner {
  display: grid;
  justify-items: center;
  gap: 1.4rem;
}

.about-hero__title {
  font-style: normal;
}

.about-hero__tagline {
  margin: 0;
  max-width: 34rem;
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(1.2rem, 1.9vw, 1.55rem);
  font-style: italic;
  line-height: 1.55;
  color: var(--color-ink-soft);
}

/* ───── Intro ───── */
.about-intro {
  padding-top: 3.5rem;
}

.about-intro__grid {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1fr);
  gap: 4rem;
  align-items: center;
}

.about-intro__portrait {
  margin: 0;
  overflow: hidden;
  aspect-ratio: 4 / 5;
}

.about-intro__portrait img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.about-intro__copy {
  display: grid;
  gap: 1.2rem;
}

.about-intro__title {
  max-width: 18ch;
  line-height: 1.05;
}

/* ───── Skills ───── */
.about-skills {
  background: var(--color-surface-soft);
  padding: 6rem 0;
}

.about-skills__head {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  max-width: 32rem;
  margin-bottom: 3rem;
}

.about-skills__list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0;
  border-top: 1px solid var(--color-line);
}

.about-skills__list li {
  display: flex;
  align-items: baseline;
  gap: 1rem;
  padding: 1.25rem 1.1rem;
  border-bottom: 1px solid var(--color-line);
  border-right: 1px solid var(--color-line);
  transition: background-color 0.3s var(--ease);
}

.about-skills__list li:nth-child(3n) {
  border-right: 0;
}

.about-skills__list li:hover {
  background: rgba(158, 165, 116, 0.08);
}

.about-skills__num {
  font-family: 'Cormorant Garamond', serif;
  font-size: 1rem;
  font-style: italic;
  color: var(--color-accent-deep);
  min-width: 1.6rem;
}

.about-skills__label {
  font-family: 'Cormorant Garamond', serif;
  font-size: 1.45rem;
  line-height: 1.25;
  color: var(--color-ink);
}

/* ───── Vision ───── */
.about-vision {
  padding: 6rem 0;
}

.about-vision__inner {
  display: grid;
  justify-items: center;
  gap: 2rem;
  text-align: center;
}

.about-vision__quote {
  margin: 0;
  display: grid;
  justify-items: center;
  gap: 1.4rem;
}

.about-vision__quote p {
  margin: 0;
  font-family: 'Cormorant Garamond', serif;
  font-size: clamp(1.4rem, 2.4vw, 1.95rem);
  line-height: 1.55;
  color: var(--color-ink);
  font-style: italic;
}

.about-vision__sign {
  font-size: 0.72rem;
  font-weight: 500;
  letter-spacing: 0.28em;
  text-transform: uppercase;
  color: var(--color-accent-deep);
}

/* ───── CTA ───── */
.about-cta {
  background: var(--color-dark);
  color: rgba(250, 247, 242, 0.92);
  padding: 6rem 0;
}

.about-cta__inner {
  display: grid;
  justify-items: center;
  gap: 1.5rem;
  text-align: center;
  max-width: 36rem;
  margin: 0 auto;
}

.about-cta .eyebrow {
  color: var(--color-accent);
}

.about-cta__title {
  color: rgba(250, 247, 242, 0.96);
}

.about-cta__title em {
  color: var(--color-accent);
}

.about-cta__text {
  margin: 0;
  color: rgba(250, 247, 242, 0.7);
  font-size: 1.02rem;
  line-height: 1.75;
  max-width: 32rem;
}

.about-cta__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.9rem;
  margin-top: 1rem;
}

.about-cta .btn--primary {
  background: var(--color-accent);
  color: #fff;
  border-color: var(--color-accent);
}

.about-cta .btn--primary:hover {
  background: var(--color-accent-deep);
  border-color: var(--color-accent-deep);
}

.about-cta .btn--ghost {
  color: rgba(250, 247, 242, 0.92);
  border-color: rgba(250, 247, 242, 0.28);
}

.about-cta .btn--ghost:hover {
  background: rgba(250, 247, 242, 0.08);
  color: #fff;
  border-color: rgba(250, 247, 242, 0.5);
}

/* ───── Responsive ───── */
@media (max-width: 900px) {
  .about-intro__grid {
    grid-template-columns: 1fr;
    gap: 2.5rem;
  }

  .about-intro__portrait {
    aspect-ratio: auto;
    max-width: 28rem;
    margin: 0 auto;
  }

  .about-intro__portrait img {
    height: auto;
    width: 100%;
  }

  .about-skills__list {
    grid-template-columns: repeat(2, 1fr);
  }

  .about-skills__list li:nth-child(3n) {
    border-right: 1px solid var(--color-line);
  }

  .about-skills__list li:nth-child(2n) {
    border-right: 0;
  }
}

@media (max-width: 560px) {
  .about-skills__list {
    grid-template-columns: 1fr;
  }

  .about-skills__list li,
  .about-skills__list li:nth-child(3n),
  .about-skills__list li:nth-child(2n) {
    border-right: 0;
  }
}
</style>
