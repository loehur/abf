<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useCatalog } from '../../composables/useCatalog'
import ProductCard from '../product/ProductCard.vue'

const PAGE_SIZE = 20

const { home, homeFilters, loadHomeProducts, loadMoreHome } = useCatalog()

const activeFilter = ref('all')
const sortBy = ref('recommended')
const visibleCount = ref(PAGE_SIZE)

const params = computed(() => {
  const popular = activeFilter.value === 'popular' || sortBy.value === 'popular'
  const sort = sortBy.value === 'popular' ? 'newest' : sortBy.value
  const categoryId = activeFilter.value !== 'all' && activeFilter.value !== 'popular'
    ? Number(activeFilter.value)
    : null
  return { sort, popular, categoryId }
})

onMounted(() => {
  loadHomeProducts(params.value)
})

watch([activeFilter, sortBy], () => {
  visibleCount.value = PAGE_SIZE
  loadHomeProducts(params.value)
})

const visibleProducts = computed(() => home.products.slice(0, visibleCount.value))
const hasMore = computed(() => visibleCount.value < home.total)

async function loadMore() {
  if (visibleCount.value >= home.products.length && home.products.length < home.total) {
    await loadMoreHome(params.value)
  }
  visibleCount.value += PAGE_SIZE
}
</script>

<template>
  <section id="produk" class="product-section">
    <div class="container">
      <div class="section-head">
        <div>
          <h2>Rekomendasi Untuk Anda</h2>
          <p v-if="home.loading">Memuat produk...</p>
          <p v-else-if="home.error">{{ home.error }}</p>
          <p v-else>
            Menampilkan {{ visibleProducts.length }} dari {{ home.total }} produk
          </p>
        </div>
        <select v-model="sortBy" class="sort-select">
          <option value="recommended">Rekomendasi</option>
          <option value="newest">Terbaru</option>
          <option value="popular">Populer</option>
          <option value="price-high">Harga Tertinggi</option>
          <option value="price-low">Harga Terendah</option>
        </select>
      </div>

      <div class="filter-tabs">
        <button
          v-for="filter in homeFilters"
          :key="filter.id"
          :class="{ active: activeFilter === filter.id }"
          @click="activeFilter = filter.id"
        >
          {{ filter.label }}
        </button>
      </div>

      <div v-if="visibleProducts.length" class="product-grid">
        <ProductCard
          v-for="product in visibleProducts"
          :key="product.id"
          :product="product"
        />
      </div>

      <div v-else-if="!home.loading" class="load-more-wrap">
        <p>Belum ada produk untuk ditampilkan.</p>
      </div>

      <div v-if="hasMore" class="load-more-wrap">
        <button type="button" class="load-more-btn" @click="loadMore">
          Muat Lebih Banyak
        </button>
      </div>
    </div>
  </section>
</template>
