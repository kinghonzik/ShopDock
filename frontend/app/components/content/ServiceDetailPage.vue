<script setup lang="ts">
import type { ServicePageContent } from '~/data/presentation'

defineProps<{
  content: ServicePageContent
}>()
</script>

<template>
  <article class="service">
    <section class="service-hero">
      <div class="container service-hero__inner">
        <slot name="hero">
          <span class="eyebrow eyebrow--center">Salonová péče</span>
          <h1 class="display-title service-hero__title">
            {{ content.title }}
          </h1>
        </slot>
      </div>
    </section>

    <section v-if="content.intro.length" class="section service-intro">
      <div class="container container--narrow">
        <div class="prose service-intro__prose">
          <p v-for="paragraph in content.intro" :key="paragraph">
            {{ paragraph }}
          </p>
        </div>

        <dl v-if="content.highlights?.length" class="service-highlights">
          <div v-for="h in content.highlights" :key="h.label">
            <dt>{{ h.label }}</dt>
            <dd>{{ h.value }}</dd>
          </div>
        </dl>
      </div>
    </section>

    <ol class="service-list">
      <li
        v-for="(section, index) in content.sections"
        :key="section.title"
        class="service-item"
        :class="{
          'service-item--soft': index % 2 === 0,
          'service-item--reverse': index % 2 === 1,
        }"
      >
        <div class="container service-item__inner">
          <figure class="service-item__media">
            <img :alt="section.imageAlt" :src="section.image">
          </figure>

          <div class="service-item__body">
            <span class="eyebrow">{{ section.pricingTables?.length && !section.body.length ? 'Ceník' : 'Procedura' }}</span>
            <h2 class="section-title service-item__title">
              {{ section.title }}
            </h2>
            <span v-if="section.price || section.oldPrice" class="service-item__price">
              <span v-if="section.oldPrice" class="service-item__price-old">{{ section.oldPrice }}</span>
              <span v-if="section.price">{{ section.price }}</span>
            </span>

            <div v-if="section.body.length" class="prose service-item__prose">
              <p v-for="paragraph in section.body" :key="paragraph">
                {{ paragraph }}
              </p>
            </div>

            <div v-if="section.lists?.length" class="service-item__lists">
              <div
                v-for="list in section.lists"
                :key="`${section.title}-${list.title}`"
                class="service-detail"
                :class="{
                  'service-detail--alert': list.tone === 'alert',
                  'service-detail--muted': list.tone === 'muted',
                }"
              >
                <div class="service-detail__title">
                  {{ list.title }}
                </div>
                <ul class="service-detail__list">
                  <li v-for="item in list.items" :key="item">
                    {{ item }}
                  </li>
                </ul>
              </div>
            </div>

            <div v-if="section.pricingTables?.length" class="service-item__pricing">
              <div
                v-for="table in section.pricingTables"
                :key="`${section.title}-${table.title}`"
                class="service-price"
              >
                <div class="service-price__title">
                  {{ table.title }}
                </div>
                <dl class="service-price__list">
                  <div v-for="row in table.rows" :key="row.label" class="service-price__row">
                    <dt>{{ row.label }}</dt>
                    <dd>{{ row.price }}</dd>
                  </div>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </li>
    </ol>

    <section class="section service-cta">
      <div class="container service-cta__inner">
        <slot name="cta">
          <span class="eyebrow eyebrow--center">Rezervace</span>
          <h2 class="section-title service-cta__title">
            Domluvme se na <em class="italic-accent">termínu</em>
          </h2>
          <p class="service-cta__text">
            Ozvěte se — ráda s&nbsp;vámi proberu, co vaše pleť právě potřebuje.
          </p>
        </slot>
        <div class="service-cta__actions">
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
