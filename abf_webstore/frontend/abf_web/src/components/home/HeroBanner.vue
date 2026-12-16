<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { banners as fallbackBanners } from '../../data/store'
import { fetchBanners } from '../../services/catalogApi'

const activeIndex = ref(0)
const banners = ref(fallbackBanners)
const visibleBanners = computed(() => banners.value.length ? banners.value : fallbackBanners)
let timer = null

function goTo(index) {
  activeIndex.value = index
}

function next() {
  activeIndex.value = (activeIndex.value + 1) % visibleBanners.value.length
}

onMounted(() => {
  fetchBanners().then((data) => { if (data?.items?.length) banners.value = data.items }).catch(() => {})
  timer = setInterval(next, 5000)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
})
</script>

<template>
  <section class="hero-banner">
    <div class="container">
      <div class="banner-wrapper">
        <div
          v-for="(banner, index) in visibleBanners"
          :key="banner.id"
          class="banner-slide"
          :class="{ active: index === activeIndex }"
        >
          <img
            class="banner-image"
            :src="banner.image"
            :alt="banner.title || `Banner ${index + 1}`"
          />
          <div class="banner-visual" aria-hidden="true">
            <div v-if="banner.badge" class="banner-sample-tag">{{ banner.badge }}</div>
          </div>
        </div>

        <div class="banner-dots">
          <button
            v-for="(banner, index) in visibleBanners"
            :key="banner.id"
            :class="{ active: index === activeIndex }"
            :aria-label="`Slide ${index + 1}`"
            @click="goTo(index)"
          />
        </div>
      </div>
    </div>
  </section>
</template>
