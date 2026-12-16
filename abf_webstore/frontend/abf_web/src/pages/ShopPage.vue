<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useCatalog } from '../composables/useCatalog'
import { useSearch } from '../composables/useSearch'
import ShopSidebar from '../components/shop/ShopSidebar.vue'
import ShopProductCard from '../components/shop/ShopProductCard.vue'

const PAGE_SIZE = 12

const {
  products,
  sidebarCategories,
  catalog,
  search,
  loadCatalog,
  loadMoreCatalog,
  searchCatalog,
} = useCatalog()
const { searchQuery, clearSearch } = useSearch()

const activeCategory = ref(null)
const activeChild = ref(null)
const sortBy = ref('price-high')
const showMobileSidebar = ref(false)
const visibleCount = ref(PAGE_SIZE)

onMounted(() => {
  loadCatalog()
  if (searchQuery.value.trim()) {
    searchCatalog(searchQuery.value, { sort: sortBy.value })
  }
})

watch([activeCategory, activeChild, sortBy], () => {
  visibleCount.value = PAGE_SIZE
})

watch(searchQuery, (q) => {
  visibleCount.value = PAGE_SIZE
  // submitSearch sudah hit API; watch ini hanya untuk sync ulang jika query berubah dari luar
  const query = String(q || '').trim()
  if (!query) return
  if (search.query === query && search.products.length) return
  searchCatalog(query, {
    sort: sortBy.value,
    categoryId: activeChild.value || activeCategory.value || undefined,
  })
})

watch(sortBy, (sort) => {
  if (searchQuery.value.trim()) {
    searchCatalog(searchQuery.value, {
      sort,
      categoryId: activeChild.value || activeCategory.value || undefined,
    })
  }
})

function onSelect({ categoryId, childId }) {
  activeCategory.value = categoryId
  activeChild.value = childId ?? null
  if (searchQuery.value.trim()) {
    searchCatalog(searchQuery.value, {
      sort: sortBy.value,
      categoryId: childId || categoryId || undefined,
    })
  }
}

function clearFilter() {
  activeCategory.value = null
  activeChild.value = null
  clearSearch()
}

async function loadMore() {
  if (
    !isSearching.value &&
    products.value.length < catalog.total &&
    visibleCount.value >= filtered.value.length
  ) {
    await loadMoreCatalog()
  }
  visibleCount.value += PAGE_SIZE
}

const isSearching = computed(() => Boolean(searchQuery.value.trim()))

const breadcrumb = computed(() => {
  if (isSearching.value) return `Hasil: “${searchQuery.value.trim()}”`
  if (!activeCategory.value) return null
  const cat = sidebarCategories.value.find((c) => c.id === activeCategory.value)
  if (!cat) return null
  if (activeChild.value) {
    const child = cat.children.find((c) => c.id === activeChild.value)
    return child ? `${cat.name} > ${child.name}` : cat.name
  }
  return cat.name
})

const filtered = computed(() => {
  // Mode search: hasil langsung dari DB via API
  if (isSearching.value) {
    let list = [...search.products]
    if (sortBy.value === 'price-low') list.sort((a, b) => a.price - b.price)
    else list.sort((a, b) => b.price - a.price)
    return list
  }

  let list = [...products.value]

  if (activeChild.value) {
    list = list.filter((p) => (p.categoryIds || []).includes(activeChild.value))
  } else if (activeCategory.value) {
    const cat = sidebarCategories.value.find((c) => c.id === activeCategory.value)
    const ids = [
      activeCategory.value,
      ...(cat?.children || []).map((c) => c.id),
    ]
    list = list.filter((p) => (p.categoryIds || []).some((id) => ids.includes(id)))
  }

  if (sortBy.value === 'price-low') list.sort((a, b) => a.price - b.price)
  else list.sort((a, b) => b.price - a.price)

  return list
})

const visibleProducts = computed(() => filtered.value.slice(0, visibleCount.value))
const hasMore = computed(() => {
  if (visibleCount.value < filtered.value.length) return true
  return !isSearching.value && products.value.length < catalog.total
})
const listLoading = computed(() =>
  isSearching.value ? search.loading : catalog.loading,
)
const listError = computed(() =>
  isSearching.value ? search.error : catalog.error,
)
</script>

<template>
  <div class="shop-page">
    <div class="container shop-container">

      <div class="shop-mobile-bar">
        <button class="filter-toggle-btn" @click="showMobileSidebar = !showMobileSidebar">
          ☰ Filter Kategori
        </button>
        <div class="shop-sort-inline">
          <label>Urutkan:</label>
          <select v-model="sortBy">
            <option value="price-high">Harga Tertinggi</option>
            <option value="price-low">Harga Terendah</option>
          </select>
        </div>
      </div>

      <div class="shop-layout">
        <div class="sidebar-wrap" :class="{ 'sidebar-open': showMobileSidebar }">
          <ShopSidebar
            :categories="sidebarCategories"
            :activeCategory="activeCategory"
            :activeChild="activeChild"
            @select="onSelect"
          />
        </div>

        <div class="shop-main">
          <div class="shop-toolbar">
            <div class="shop-breadcrumb">
              <button
                v-if="breadcrumb"
                class="crumb-link"
                @click="clearFilter"
              >
                Semua Produk
              </button>
              <span v-if="breadcrumb"> / {{ breadcrumb }}</span>
              <span v-else>Semua Produk</span>
            </div>

            <div class="shop-sort">
              <label>Urutkan:</label>
              <select v-model="sortBy">
                <option value="price-high">Harga Tertinggi</option>
                <option value="price-low">Harga Terendah</option>
              </select>
            </div>
          </div>

          <p v-if="listLoading" class="shop-count">
            {{ isSearching ? 'Mencari produk...' : 'Memuat produk...' }}
          </p>
          <p v-else-if="listError" class="shop-count">{{ listError }}</p>
          <p v-else class="shop-count">
            Menampilkan {{ visibleProducts.length }} dari {{ filtered.length }} produk
            <template v-if="isSearching"> untuk “{{ searchQuery.trim() }}”</template>
          </p>

          <div v-if="visibleProducts.length" class="shop-grid">
            <ShopProductCard
              v-for="product in visibleProducts"
              :key="product.id"
              :product="product"
            />
          </div>

          <div v-else-if="!listLoading" class="shop-empty">
            <p v-if="isSearching">Tidak ada produk untuk “{{ searchQuery.trim() }}”.</p>
            <p v-else>Tidak ada produk di kategori ini.</p>
            <button @click="clearFilter">Lihat Semua Produk</button>
          </div>

          <div v-if="hasMore" class="load-more-wrap">
            <button type="button" class="load-more-btn" @click="loadMore">
              Muat Lebih Banyak
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
