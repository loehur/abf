import { computed, reactive } from 'vue'
import { fetchCategories, fetchProducts } from '../services/catalogApi'

const catalog = reactive({
  products: [],
  categories: [],
  total: 0,
  loading: false,
  loadingMore: false,
  loaded: false,
  error: '',
})

const search = reactive({
  query: '',
  products: [],
  total: 0,
  loading: false,
  error: '',
})

// Home product section has its own list so sort/filter can be server-driven
// independently from the shared catalog (used by the Shop page).
const home = reactive({
  products: [],
  total: 0,
  loading: false,
  loadingMore: false,
  loaded: false,
  error: '',
})

let loadPromise = null
let searchSeq = 0

const PAGE_SIZE = 48

function isDemoCategoryName(name = '') {
  const n = String(name).trim()
  if (!n) return true
  if (n.endsWith('.')) return true
  const lower = n.toLowerCase()
  return [
    'amet ', 'dicta ', 'dolores ', 'libero ', 'magnam ', 'quas ',
    'quia ', 'quo ', 'rerum ', 'suscipit ', 'sint aut', 'eos est',
    'et alias', 'rem vel', 'sed sit',
  ].some((m) => lower.startsWith(m))
}

function pruneCategories(tree = []) {
  return tree
    .map((cat) => ({
      ...cat,
      children: pruneCategories(cat.children || []),
    }))
    .filter((cat) => {
      if (isDemoCategoryName(cat.name)) return false
      const hasProducts = (cat.productCount || 0) > 0
      return hasProducts || (cat.children && cat.children.length > 0)
    })
}

function mapSidebarCategories(tree = []) {
  return pruneCategories(tree).map((cat) => ({
    id: cat.id,
    name: cat.name,
    slug: cat.slug,
    image: cat.image,
    productCount: cat.productCount || 0,
    children: (cat.children || []).map((child) => ({
      id: child.id,
      name: child.name,
      slug: child.slug,
      productCount: child.productCount || 0,
    })),
  }))
}

async function loadCatalog(force = false) {
  if (catalog.loaded && !force) return catalog
  if (loadPromise && !force) return loadPromise

  catalog.loading = true
  catalog.error = ''

  loadPromise = (async () => {
    try {
      const [productsData, categoriesData] = await Promise.all([
        fetchProducts({ limit: PAGE_SIZE, offset: 0, sort: 'newest' }),
        fetchCategories(),
      ])

      catalog.products = productsData?.items || []
      catalog.total = productsData?.total || catalog.products.length
      catalog.categories = mapSidebarCategories(categoriesData?.items || [])
      catalog.loaded = true
    } catch (error) {
      catalog.error = error.message || 'Gagal memuat katalog.'
    } finally {
      catalog.loading = false
      loadPromise = null
    }

    return catalog
  })()

  return loadPromise
}

let categoriesPromise = null
async function loadCategories(force = false) {
  if (catalog.categories.length && !force) return catalog
  if (categoriesPromise && !force) return categoriesPromise

  categoriesPromise = (async () => {
    try {
      const data = await fetchCategories()
      catalog.categories = mapSidebarCategories(data?.items || [])
    } catch (error) {
      // biarkan kategori kosong bila gagal
    } finally {
      categoriesPromise = null
    }
    return catalog
  })()

  return categoriesPromise
}

async function loadMoreCatalog() {
  if (catalog.loadingMore || catalog.loading) return catalog
  if (catalog.products.length >= catalog.total) return catalog

  catalog.loadingMore = true
  try {
    const data = await fetchProducts({
      limit: PAGE_SIZE,
      offset: catalog.products.length,
      sort: 'newest',
    })
    const seen = new Set(catalog.products.map((p) => p.id))
    const next = (data?.items || []).filter((p) => !seen.has(p.id))
    catalog.products = catalog.products.concat(next)
    catalog.total = data?.total || catalog.total
  } catch (error) {
    catalog.error = error.message || 'Gagal memuat produk.'
  } finally {
    catalog.loadingMore = false
  }

  return catalog
}

function homeQuery({ sort = 'recommended', popular = false, categoryId = null } = {}) {
  return {
    limit: PAGE_SIZE,
    sort,
    popular: popular ? 1 : undefined,
    category_id: categoryId || undefined,
  }
}

async function loadHomeProducts(params = {}) {
  home.loading = true
  home.error = ''
  try {
    const data = await fetchProducts({ ...homeQuery(params), offset: 0 })
    home.products = data?.items || []
    home.total = data?.total || home.products.length
    home.loaded = true
  } catch (error) {
    home.products = []
    home.total = 0
    home.error = error.message || 'Gagal memuat produk.'
  } finally {
    home.loading = false
  }

  return home
}

async function loadMoreHome(params = {}) {
  if (home.loadingMore || home.loading) return home
  if (home.products.length >= home.total) return home

  home.loadingMore = true
  try {
    const data = await fetchProducts({ ...homeQuery(params), offset: home.products.length })
    const seen = new Set(home.products.map((p) => p.id))
    home.products = home.products.concat((data?.items || []).filter((p) => !seen.has(p.id)))
    home.total = data?.total || home.total
  } catch (error) {
    home.error = error.message || 'Gagal memuat produk.'
  } finally {
    home.loadingMore = false
  }

  return home
}

/**
 * Cari produk via API: GET /Store/Products?q=...
 */
async function searchProducts(q, options = {}) {
  const query = String(q ?? '').trim()
  const seq = ++searchSeq

  if (!query) {
    search.query = ''
    search.products = []
    search.total = 0
    search.error = ''
    search.loading = false
    return search
  }

  search.loading = true
  search.error = ''
  search.query = query

  try {
    const data = await fetchProducts({
      q: query,
      limit: options.limit ?? 200,
      sort: options.sort ?? 'price-high',
      category_id: options.categoryId || undefined,
    })

    if (seq !== searchSeq) return search

    search.products = data?.items || []
    search.total = data?.total || search.products.length
  } catch (error) {
    if (seq !== searchSeq) return search
    search.products = []
    search.total = 0
    search.error = error.message || 'Gagal mencari produk.'
  } finally {
    if (seq === searchSeq) {
      search.loading = false
    }
  }

  return search
}

function clearProductSearch() {
  searchSeq += 1
  search.query = ''
  search.products = []
  search.total = 0
  search.error = ''
  search.loading = false
}

export function useCatalog() {
  const sidebarCategories = computed(() => catalog.categories)

  const stripCategories = computed(() =>
    catalog.categories.slice(0, 12).map((cat) => ({
      id: cat.id,
      name: cat.name,
      icon: '📦',
      image: cat.image,
    })),
  )

  const homeFilters = computed(() => [
    { id: 'popular', label: 'Populer' },
    { id: 'all', label: 'Semua' },
    ...catalog.categories.slice(0, 8).map((cat) => ({
      id: String(cat.id),
      label: cat.name,
    })),
  ])

  return {
    catalog,
    search,
    products: computed(() => catalog.products),
    searchProducts: computed(() => search.products),
    sidebarCategories,
    stripCategories,
    homeFilters,
    loadCatalog,
    loadMoreCatalog,
    loadCategories,
    home,
    loadHomeProducts,
    loadMoreHome,
    searchCatalog: searchProducts,
    clearProductSearch,
  }
}
