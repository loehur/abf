<script setup>
import { ref } from 'vue'
import { usePage } from '../../composables/usePage'
import { useSearch } from '../../composables/useSearch'
import { useStoreProfile } from '../../composables/useStoreProfile'

const menuOpen = ref(false)
const { navigate } = usePage()
const { searchInput, submitSearch } = useSearch()
const { storeProfile } = useStoreProfile()

function toggleMenu() {
  menuOpen.value = !menuOpen.value
}

function onSearchSubmit(event) {
  event?.preventDefault?.()
  submitSearch(searchInput.value)
}
</script>

<template>
  <header class="site-header">
    <div class="top-bar">
      <div class="container top-bar-inner">
        <p class="top-text">📍 {{ storeProfile.address }}</p>
        <div class="top-links">
          <a href="#">Bantuan</a>
          <a :href="`https://wa.me/${storeProfile.whatsapp}`" target="_blank" rel="noopener">WhatsApp</a>
          <a href="#">Lacak Pesanan</a>
        </div>
      </div>
    </div>

    <div class="main-header">
      <div class="container main-header-inner">
        <button class="menu-toggle" aria-label="Menu" @click="toggleMenu">
          <span></span>
          <span></span>
          <span></span>
        </button>

        <button class="logo" @click="navigate('home')">
          <img
            v-if="storeProfile.logoUrl"
            class="logo-image"
            :src="storeProfile.logoUrl"
            :alt="storeProfile.name"
          />
          <span v-else class="logo-icon">📸</span>
          <div class="logo-text">
            <strong>{{ storeProfile.name }}</strong>
            <small>{{ storeProfile.tagline }}</small>
          </div>
        </button>

        <form class="search-box" @submit="onSearchSubmit">
          <input
            v-model="searchInput"
            type="search"
            placeholder="Cari kamera, drone, lensa..."
            enterkeyhint="search"
          />
          <button type="submit" aria-label="Cari">🔍</button>
        </form>

        <div class="header-actions">
          <a href="#" class="action-btn">
            <span class="action-icon">❤️</span>
            <span class="action-label">Favorit</span>
          </a>
          <a href="#" class="action-btn cart-btn">
            <span class="action-icon">🛒</span>
            <span class="action-label">Keranjang</span>
            <span class="cart-badge">0</span>
          </a>
        </div>
      </div>
    </div>

    <nav class="mobile-nav" :class="{ open: menuOpen }">
      <button @click="navigate('home'); menuOpen = false">Home</button>
      <button @click="navigate('shop'); menuOpen = false">Shop</button>
    </nav>
  </header>
</template>
