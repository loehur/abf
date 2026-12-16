<script setup>
import { onMounted } from 'vue'
import AdminLayout from './components/layout/AdminLayout.vue'
import DashboardPage from './pages/DashboardPage.vue'
import StoreSettingsPage from './pages/StoreSettingsPage.vue'
import MediaPage from './pages/MediaPage.vue'
import ProductsPage from './pages/ProductsPage.vue'
import CategoriesPage from './pages/CategoriesPage.vue'
import BannersPage from './pages/BannersPage.vue'
import DiscontinuedProductsPage from './pages/DiscontinuedProductsPage.vue'
import PlaceholderPage from './pages/PlaceholderPage.vue'
import LoginPage from './pages/LoginPage.vue'
import { usePage } from './composables/usePage'
import { useAuth } from './composables/useAuth'

const APP_META_URL = 'https://api.asiabarufoto.com'
const { currentPage } = usePage()
const { isAuthenticated, booting, boot } = useAuth()

async function loadAppTitle() {
  try {
    const response = await fetch(APP_META_URL, {
      headers: {
        Accept: 'application/json',
      },
    })

    const payload = await response.json().catch(() => null)
    const appName = payload?.data?.name

    if (response.ok && appName) {
      document.title = `Admin - ${appName}`
    }
  } catch {
    // Keep fallback title from index.html if API meta fails.
  }
}

onMounted(() => {
  loadAppTitle()
  boot()
})
</script>

<template>
  <div v-if="booting" class="auth-boot">Memuat sesi…</div>

  <LoginPage v-else-if="!isAuthenticated" />

  <AdminLayout v-else>
    <DashboardPage v-if="currentPage === 'dashboard'" />
    <StoreSettingsPage v-else-if="currentPage === 'store'" />
    <MediaPage v-else-if="currentPage === 'media'" />
    <ProductsPage v-else-if="currentPage === 'products'" />
    <CategoriesPage v-else-if="currentPage === 'categories'" />
    <BannersPage v-else-if="currentPage === 'banners'" />
    <DiscontinuedProductsPage v-else-if="currentPage === 'discontinued'" />
    <PlaceholderPage v-else />
  </AdminLayout>
</template>
