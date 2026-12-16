import { ref } from 'vue'

const currentPage = ref('home')
const productId = ref(null)
let listening = false

function parseHash() {
  const raw = (window.location.hash || '').replace(/^#/, '')
  const path = raw.split('?')[0].replace(/^\/+|\/+$/g, '')
  const parts = path ? path.split('/') : []

  if (!parts.length || parts[0] === 'home') {
    return { page: 'home', id: null }
  }

  if (parts[0] === 'shop') {
    return { page: 'shop', id: null }
  }

  if (parts[0] === 'product' && parts[1]) {
    const id = Number(parts[1])
    if (id > 0) {
      return { page: 'product', id }
    }
  }

  return { page: 'home', id: null }
}

function applyRoute(route, { scroll = false } = {}) {
  currentPage.value = route.page
  productId.value = route.page === 'product' ? route.id : null
  if (scroll) {
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
}

function writeHash(page, id = null) {
  let next = '#/home'
  if (page === 'shop') next = '#/shop'
  if (page === 'product' && id) next = `#/product/${id}`

  if (window.location.hash === next) return
  // replaceState-style via hash assignment; keep history for back button
  window.location.hash = next
}

function syncFromHash({ scroll = false } = {}) {
  applyRoute(parseHash(), { scroll })
}

function ensureListener() {
  if (listening || typeof window === 'undefined') return
  listening = true
  window.addEventListener('hashchange', () => {
    syncFromHash({ scroll: true })
  })
  // Initial hydrate from URL (supports refresh)
  syncFromHash({ scroll: false })
}

ensureListener()

export function usePage() {
  function navigate(page) {
    if (page === 'product') return
    writeHash(page)
    // hashchange will apply; also apply immediately for snappy UI
    applyRoute({ page, id: null }, { scroll: true })
  }

  function openProduct(id) {
    const pid = Number(id)
    if (!pid) return
    writeHash('product', pid)
    applyRoute({ page: 'product', id: pid }, { scroll: true })
  }

  return { currentPage, productId, navigate, openProduct }
}
